<?php
/**
 * Order emails: sent once per order, when Dolibarr shows the change.
 *
 * @package   WPshop
 * @author    Eoxia <technique@eoxia.com>
 * @copyright (c) 2026 Eoxia <technique@eoxia.com>.
 * @since     2.7.0
 */

namespace wpshop;

use eoxia\Singleton_Util;
use eoxia\LOG_Util;

defined( 'ABSPATH' ) || exit;

/**
 * Email_Watcher Class.
 *
 * The payment, the shipment and the cancellation of an order happen in Dolibarr (online
 * payment page, shipments, order card). The orders placed on the shop are watched: doliwpshop
 * calls the route wpshop/v2/order/notify when one changes, and an hourly WP-Cron task reads
 * them in Dolibarr as a fallback. The "Payment received", "Order shipped" and "Order canceled"
 * emails are sent once.
 */
class Email_Watcher extends Singleton_Util {

	/**
	 * Option: Dolibarr order ID => since (timestamp), watch (bool), sent (email key => timestamp).
	 */
	const OPTION = 'wps_email_orders';

	/**
	 * WP-Cron hook.
	 */
	const CRON_HOOK = 'wps_check_order_emails';

	/**
	 * Orders read per run.
	 */
	const BATCH = 20;

	/**
	 * Days an order is watched.
	 */
	const WATCH_DAYS = 60;

	/**
	 * Le constructeur.
	 */
	protected function construct() {}

	/**
	 * Entries of the orders.
	 *
	 * @return array
	 */
	private function get_entries() {
		$entries = get_option( self::OPTION, array() );

		return is_array( $entries ) ? $entries : array();
	}

	/**
	 * Saves the entries (not autoloaded: only read by the task and the order pages).
	 *
	 * @param array $entries Entries.
	 */
	private function save_entries( $entries ) {
		update_option( self::OPTION, $entries, false );
	}

	/**
	 * Entry of an order.
	 *
	 * @param int $doli_id Dolibarr order ID.
	 *
	 * @return array since, watch, sent.
	 */
	public function get_entry( $doli_id ) {
		$entries = $this->get_entries();

		return isset( $entries[ $doli_id ] ) ? $entries[ $doli_id ] : array(
			'since' => 0,
			'watch' => false,
			'sent'  => array(),
		);
	}

	/**
	 * Updates the entry of an order.
	 *
	 * @param int   $doli_id Dolibarr order ID.
	 * @param array $changes since, watch, or sent (merged).
	 */
	private function update_entry( $doli_id, $changes ) {
		$entries = $this->get_entries();
		$entry   = isset( $entries[ $doli_id ] ) ? $entries[ $doli_id ] : array(
			'since' => time(),
			'watch' => false,
			'sent'  => array(),
		);

		if ( isset( $changes['sent'] ) ) {
			$entry['sent'] = array_merge( $entry['sent'], $changes['sent'] );
			unset( $changes['sent'] );
		}

		$entries[ $doli_id ] = array_merge( $entry, $changes );

		$this->save_entries( $entries );
	}

	/**
	 * Whether an email was already sent for an order.
	 *
	 * @param int    $doli_id Dolibarr order ID.
	 * @param string $key     Email key.
	 *
	 * @return bool
	 */
	public function was_sent( $doli_id, $key ) {
		$entry = $this->get_entry( $doli_id );

		return ! empty( $entry['sent'][ $key ] );
	}

	/**
	 * Sends an order email and remembers it.
	 *
	 * @since 2.7.0
	 *
	 * @param string    $key        Email key.
	 * @param \stdClass $doli_order Dolibarr order.
	 * @param array     $data       Extra data (tracking_url...).
	 *
	 * @return bool
	 */
	public function send( $key, $doli_order, $data = array() ) {
		$sent = Emails::g()->send( $key, array_merge( $data, array( 'doli_order' => $doli_order ) ) );

		if ( $sent ) {
			$this->update_entry( (int) $doli_order->id, array( 'sent' => array( $key => time() ) ) );
			LOG_Util::log( sprintf( 'Email %s sent for the order %s', $key, $doli_order->ref ), 'wpshop2' );
		}

		return $sent;
	}

	/**
	 * A customer placed an order: "Order received" to the customer, "New order" to the shop,
	 * then the order is watched.
	 *
	 * @since 2.7.0
	 *
	 * @param \stdClass $doli_order Dolibarr order, validated.
	 */
	public function order_created( $doli_order ) {
		if ( ! is_object( $doli_order ) || empty( $doli_order->id ) ) {
			return;
		}

		$this->update_entry( (int) $doli_order->id, array(
			'since' => time(),
			'watch' => true,
		) );

		$this->send( 'customer_current_order', $doli_order );
		$this->send( 'admin_new_order', $doli_order );

		$this->schedule();
	}

	/**
	 * Sends the emails due for a watched order, from its Dolibarr state.
	 *
	 * @since 2.7.0
	 *
	 * @param \stdClass $doli_order Dolibarr order (single GET).
	 */
	public function process( $doli_order ) {
		$doli_id = (int) $doli_order->id;
		$entry   = $this->get_entry( $doli_id );
		$statut  = isset( $doli_order->statut ) ? (int) $doli_order->statut : 0;

		if ( empty( $entry['watch'] ) ) {
			return;
		}

		// Dolibarr notification and hourly check at the same time: one of them sends.
		$lock = 'wps_email_order_lock_' . $doli_id;

		if ( get_transient( $lock ) ) {
			return;
		}

		set_transient( $lock, 1, 2 * MINUTE_IN_SECONDS );

		if ( -1 === $statut ) {
			if ( empty( $entry['sent']['customer_canceled_order'] ) ) {
				$this->send( 'customer_canceled_order', $doli_order );
			}
		} else {
			if ( ! empty( $doli_order->billed ) && empty( $entry['sent']['customer_paid_order'] ) ) {
				$this->send( 'customer_paid_order', $doli_order );

				if ( ! $this->was_sent( $doli_id, 'admin_paid_order' ) ) {
					$this->send( 'admin_paid_order', $doli_order );
				}
			}

			// 2: shipment in progress, 3: delivered (closed).
			if ( $statut >= 2 && empty( $entry['sent']['customer_delivered_order'] ) ) {
				// Tracking number and URL of the Dolibarr shipment.
				$this->send( 'customer_delivered_order', $doli_order, Email_Order::g()->get_tracking( $doli_order ) );
			}
		}

		$done    = -1 === $statut || ( 3 === $statut && ! empty( $doli_order->billed ) );
		$expired = ! empty( $entry['since'] ) && $entry['since'] < time() - self::WATCH_DAYS * DAY_IN_SECONDS;

		if ( $done || $expired ) {
			$this->update_entry( $doli_id, array( 'watch' => false ) );
		}

		delete_transient( $lock );
	}

	/**
	 * WP-Cron task: reads the watched orders in Dolibarr.
	 *
	 * @since 2.7.0
	 */
	public function check_orders() {
		if ( get_transient( 'wps_checking_order_emails' ) || ! Settings::g()->dolibarr_is_active() ) {
			return;
		}

		set_transient( 'wps_checking_order_emails', 1, 5 * MINUTE_IN_SECONDS );

		$entries = $this->get_entries();
		$watched = array_filter( $entries, function ( $entry ) {
			return ! empty( $entry['watch'] );
		} );

		// Least recently checked first, so that every order gets its turn.
		uasort( $watched, function ( $a, $b ) {
			return ( isset( $a['checked'] ) ? $a['checked'] : 0 ) - ( isset( $b['checked'] ) ? $b['checked'] : 0 );
		} );

		foreach ( array_slice( array_keys( $watched ), 0, self::BATCH ) as $doli_id ) {
			$this->update_entry( $doli_id, array( 'checked' => time() ) );

			$doli_order = Request_Util::get( 'orders/' . (int) $doli_id );

			if ( is_object( $doli_order ) && ! empty( $doli_order->id ) ) {
				$this->process( $doli_order );
			} elseif ( ! empty( $watched[ $doli_id ]['since'] ) && $watched[ $doli_id ]['since'] < time() - self::WATCH_DAYS * DAY_IN_SECONDS ) {
				// Deleted in Dolibarr, or unreachable for too long.
				$this->update_entry( $doli_id, array( 'watch' => false ) );
			}
		}

		$this->prune();

		delete_transient( 'wps_checking_order_emails' );
	}

	/**
	 * Forgets the orders no longer watched for a year.
	 */
	private function prune() {
		$entries = $this->get_entries();
		$limit   = time() - YEAR_IN_SECONDS;
		$kept    = array_filter( $entries, function ( $entry ) use ( $limit ) {
			return ! empty( $entry['watch'] ) || empty( $entry['since'] ) || $entry['since'] > $limit;
		} );

		if ( count( $kept ) !== count( $entries ) ) {
			$this->save_entries( $kept );
		}
	}

	/**
	 * Schedules the fallback check (every hour).
	 *
	 * @since 2.7.0
	 */
	public function schedule() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', self::CRON_HOOK );
		}
	}
}

Email_Watcher::g();
