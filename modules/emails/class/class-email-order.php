<?php
/**
 * Orders in the emails: Dolibarr order to email data, invoice PDF, parcel tracking.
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
 * Email_Order Class.
 */
class Email_Order extends Singleton_Util {

	/**
	 * Le constructeur.
	 */
	protected function construct() {}

	/**
	 * Order data of the emails, from a Dolibarr order.
	 *
	 * @since 2.7.0
	 *
	 * @param \stdClass $doli_order Dolibarr order (GET orders/{id}).
	 *
	 * @return array {
	 *     @type int    $id                  Dolibarr ID.
	 *     @type string $ref                 Number.
	 *     @type string $date                Formatted date.
	 *     @type array  $lines               name, qty, total_ht, total_ttc, image, url (+ formatted prices).
	 *     @type array  $tva_lines           Rate => amount.
	 *     @type string $status_text         Status as the customer understands it.
	 *     @type string $admin_url           Order in Dolibarr.
	 *     @type string $tracking_url        Parcel tracking found on the Dolibarr shipments ('' when not fetched).
	 *     @type array  $customer            Third party: title, email, address, zip, town, country, phone.
	 * }
	 */
	public function normalize( $doli_order ) {
		$lines = array();

		foreach ( (array) ( isset( $doli_order->lines ) ? $doli_order->lines : array() ) as $line ) {
			$line = (object) $line;
			$name = '';

			foreach ( array( 'product_label', 'label', 'libelle' ) as $field ) {
				if ( ! empty( $line->$field ) ) {
					$name = $line->$field;
					break;
				}
			}

			if ( '' === $name && ! empty( $line->desc ) ) {
				$name = wp_trim_words( wp_strip_all_tags( $line->desc ), 12 );
			}

			$product_id = ! empty( $line->fk_product ) ? (int) Doli_Products::g()->get_wp_id_by_doli_id( (int) $line->fk_product ) : 0;

			$lines[] = array(
				'name'      => $name,
				'qty'       => isset( $line->qty ) ? (float) $line->qty : 1,
				'tva_tx'    => isset( $line->tva_tx ) ? (float) $line->tva_tx : 0,
				'total_ht'  => isset( $line->total_ht ) ? (float) $line->total_ht : 0,
				'total_tva' => isset( $line->total_tva ) ? (float) $line->total_tva : 0,
				'image'     => $product_id ? (string) get_the_post_thumbnail_url( $product_id, 'thumbnail' ) : '',
				'url'       => $product_id ? (string) get_permalink( $product_id ) : '',
			);
		}

		$wp_order = Doli_Order::g()->doli_to_wp( $doli_order, Doli_Order::g()->get( array( 'schema' => true ), true ), true );
		$status   = Doli_Statut::g()->get_customer_order_status( $wp_order );
		$options  = get_option( 'wps_dolibarr', array() );
		$doli_url = ! empty( $options['dolibarr_url'] ) ? trailingslashit( $options['dolibarr_url'] ) : '';

		$order = $this->normalize_lines( array(
			'id'           => (int) $doli_order->id,
			'ref'          => (string) $doli_order->ref,
			'date_ts'      => ! empty( $doli_order->date_commande ) ? (int) $doli_order->date_commande : ( ! empty( $doli_order->date_creation ) ? (int) $doli_order->date_creation : time() ),
			'status_key'   => $status['key'],
			'status_text'  => $status['text'],
			'paid'         => ! empty( $status['paid'] ),
			'statut'       => isset( $doli_order->statut ) ? (int) $doli_order->statut : 0,
			'admin_url'    => $doli_url ? $doli_url . 'commande/card.php?id=' . (int) $doli_order->id : '',
			'tracking_url' => '',
			'customer'     => $this->get_third_party( isset( $doli_order->socid ) ? (int) $doli_order->socid : 0 ),
		), $lines );

		// Totals of Dolibarr (rounded by Dolibarr), rather than the sum of the lines.
		foreach ( array( 'total_ht', 'total_tva', 'total_ttc' ) as $total ) {
			if ( isset( $doli_order->$total ) && '' !== $doli_order->$total ) {
				$order[ $total ]                = (float) $doli_order->$total;
				$order[ $total . '_formatted' ] = format_price( $order[ $total ] );
			}
		}

		/**
		 * Filters the order data of the emails.
		 *
		 * @since 2.7.0
		 *
		 * @param array     $order      Order data.
		 * @param \stdClass $doli_order Dolibarr order.
		 */
		return apply_filters( 'wps_email_order', $order, $doli_order );
	}

	/**
	 * Completes an order with its lines: formatted prices, VAT per rate, totals.
	 *
	 * @since 2.7.0
	 *
	 * @param array $order Order data without lines.
	 * @param array $lines Lines: name, qty, tva_tx, total_ht, total_tva, image, url.
	 *
	 * @return array
	 */
	public function normalize_lines( $order, $lines ) {
		$order = wp_parse_args( $order, array(
			'id'           => 0,
			'ref'          => '',
			'date_ts'      => time(),
			'status_key'   => '',
			'status_text'  => '',
			'paid'         => false,
			'statut'       => 1,
			'admin_url'    => '',
			'tracking_url' => '',
			'customer'     => array(),
		) );

		$order['date']      = wp_date( get_option( 'date_format' ), $order['date_ts'] );
		$order['lines']     = array();
		$order['tva_lines'] = array();
		$total_ht           = 0;
		$total_tva          = 0;

		foreach ( $lines as $line ) {
			$line['total_ttc']           = $line['total_ht'] + $line['total_tva'];
			$line['total_ttc_formatted'] = format_price( $line['total_ttc'] );
			$line['total_ht_formatted']  = format_price( $line['total_ht'] );
			$order['lines'][]            = $line;

			$rate                         = (string) round( $line['tva_tx'], 3 );
			$order['tva_lines'][ $rate ]  = ( isset( $order['tva_lines'][ $rate ] ) ? $order['tva_lines'][ $rate ] : 0 ) + $line['total_tva'];
			$total_ht                    += $line['total_ht'];
			$total_tva                   += $line['total_tva'];
		}

		$order['tva_lines'] = array_filter( $order['tva_lines'] );

		foreach ( array( 'total_ht' => $total_ht, 'total_tva' => $total_tva, 'total_ttc' => $total_ht + $total_tva ) as $total => $amount ) {
			$order[ $total ]                = $amount;
			$order[ $total . '_formatted' ] = format_price( $amount );
		}

		return $order;
	}

	/**
	 * Third party of an order (WordPress copy of the Dolibarr third party).
	 *
	 * @param int $socid Dolibarr third party ID.
	 *
	 * @return array title, email, address, zip, town, country, phone.
	 */
	private function get_third_party( $socid ) {
		$fields = array( 'title', 'email', 'address', 'zip', 'town', 'country', 'phone' );
		$result = array_fill_keys( $fields, '' );

		$wp_id = $socid ? (int) Doli_Third_Parties::g()->get_wp_id_by_doli_id( $socid ) : 0;

		if ( $wp_id ) {
			$third_party = Third_Party::g()->get( array( 'id' => $wp_id ), true );

			if ( ! empty( $third_party->data ) ) {
				foreach ( $fields as $field ) {
					$result[ $field ] = isset( $third_party->data[ $field ] ) && is_scalar( $third_party->data[ $field ] ) ? (string) $third_party->data[ $field ] : '';
				}

				// Some third parties hold the Dolibarr country ID instead of its name.
				if ( is_numeric( $result['country'] ) ) {
					$country           = get_from_id( (int) $result['country'] );
					$result['country'] = ! empty( $country['label'] ) ? $country['label'] : '';
				}

				// Same e-mail as the existing order emails (third party "email" meta).
				$meta_email = get_post_meta( $wp_id, 'email', true );
				if ( ! $result['email'] && is_email( $meta_email ) ) {
					$result['email'] = $meta_email;
				}
			}
		}

		if ( ! $result['title'] && $socid ) {
			$doli_third_party = Request_Util::get( 'thirdparties/' . $socid );

			if ( is_object( $doli_third_party ) && ! empty( $doli_third_party->id ) ) {
				$result = array(
					'title'   => (string) $doli_third_party->name,
					'email'   => (string) $doli_third_party->email,
					'address' => (string) $doli_third_party->address,
					'zip'     => (string) $doli_third_party->zip,
					'town'    => (string) $doli_third_party->town,
					'country' => isset( $doli_third_party->country ) ? (string) $doli_third_party->country : '',
					'phone'   => (string) $doli_third_party->phone,
				);
			}
		}

		return $result;
	}

	/**
	 * IDs of the objects of a type linked to a Dolibarr order.
	 *
	 * @param \stdClass $doli_order Dolibarr order.
	 * @param string    $type       facture, shipping...
	 *
	 * @return int[] Most recent first.
	 */
	private function get_linked_ids( $doli_order, $type ) {
		if ( empty( $doli_order->linkedObjectsIds ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			return array();
		}

		$linked = (array) $doli_order->linkedObjectsIds; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		$ids    = isset( $linked[ $type ] ) ? array_map( 'intval', array_values( (array) $linked[ $type ] ) ) : array();

		rsort( $ids );

		return $ids;
	}

	/**
	 * Most recent validated invoice of an order (no draft, no credit note).
	 *
	 * @since 2.7.0
	 *
	 * @param \stdClass $doli_order Dolibarr order (single GET: has the linked objects).
	 *
	 * @return \stdClass|null
	 */
	public function get_invoice( $doli_order ) {
		foreach ( $this->get_linked_ids( $doli_order, 'facture' ) as $invoice_id ) {
			$invoice = Request_Util::get( 'invoices/' . $invoice_id );

			if ( is_object( $invoice ) && ! empty( $invoice->ref ) && (int) $invoice->statut > 0 && 2 !== (int) $invoice->type && (int) $invoice->socid === (int) $doli_order->socid ) {
				return $invoice;
			}
		}

		return null;
	}

	/**
	 * Invoice PDF of an order, in a temporary file (deleted by the caller after sending).
	 *
	 * @since 2.7.0
	 *
	 * @param \stdClass $doli_order Dolibarr order.
	 * @param \stdClass $invoice    Invoice, when already fetched.
	 *
	 * @return string Path, '' when the order has no invoice PDF.
	 */
	public function get_invoice_file( $doli_order, $invoice = null ) {
		$invoice = $invoice ? $invoice : $this->get_invoice( $doli_order );

		if ( ! $invoice ) {
			return '';
		}

		$original_file = rawurlencode( $invoice->ref . '/' . $invoice->ref . '.pdf' );
		$file          = Request_Util::get( 'documents/download?modulepart=facture&original_file=' . $original_file );

		if ( empty( $file->content ) ) {
			// Invoice validated without PDF (no default model): ask Dolibarr to build it.
			Request_Util::put( 'documents/builddoc', array(
				'modulepart'    => 'invoice',
				'original_file' => $invoice->ref . '/' . $invoice->ref . '.pdf',
				'langcode'      => get_locale(),
			) );
			$file = Request_Util::get( 'documents/download?modulepart=facture&original_file=' . $original_file );
		}

		if ( empty( $file->content ) ) {
			LOG_Util::log( sprintf( 'Email: no PDF for the invoice %s', $invoice->ref ), 'wpshop2' );
			return '';
		}

		$upload_dir = wp_upload_dir();
		$directory  = trailingslashit( $upload_dir['basedir'] ) . 'wpshop/tmp/' . wp_generate_password( 12, false ) . '/';

		if ( ! wp_mkdir_p( $directory ) ) {
			return '';
		}

		$path = $directory . sanitize_file_name( $invoice->ref ) . '.pdf';

		if ( false === file_put_contents( $path, base64_decode( $file->content ) ) ) { // phpcs:ignore
			return '';
		}

		return $path;
	}

	/**
	 * Parcel tracking of an order, from its most recent Dolibarr shipment (Expéditions module):
	 * the "Tracking number" of the shipment, and its tracking URL, built by Dolibarr from the
	 * carrier ("Shipping method", dictionary of the shipping methods: URL with {TRACKID}).
	 *
	 * @since 2.7.0
	 *
	 * @param \stdClass $doli_order Dolibarr order.
	 *
	 * @return array {
	 *     @type string $tracking_url    Tracking page, '' when the carrier has no tracking URL.
	 *     @type string $tracking_number Tracking number, '' when not filled in.
	 * }
	 */
	public function get_tracking( $doli_order ) {
		foreach ( $this->get_linked_ids( $doli_order, 'shipping' ) as $shipment_id ) {
			$shipment = Request_Util::get( 'shipments/' . $shipment_id );

			if ( ! is_object( $shipment ) || empty( $shipment->id ) ) {
				continue;
			}

			$number = ! empty( $shipment->tracking_number ) ? trim( wp_strip_all_tags( (string) $shipment->tracking_number ) ) : '';
			$url    = '';

			// Dolibarr returns an HTML link when the carrier has a tracking URL, else the number.
			if ( ! empty( $shipment->tracking_url ) ) {
				if ( preg_match( '#href=["\']([^"\']+)#i', $shipment->tracking_url, $matches ) ) {
					$url = html_entity_decode( $matches[1] );
				} elseif ( wp_http_validate_url( $shipment->tracking_url ) ) {
					$url = $shipment->tracking_url;
				}
			}

			// Some shops paste the full tracking address in the number field.
			if ( ! $url && wp_http_validate_url( $number ) ) {
				$url    = $number;
				$number = '';
			}

			if ( $url || $number ) {
				return array(
					'tracking_url'    => $url ? esc_url_raw( $url ) : '',
					'tracking_number' => $number,
				);
			}
		}

		return array(
			'tracking_url'    => '',
			'tracking_number' => '',
		);
	}

	/**
	 * Tracking URL of an order (see get_tracking()).
	 *
	 * @since 2.7.0
	 *
	 * @param \stdClass $doli_order Dolibarr order.
	 *
	 * @return string
	 */
	public function get_tracking_url( $doli_order ) {
		return $this->get_tracking( $doli_order )['tracking_url'];
	}
}

Email_Order::g();
