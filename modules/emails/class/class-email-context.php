<?php
/**
 * Data of an email: shop, customer, order.
 *
 * @package   WPshop
 * @author    Eoxia <technique@eoxia.com>
 * @copyright (c) 2026 Eoxia <technique@eoxia.com>.
 * @since     2.7.0
 */

namespace wpshop;

use eoxia\Singleton_Util;

defined( 'ABSPATH' ) || exit;

/**
 * Email_Context Class.
 *
 * Turns the data given by the events (Dolibarr order, WPshop order, third party, contact,
 * posted checkout data...) into one shape used by the variables and the views.
 */
class Email_Context extends Singleton_Util {

	/**
	 * Le constructeur.
	 */
	protected function construct() {}

	/**
	 * Builds the data of an email.
	 *
	 * @since 2.7.0
	 *
	 * @param array $data {
	 *     Data of the event, all optional.
	 *
	 *     @type \stdClass|Doli_Order|array $order        Dolibarr order, WPshop order, or normalized order.
	 *     @type \stdClass                  $doli_order   Dolibarr order.
	 *     @type array                      $customer     name, first_name, email, login, user_id.
	 *     @type array|Third_Party          $third_party  Third party.
	 *     @type array|Contact              $contact      Contact (or posted checkout contact).
	 *     @type \WP_User                   $user         WordPress user.
	 *     @type string                     $tracking_url Parcel tracking.
	 *     @type string                     $invoice_ref  Invoice number.
	 *     @type string                     $url          Legacy: "choose my password" link of the new account email.
	 * }
	 *
	 * @return array
	 */
	public function build( $data ) {
		$data = (array) $data;

		if ( ! empty( $data['_built'] ) ) {
			return $data;
		}

		$context = array(
			'_built'             => true,
			'shop'               => array(
				'name' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'url'  => home_url( '/' ),
			),
			'account_url'        => $this->get_account_url(),
			'order'              => null,
			'doli_order'         => null,
			'customer'           => array(),
			'tracking_url'       => ! empty( $data['tracking_url'] ) ? (string) $data['tracking_url'] : '',
			'tracking_number'    => ! empty( $data['tracking_number'] ) ? (string) $data['tracking_number'] : '',
			'invoice_ref'        => ! empty( $data['invoice_ref'] ) ? (string) $data['invoice_ref'] : '',
			'reset_password_url' => ! empty( $data['reset_password_url'] ) ? (string) $data['reset_password_url'] : '',
			'set_password_url'   => ! empty( $data['set_password_url'] ) ? (string) $data['set_password_url'] : ( ! empty( $data['url'] ) ? (string) $data['url'] : '' ),
		);

		$order      = isset( $data['order'] ) ? $data['order'] : null;
		$doli_order = isset( $data['doli_order'] ) && is_object( $data['doli_order'] ) ? $data['doli_order'] : null;

		if ( is_object( $order ) && isset( $order->data ) && is_array( $order->data ) ) {
			// WPshop order (Doli_Order): the Dolibarr order has the lines, the customer and the invoices.
			if ( empty( $context['tracking_url'] ) && ! empty( $order->data['tracking_link'] ) ) {
				$context['tracking_url'] = (string) $order->data['tracking_link'];
			}

			if ( ! $doli_order && ! empty( $order->data['external_id'] ) ) {
				$fetched    = Request_Util::get( 'orders/' . (int) $order->data['external_id'] );
				$doli_order = ( is_object( $fetched ) && ! empty( $fetched->id ) ) ? $fetched : null;
			}
		} elseif ( is_object( $order ) && isset( $order->ref ) ) {
			$doli_order = $order;
		} elseif ( is_array( $order ) && isset( $order['ref'] ) ) {
			$context['order'] = $order;
		}

		if ( $doli_order ) {
			$context['doli_order'] = $doli_order;
			$context['order']      = Email_Order::g()->normalize( $doli_order );
		}

		if ( empty( $context['tracking_url'] ) && ! empty( $context['order']['tracking_url'] ) ) {
			$context['tracking_url'] = $context['order']['tracking_url'];
		}

		if ( empty( $context['invoice_ref'] ) && isset( $data['invoice'] ) && is_object( $data['invoice'] ) && ! empty( $data['invoice']->data['title'] ) ) {
			$context['invoice_ref'] = (string) $data['invoice']->data['title'];
		}

		$context['customer'] = $this->get_customer( $data, $context['order'] );

		/**
		 * Filters the data of an email (variables and views).
		 *
		 * @since 2.7.0
		 *
		 * @param array $context Built data.
		 * @param array $data    Data given by the event.
		 */
		return apply_filters( 'wps_email_context', $context, $data );
	}

	/**
	 * Customer of an email: given data first, then the contact, the user, the third party of the order.
	 *
	 * @param array      $data  Data of the event.
	 * @param array|null $order Normalized order.
	 *
	 * @return array name, first_name, email, login, user_id.
	 */
	private function get_customer( $data, $order ) {
		$customer = array(
			'name'       => '',
			'first_name' => '',
			'email'      => '',
			'login'      => '',
			'user_id'    => 0,
		);

		if ( ! empty( $data['customer'] ) && is_array( $data['customer'] ) ) {
			$customer = array_merge( $customer, array_intersect_key( $data['customer'], $customer ) );
		}

		$contact = isset( $data['contact'] ) ? $this->to_array( $data['contact'] ) : array();

		if ( $contact ) {
			$customer['email']      = $customer['email'] ? $customer['email'] : ( isset( $contact['email'] ) ? $contact['email'] : '' );
			$customer['login']      = $customer['login'] ? $customer['login'] : ( isset( $contact['login'] ) ? $contact['login'] : '' );
			$customer['first_name'] = $customer['first_name'] ? $customer['first_name'] : ( isset( $contact['firstname'] ) ? $contact['firstname'] : '' );
			$full_name              = trim( ( isset( $contact['firstname'] ) ? $contact['firstname'] : '' ) . ' ' . ( isset( $contact['lastname'] ) ? $contact['lastname'] : '' ) );
			$customer['name']       = $customer['name'] ? $customer['name'] : $full_name;
		}

		$third_party = isset( $data['third_party'] ) ? $this->to_array( $data['third_party'] ) : array();

		if ( ! $third_party && ! empty( $order['customer'] ) ) {
			$third_party = $order['customer'];
		}

		if ( $third_party ) {
			$customer['email'] = $customer['email'] ? $customer['email'] : ( isset( $third_party['email'] ) ? $third_party['email'] : '' );
			$customer['name']  = $customer['name'] ? $customer['name'] : ( isset( $third_party['title'] ) ? $third_party['title'] : ( isset( $third_party['name'] ) ? $third_party['name'] : '' ) );
		}

		$user = isset( $data['user'] ) && $data['user'] instanceof \WP_User ? $data['user'] : null;

		if ( ! $user && $customer['login'] ) {
			$user = get_user_by( 'login', $customer['login'] );
		}

		if ( ! $user && $customer['email'] ) {
			$user = get_user_by( 'email', $customer['email'] );
		}

		if ( $user ) {
			$customer['user_id']    = $user->ID;
			$customer['email']      = $customer['email'] ? $customer['email'] : $user->user_email;
			$customer['login']      = $customer['login'] ? $customer['login'] : $user->user_login;
			$customer['first_name'] = $customer['first_name'] ? $customer['first_name'] : $user->first_name;
			$customer['name']       = $customer['name'] ? $customer['name'] : trim( $user->first_name . ' ' . $user->last_name );
			$customer['name']       = $customer['name'] ? $customer['name'] : $user->display_name;
		}

		return array_map( 'strval', $customer );
	}

	/**
	 * Array of a WPshop object (->data) or of an array.
	 *
	 * @param mixed $value Value.
	 *
	 * @return array
	 */
	private function to_array( $value ) {
		if ( is_object( $value ) && isset( $value->data ) && is_array( $value->data ) ) {
			return $value->data;
		}

		return is_array( $value ) ? $value : array();
	}

	/**
	 * Customer account page.
	 *
	 * @return string
	 */
	private function get_account_url() {
		$page_ids = get_option( 'wps_page_ids', array() );
		$url      = ! empty( $page_ids['my_account_id'] ) ? get_permalink( (int) $page_ids['my_account_id'] ) : '';

		return $url ? $url : home_url( '/' );
	}

	/**
	 * Sample data for the preview and the test emails: a fictitious order with products of the shop.
	 *
	 * @since 2.7.0
	 *
	 * @return array Built data.
	 */
	public function get_sample() {
		$user     = wp_get_current_user();
		$products = get_posts( array(
			'post_type'      => 'wps-product',
			'post_status'    => 'publish',
			'posts_per_page' => 2,
			'fields'         => 'ids',
		) );
		$lines    = array();

		foreach ( $products as $index => $product_id ) {
			$price_ht = (float) get_post_meta( $product_id, '_price', true );
			$tva_tx   = (float) get_post_meta( $product_id, '_tva_tx', true );
			$price_ht = $price_ht > 0 ? $price_ht : 25;
			$qty      = $index + 1;

			$lines[] = array(
				'name'      => get_the_title( $product_id ),
				'qty'       => $qty,
				'tva_tx'    => $tva_tx,
				'total_ht'  => $price_ht * $qty,
				'total_tva' => $price_ht * $qty * $tva_tx / 100,
				'image'     => (string) get_the_post_thumbnail_url( $product_id, 'thumbnail' ),
				'url'       => (string) get_permalink( $product_id ),
			);
		}

		if ( ! $lines ) {
			$lines[] = array(
				'name'      => __( 'Sample product', 'wpshop' ),
				'qty'       => 2,
				'tva_tx'    => 20,
				'total_ht'  => 50,
				'total_tva' => 10,
				'image'     => '',
				'url'       => '',
			);
		}

		$order = Email_Order::g()->normalize_lines( array(
			'id'           => 0,
			'ref'          => 'CO' . wp_date( 'ym' ) . '-0042',
			'date_ts'      => time(),
			'status_text'  => __( 'Awaiting payment', 'wpshop' ),
			'admin_url'    => '',
			'tracking_url' => '',
			'customer'     => array(
				'title'   => $user->display_name,
				'email'   => $user->user_email,
				'address' => '12 rue des Exemples',
				'zip'     => '34000',
				'town'    => 'Montpellier',
				'country' => 'France',
				'phone'   => '',
			),
		), $lines );

		return $this->build( array(
			'order'              => $order,
			'user'               => $user,
			'customer'           => array( 'email' => $user->user_email ),
			'tracking_url'       => 'https://www.laposte.fr/outils/suivre-vos-envois',
			'tracking_number'    => '6A12345678901',
			'invoice_ref'        => 'FA' . wp_date( 'ym' ) . '-0042',
			'reset_password_url' => wp_login_url(),
			'set_password_url'   => wp_login_url(),
		) );
	}
}

Email_Context::g();
