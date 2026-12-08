<?php
/**
 * La classe gérant les fonctions principales des emails.
 *
 * @package   WPshop
 * @author    Eoxia <technique@eoxia.com>
 * @copyright (c) 2011-2026 Eoxia <technique@eoxia.com>.
 * @since     2.0.0
 * @version   2.7.0
 */

namespace wpshop;

use eoxia\Singleton_Util;
use eoxia\LOG_Util;

defined( 'ABSPATH' ) || exit;

/**
 * Emails Class.
 *
 * Every email of the shop has:
 * - a definition (get_definitions()): when it is sent, to whom, its default subject and text;
 * - a template post (post type wps-email): its subject (post title) and its text (post content),
 *   edited with the block editor and holding variables such as {order_number};
 * - settings (get_settings()): enabled, recipients (shop emails), invoice attached.
 *
 * The text is wrapped in a common HTML layout (view "emails/email-layout"), and the order
 * emails show the order details (view "emails/order-details"), both overridable in the theme
 * (wpshop/emails/<view>.php).
 */
class Emails extends Singleton_Util {

	/**
	 * Post type of the email templates (private pages before database version 1.0.4).
	 *
	 * @since 2.7.0
	 */
	const POST_TYPE = 'wps-email';

	/**
	 * Option holding the email settings.
	 *
	 * @since 2.7.0
	 */
	const OPTION = 'wps_emails_settings';

	/**
	 * Content and title of the emails, keyed by email: kept for compatibility (filled on demand).
	 *
	 * @since   2.0.0
	 * @version 2.7.0
	 *
	 * @var array
	 */
	public $emails = array();

	/**
	 * Le chemin vers le répertoire uploads/wpshop/logs.
	 *
	 * @var string
	 */
	public $log_emails_directory;

	/**
	 * Definitions of the emails, built on demand (translated strings: after the textdomain load).
	 *
	 * @var array|null
	 */
	private $definitions = null;

	/**
	 * Last wp_mail() error, for the admin notices.
	 *
	 * @var string
	 */
	private $last_error = '';

	/**
	 * Plain text version of the email being sent (PHPMailer AltBody).
	 *
	 * @var string
	 */
	private $alt_body = '';

	/**
	 * Le constructeur.
	 *
	 * @since   2.0.0
	 * @version 2.7.0
	 */
	protected function construct() {
		$wp_upload_dir = wp_upload_dir();

		$this->log_emails_directory = $wp_upload_dir['basedir'] . '/wpshop/logs/';
		wp_mkdir_p( $this->log_emails_directory );
	}

	/**
	 * Definitions of the emails, keyed by email.
	 *
	 * @since 2.7.0
	 *
	 * @return array[] {
	 *     @type string $label          Name in the settings.
	 *     @type string $description    When it is sent.
	 *     @type string $recipient      "customer" or "admin" (the shop).
	 *     @type string $context        "order", "account" or "password": the variables it can use.
	 *     @type string $subject        Default subject.
	 *     @type string $content        Default text (block markup).
	 *     @type bool   $attach_invoice Whether the invoice PDF can be attached (default value of the setting).
	 *     @type bool   $manual         Sent by hand from the order page.
	 * }
	 */
	public function get_definitions() {
		if ( null !== $this->definitions ) {
			return $this->definitions;
		}

		$definitions = array(
			'customer_new_account'     => array(
				'label'       => __( 'New account', 'wpshop' ),
				'description' => __( 'Sent to the customer when their account is created (at checkout or on the login page).', 'wpshop' ),
				'recipient'   => 'customer',
				'context'     => 'account',
				'subject'     => __( 'Welcome to {shop_name}', 'wpshop' ),
				'content'     => $this->paragraphs( array(
					__( 'Hello {customer_first_name},', 'wpshop' ),
					__( 'Your customer account on {shop_name} has been created. Your username is <strong>{customer_login}</strong>.', 'wpshop' ),
					'{set_password_link}',
					__( 'From your account, you can follow your orders, pay them and download your invoices: {account_link}.', 'wpshop' ),
					__( 'See you soon in our shop!', 'wpshop' ),
				) ),
			),
			'customer_current_order'   => array(
				'label'       => __( 'Order received', 'wpshop' ),
				'description' => __( 'Sent to the customer when they place an order, before the payment.', 'wpshop' ),
				'recipient'   => 'customer',
				'context'     => 'order',
				'subject'     => __( 'Your order {order_number} has been received', 'wpshop' ),
				'content'     => $this->paragraphs( array(
					__( 'Hello {customer_first_name},', 'wpshop' ),
					__( 'Thank you for your order! We have recorded it under the number <strong>{order_number}</strong>.', 'wpshop' ),
					__( 'We will let you know as soon as your payment is received. If the payment did not go through, you can pay your order from {account_link}.', 'wpshop' ),
					'{order_details}',
				) ),
			),
			'customer_paid_order'      => array(
				'label'          => __( 'Payment received', 'wpshop' ),
				'description'    => __( 'Sent to the customer when the order is paid (payment recorded in Dolibarr).', 'wpshop' ),
				'recipient'      => 'customer',
				'context'        => 'order',
				'attach_invoice' => true,
				'subject'        => __( 'Payment received for your order {order_number}', 'wpshop' ),
				'content'        => $this->paragraphs( array(
					__( 'Hello {customer_first_name},', 'wpshop' ),
					__( 'We have received your payment of <strong>{order_total}</strong> for the order {order_number}. Thank you!', 'wpshop' ),
					__( 'We are preparing your order and will let you know when it is shipped. Your invoice is available in {account_link}.', 'wpshop' ),
					'{order_details}',
				) ),
			),
			'customer_delivered_order' => array(
				'label'       => __( 'Order shipped', 'wpshop' ),
				'description' => __( 'Sent to the customer when the order is shipped (shipment or order closed in Dolibarr), with the tracking link if there is one.', 'wpshop' ),
				'recipient'   => 'customer',
				'context'     => 'order',
				'subject'     => __( 'Your order {order_number} has been shipped', 'wpshop' ),
				'content'     => $this->paragraphs( array(
					__( 'Hello {customer_first_name},', 'wpshop' ),
					__( 'Good news: your order {order_number} has been shipped.', 'wpshop' ),
					'{tracking_link}',
					__( 'Thank you for your trust, see you soon in our shop!', 'wpshop' ),
					'{order_details}',
				) ),
			),
			'customer_canceled_order'  => array(
				'label'       => __( 'Order canceled', 'wpshop' ),
				'description' => __( 'Sent to the customer when the order is canceled in Dolibarr.', 'wpshop' ),
				'recipient'   => 'customer',
				'context'     => 'order',
				'subject'     => __( 'Your order {order_number} has been canceled', 'wpshop' ),
				'content'     => $this->paragraphs( array(
					__( 'Hello {customer_first_name},', 'wpshop' ),
					__( 'Your order {order_number} of {order_date} has been canceled.', 'wpshop' ),
					__( 'If you have any question, simply reply to this email.', 'wpshop' ),
					'{order_details}',
				) ),
			),
			'customer_invoice'         => array(
				'label'          => __( 'Invoice e-mail', 'wpshop' ),
				'description'    => __( 'Sent by hand from the order page, with the invoice PDF.', 'wpshop' ),
				'recipient'      => 'customer',
				'context'        => 'order',
				'attach_invoice' => true,
				'manual'         => true,
				'subject'        => __( 'Your invoice for the order {order_number}', 'wpshop' ),
				'content'        => $this->paragraphs( array(
					__( 'Hello {customer_first_name},', 'wpshop' ),
					__( 'Please find attached the invoice {invoice_number} of your order {order_number}.', 'wpshop' ),
					__( 'You can also find all your invoices in {account_link}.', 'wpshop' ),
					'{order_details}',
				) ),
			),
			'customer_reset_password'  => array(
				'label'       => __( 'Forgotten password', 'wpshop' ),
				'description' => __( 'Replaces the WordPress email sent to customers who ask for a new password (not to the site editors).', 'wpshop' ),
				'recipient'   => 'customer',
				'context'     => 'password',
				'subject'     => __( 'Reset your password on {shop_name}', 'wpshop' ),
				'content'     => $this->paragraphs( array(
					__( 'Hello {customer_first_name},', 'wpshop' ),
					__( 'Someone asked for a new password for the account <strong>{customer_login}</strong>. If it was not you, simply ignore this email: nothing will change.', 'wpshop' ),
					'{reset_password_link}',
				) ),
			),
			'admin_new_order'          => array(
				'label'       => __( 'New order (shop)', 'wpshop' ),
				'description' => __( 'Sent to the shop when a customer places an order.', 'wpshop' ),
				'recipient'   => 'admin',
				'context'     => 'order',
				'subject'     => __( '[{shop_name}] New order {order_number} ({order_total})', 'wpshop' ),
				'content'     => $this->paragraphs( array(
					__( 'New order <strong>{order_number}</strong> from {customer_name} ({customer_email}), awaiting the online payment.', 'wpshop' ),
					__( 'See the order in Dolibarr: {order_admin_link}', 'wpshop' ),
					'{order_details}',
				) ),
			),
			'admin_paid_order'         => array(
				'label'       => __( 'Order paid (shop)', 'wpshop' ),
				'description' => __( 'Sent to the shop when an order is paid: it can be prepared.', 'wpshop' ),
				'recipient'   => 'admin',
				'context'     => 'order',
				'subject'     => __( '[{shop_name}] Order {order_number} paid ({order_total})', 'wpshop' ),
				'content'     => $this->paragraphs( array(
					__( 'The order <strong>{order_number}</strong> from {customer_name} ({customer_email}) has been paid: it can be prepared.', 'wpshop' ),
					__( 'See the order in Dolibarr: {order_admin_link}', 'wpshop' ),
					'{order_details}',
				) ),
			),
		);

		foreach ( $definitions as $key => $definition ) {
			$definitions[ $key ] = wp_parse_args( $definition, array(
				'attach_invoice' => false,
				'manual'         => false,
			) );
		}

		/**
		 * Filters the WPshop emails.
		 *
		 * @since 2.7.0
		 *
		 * @param array $definitions Definitions, keyed by email (see Emails::get_definitions()).
		 */
		$this->definitions = apply_filters( 'wps_emails', $definitions );

		return $this->definitions;
	}

	/**
	 * Definition of an email.
	 *
	 * @since 2.7.0
	 *
	 * @param string $key Email key.
	 *
	 * @return array|null
	 */
	public function get_definition( $key ) {
		$definitions = $this->get_definitions();

		return isset( $definitions[ $key ] ) ? $definitions[ $key ] : null;
	}

	/**
	 * Paragraph blocks, as the block editor saves them.
	 *
	 * @param string[] $lines One paragraph per line.
	 *
	 * @return string
	 */
	private function paragraphs( $lines ) {
		$blocks = array();

		foreach ( $lines as $line ) {
			$blocks[] = "<!-- wp:paragraph -->\n<p>" . $line . "</p>\n<!-- /wp:paragraph -->";
		}

		return implode( "\n\n", $blocks );
	}

	/**
	 * Settings of the emails, with their default values.
	 *
	 * @since 2.7.0
	 *
	 * @return array {
	 *     @type string $sender_name  "From" name.
	 *     @type string $sender_email "From" address.
	 *     @type int    $logo_id      Logo (media), 0 = site logo or icon.
	 *     @type string $color        Main color, '' = theme color.
	 *     @type string $footer       Footer text (variables allowed).
	 *     @type array  $emails       Per email: enabled, recipient (shop emails), attach_invoice.
	 * }
	 */
	public function get_settings() {
		$settings = get_option( self::OPTION, array() );
		$settings = is_array( $settings ) ? $settings : array();

		$settings = wp_parse_args( $settings, array(
			'sender_name'  => '',
			'sender_email' => '',
			'logo_id'      => 0,
			'color'        => '',
			'footer'       => '',
			'emails'       => array(),
		) );

		foreach ( $this->get_definitions() as $key => $definition ) {
			$email = isset( $settings['emails'][ $key ] ) && is_array( $settings['emails'][ $key ] ) ? $settings['emails'][ $key ] : array();

			$settings['emails'][ $key ] = wp_parse_args( $email, array(
				'enabled'        => true,
				'recipient'      => '',
				'attach_invoice' => (bool) $definition['attach_invoice'],
			) );
		}

		return $settings;
	}

	/**
	 * Address of the shop: WPshop setting "shop_email", or the site administration email.
	 *
	 * @since 2.7.0
	 *
	 * @return string
	 */
	public function get_shop_email() {
		$shop_options = get_option( 'wps_dolibarr', array() );
		$shop_email   = ! empty( $shop_options['shop_email'] ) ? $shop_options['shop_email'] : '';

		return is_email( $shop_email ) ? $shop_email : get_option( 'admin_email' );
	}

	/**
	 * Sender of the emails.
	 *
	 * @since 2.7.0
	 *
	 * @return array Name and address.
	 */
	public function get_sender() {
		$settings = $this->get_settings();

		return array(
			'name'  => '' !== $settings['sender_name'] ? $settings['sender_name'] : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'email' => is_email( $settings['sender_email'] ) ? $settings['sender_email'] : $this->get_shop_email(),
		);
	}

	/**
	 * Main color of the emails: setting, else the theme "primary" (or "accent", "contrast") color.
	 *
	 * @since 2.7.0
	 *
	 * @return string Hex color.
	 */
	public function get_color() {
		$settings = $this->get_settings();

		if ( sanitize_hex_color( $settings['color'] ) ) {
			return $settings['color'];
		}

		if ( function_exists( 'wp_get_global_settings' ) ) {
			$palette = wp_get_global_settings( array( 'color', 'palette', 'theme' ) );

			if ( is_array( $palette ) ) {
				foreach ( array( 'primary', 'accent', 'secondary', 'contrast' ) as $slug ) {
					foreach ( $palette as $color ) {
						if ( isset( $color['slug'], $color['color'] ) && $slug === $color['slug'] && sanitize_hex_color( $color['color'] ) ) {
							return $color['color'];
						}
					}
				}
			}
		}

		return '#1e1e1e';
	}

	/**
	 * Logo of the emails: setting, else the site logo, else the site icon.
	 *
	 * @since 2.7.0
	 *
	 * @return string URL, '' when there is none (the shop name is shown instead).
	 */
	public function get_logo_url() {
		$settings = $this->get_settings();
		$logo_id  = (int) $settings['logo_id'];

		if ( ! $logo_id ) {
			$logo_id = (int) get_theme_mod( 'custom_logo' );
		}

		if ( $logo_id ) {
			$url = wp_get_attachment_image_url( $logo_id, 'medium' );

			if ( $url ) {
				return $url;
			}
		}

		$icon = get_site_icon_url( 128 );

		return $icon ? $icon : '';
	}

	/**
	 * Template post of an email.
	 *
	 * @since 2.7.0
	 *
	 * @param string $key Email key.
	 *
	 * @return \WP_Post|null
	 */
	public function get_post( $key ) {
		$page_ids = get_option( 'wps_page_ids', array() );

		if ( empty( $page_ids[ $key ] ) ) {
			return null;
		}

		$post = get_post( (int) $page_ids[ $key ] );

		return ( $post && self::POST_TYPE === $post->post_type && 'trash' !== $post->post_status ) ? $post : null;
	}

	/**
	 * Subject (title) and text (content) of an email: template post, else defaults.
	 *
	 * @since 2.7.0
	 *
	 * @param string $key Email key.
	 *
	 * @return array Subject and content (raw, with variables).
	 */
	public function get_template( $key ) {
		$definition = $this->get_definition( $key );
		$post       = $this->get_post( $key );

		return array(
			'subject' => ( $post && '' !== trim( $post->post_title ) ) ? $post->post_title : $definition['subject'],
			'content' => ( $post && '' !== trim( $post->post_content ) ) ? $post->post_content : $definition['content'],
		);
	}

	/**
	 * Variables of the emails, for the help of the editor.
	 *
	 * @since 2.7.0
	 *
	 * @return array[] Variable => [ description, contexts ('' = all) ].
	 */
	public function get_variables_help() {
		return array(
			'{shop_name}'           => array( __( 'Name of the shop', 'wpshop' ), '' ),
			'{shop_url}'            => array( __( 'Address of the shop', 'wpshop' ), '' ),
			'{customer_name}'       => array( __( 'Customer name', 'wpshop' ), '' ),
			'{customer_first_name}' => array( __( 'Customer first name (or name)', 'wpshop' ), '' ),
			'{customer_email}'      => array( __( 'Customer email', 'wpshop' ), '' ),
			'{customer_login}'      => array( __( 'Customer username', 'wpshop' ), 'account password' ),
			'{account_url}'         => array( __( 'Address of the customer account', 'wpshop' ), '' ),
			'{account_link}'        => array( __( 'Link "your customer account"', 'wpshop' ), '' ),
			'{order_number}'        => array( __( 'Order number', 'wpshop' ), 'order' ),
			'{order_date}'          => array( __( 'Order date', 'wpshop' ), 'order' ),
			'{order_total}'         => array( __( 'Order total incl. tax', 'wpshop' ), 'order' ),
			'{order_status}'        => array( __( 'Order status', 'wpshop' ), 'order' ),
			'{order_details}'       => array( __( 'Order details: products, totals, address (added at the end when it is missing)', 'wpshop' ), 'order' ),
			'{tracking_number}'     => array( __( 'Tracking number of the Dolibarr shipment', 'wpshop' ), 'order' ),
			'{tracking_url}'        => array( __( 'Tracking address (carrier of the Dolibarr shipment)', 'wpshop' ), 'order' ),
			'{tracking_link}'       => array( __( 'Button "Track my parcel", or the tracking number when the carrier has no tracking address (nothing without tracking)', 'wpshop' ), 'order' ),
			'{invoice_number}'      => array( __( 'Invoice number', 'wpshop' ), 'order' ),
			'{order_admin_link}'    => array( __( 'Link to the order in Dolibarr (shop emails)', 'wpshop' ), 'order' ),
			'{set_password_link}'   => array( __( 'Button "Choose my password" (account created at checkout)', 'wpshop' ), 'account' ),
			'{reset_password_link}' => array( __( 'Button "Choose a new password"', 'wpshop' ), 'password' ),
		);
	}

	/**
	 * Sends an email of the shop.
	 *
	 * @since 2.7.0
	 *
	 * @param string $key     Email key.
	 * @param array  $context Data of the email (see Email_Context::build()): order, customer, tracking_url...
	 * @param array  $args {
	 *     @type string $to          Recipient, instead of the customer or the shop.
	 *     @type bool   $test        Test email: sent even when disabled, subject prefixed.
	 *     @type array  $attachments Extra attachments (paths).
	 * }
	 *
	 * @return bool Whether wp_mail() accepted the email.
	 */
	public function send( $key, $context = array(), $args = array() ) {
		$definition = $this->get_definition( $key );
		$this->last_error = '';

		if ( ! $definition ) {
			return false;
		}

		$args     = wp_parse_args( $args, array(
			'to'          => '',
			'test'        => false,
			'attachments' => array(),
		) );
		$settings = $this->get_settings();
		$email    = $settings['emails'][ $key ];

		if ( empty( $email['enabled'] ) && ! $args['test'] ) {
			return false;
		}

		$context = Email_Context::g()->build( $context );
		$to      = $args['to'];

		if ( '' === $to ) {
			if ( 'admin' === $definition['recipient'] ) {
				$to = '' !== trim( $email['recipient'] ) ? $email['recipient'] : $this->get_shop_email();
			} else {
				$to = $context['customer']['email'];
			}
		}

		$recipients = array_filter( array_map( 'trim', explode( ',', (string) $to ) ), 'is_email' );

		if ( empty( $recipients ) ) {
			$this->last_error = __( 'No valid recipient address.', 'wpshop' );
			LOG_Util::log( sprintf( 'Email %s not sent: no recipient', $key ), 'wpshop2' );
			return false;
		}

		$template    = $this->get_template( $key );
		$attachments = (array) $args['attachments'];
		$temp_files  = array();
		$uses_number = false !== strpos( $template['subject'] . $template['content'], '{invoice_number}' );

		if ( ! empty( $context['doli_order'] ) && ( ! empty( $email['attach_invoice'] ) || ( $uses_number && '' === $context['invoice_ref'] ) ) ) {
			$invoice = Email_Order::g()->get_invoice( $context['doli_order'] );

			if ( $invoice && '' === $context['invoice_ref'] ) {
				$context['invoice_ref'] = (string) $invoice->ref;
			}

			$invoice_file = ( $invoice && ! empty( $email['attach_invoice'] ) ) ? Email_Order::g()->get_invoice_file( $context['doli_order'], $invoice ) : '';

			if ( $invoice_file ) {
				$attachments[] = $invoice_file;
				$temp_files[]  = $invoice_file;
			}
		}

		$subject = wp_specialchars_decode( wp_strip_all_tags( $this->replace_variables( $template['subject'], $context, false ) ), ENT_QUOTES );

		if ( $args['test'] ) {
			/* translators: %s: email subject. */
			$subject = sprintf( __( '[Test] %s', 'wpshop' ), $subject );
		}

		$body = $this->render( $key, $context, $template['content'], $subject );

		$sender  = $this->get_sender();
		$headers = array(
			'From: ' . $this->encode_name( $sender['name'] ) . ' <' . $sender['email'] . '>',
			'Content-Type: text/html; charset=UTF-8',
		);

		if ( 'customer' === $definition['recipient'] && $this->get_shop_email() !== $sender['email'] ) {
			$headers[] = 'Reply-To: ' . $this->get_shop_email();
		} elseif ( 'admin' === $definition['recipient'] && ! empty( $context['customer']['email'] ) ) {
			// The shop answers the customer directly.
			$headers[] = 'Reply-To: ' . $context['customer']['email'];
		}

		/**
		 * Filters an email of the shop before it is sent.
		 *
		 * @since 2.7.0
		 *
		 * @param array  $mail    to, subject, body, headers, attachments.
		 * @param string $key     Email key.
		 * @param array  $context Data of the email.
		 */
		$mail = apply_filters( 'wps_email_before_send', array(
			'to'          => $recipients,
			'subject'     => $subject,
			'body'        => $body,
			'headers'     => $headers,
			'attachments' => $attachments,
		), $key, $context );

		$this->alt_body = $this->to_plain_text( $mail['body'] );

		add_action( 'phpmailer_init', array( $this, 'set_alt_body' ) );
		add_action( 'wp_mail_failed', array( $this, 'catch_error' ) );

		$sent = wp_mail( $mail['to'], $mail['subject'], $mail['body'], $mail['headers'], $mail['attachments'] );

		remove_action( 'phpmailer_init', array( $this, 'set_alt_body' ) );
		remove_action( 'wp_mail_failed', array( $this, 'catch_error' ) );
		$this->alt_body = '';

		foreach ( $temp_files as $file ) {
			wp_delete_file( $file );
			@rmdir( dirname( $file ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
		}

		$this->log_emails( array(
			'user_id'    => ! empty( $context['customer']['user_id'] ) ? $context['customer']['user_id'] : 0,
			'user_email' => implode( ',', $mail['to'] ),
			'title'      => $mail['subject'] . ( $sent ? '' : ' (FAILED: ' . $this->last_error . ')' ),
		) );

		/**
		 * Fires after an email of the shop was handed to wp_mail().
		 *
		 * @since 2.7.0
		 *
		 * @param string $key     Email key.
		 * @param bool   $sent    Whether wp_mail() accepted it.
		 * @param array  $mail    to, subject, body, headers, attachments.
		 * @param array  $context Data of the email.
		 */
		do_action( 'wps_email_sent', $key, $sent, $mail, $context );

		return $sent;
	}

	/**
	 * Envoie un mail (compatibility wrapper of send()).
	 *
	 * @since   2.0.0
	 * @version 2.7.0
	 *
	 * @param string $to         Email du destinataire ('' = the customer of the order, or the shop).
	 * @param string $type_email Email key, e.g. 'customer_new_account'.
	 * @param array  $data       Data of the event: order, third_party, contact, url, attachments...
	 *
	 * @return bool
	 */
	public function send_mail( $to, $type_email, $data = array() ) {
		$attachments = ! empty( $data['attachments'] ) ? (array) $data['attachments'] : array();
		unset( $data['attachments'] );

		return $this->send( $type_email, $data, array(
			'to'          => (string) $to,
			'attachments' => $attachments,
		) );
	}

	/**
	 * Last error of wp_mail(), '' when none.
	 *
	 * @since 2.7.0
	 *
	 * @return string
	 */
	public function get_last_error() {
		return $this->last_error;
	}

	/**
	 * Keeps the wp_mail() error message.
	 *
	 * @param \WP_Error $error Error.
	 */
	public function catch_error( $error ) {
		$this->last_error = is_wp_error( $error ) ? $error->get_error_message() : '';
	}

	/**
	 * Adds the plain text version, read by the mail clients without HTML (and the spam filters).
	 *
	 * @param \PHPMailer\PHPMailer\PHPMailer $phpmailer Mailer.
	 */
	public function set_alt_body( $phpmailer ) {
		if ( '' !== $this->alt_body ) {
			$phpmailer->AltBody = $this->alt_body; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		}
	}

	/**
	 * Full HTML of an email: text with variables replaced, order details, common layout.
	 *
	 * @since 2.7.0
	 *
	 * @param string      $key     Email key.
	 * @param array       $context Data built by Email_Context::build().
	 * @param string|null $content Raw text, null = template post.
	 * @param string      $subject Subject (hidden preview text of the mail clients).
	 *
	 * @return string
	 */
	public function render( $key, $context, $content = null, $subject = '' ) {
		$definition = $this->get_definition( $key );

		if ( null === $content ) {
			$content = $this->get_template( $key )['content'];
		}

		$has_details = false !== strpos( $content, '{order_details}' );

		$html = has_blocks( $content ) ? do_blocks( $content ) : wpautop( $content );
		$html = $this->replace_variables( $html, $context, true );

		// Customized texts written before the variables: the order emails still show the order.
		if ( ! $has_details && 'order' === $definition['context'] && ! empty( $context['order'] ) ) {
			$html .= $this->render_order_details( $context );
		}

		$settings = $this->get_settings();
		$color    = $this->get_color();

		return $this->get_view( 'email-layout', array(
			'content'   => $html,
			'subject'   => $subject,
			'color'     => $color,
			'logo_url'  => $this->get_logo_url(),
			'shop_name' => $context['shop']['name'],
			'shop_url'  => $context['shop']['url'],
			'footer'    => $this->replace_variables( '' !== trim( $settings['footer'] ) ? $settings['footer'] : '{shop_name} — {shop_url}', $context, true ),
			'email_key' => $key,
			'context'   => $context,
		) );
	}

	/**
	 * Order details table of an email.
	 *
	 * @since 2.7.0
	 *
	 * @param array $context Data built by Email_Context::build().
	 *
	 * @return string
	 */
	public function render_order_details( $context ) {
		if ( empty( $context['order'] ) ) {
			return '';
		}

		return $this->get_view( 'order-details', array(
			'order'    => $context['order'],
			'customer' => $context['customer'],
			'color'    => $this->get_color(),
			'context'  => $context,
		) );
	}

	/**
	 * Output of a front view of the emails module (overridable in the theme: wpshop/emails/<view>.php).
	 *
	 * @param string $view Name.
	 * @param array  $vars Variables of the view.
	 *
	 * @return string
	 */
	private function get_view( $view, $vars ) {
		extract( $vars ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract

		ob_start();
		include Template_Util::get_template_part( 'emails', $view );
		return ob_get_clean();
	}

	/**
	 * Replaces the variables of a text.
	 *
	 * @since 2.7.0
	 *
	 * @param string $text    Text.
	 * @param array  $context Data built by Email_Context::build().
	 * @param bool   $html    HTML text (buttons, table and links) or plain text (subject).
	 *
	 * @return string
	 */
	public function replace_variables( $text, $context, $html = true ) {
		$values = $this->get_variable_values( $context, $html );

		if ( $html ) {
			// A block variable alone in its paragraph replaces the whole paragraph (no <p> around a table).
			$text = preg_replace_callback( '#<p[^>]*>\s*(\{(?:order_details|tracking_link|reset_password_link|set_password_link)\})\s*</p>#', function ( $matches ) use ( $values ) {
				return isset( $values[ $matches[1] ] ) ? $values[ $matches[1] ] : $matches[0];
			}, $text );
		}

		$text = strtr( $text, $values );

		// Paragraphs left empty by a variable without value (e.g. no tracking link).
		return $html ? preg_replace( '#<p[^>]*>\s*</p>\s*#', '', $text ) : $text;
	}

	/**
	 * Values of the variables.
	 *
	 * @param array $context Data built by Email_Context::build().
	 * @param bool  $html    Escaped HTML values, or plain text.
	 *
	 * @return array Variable => value.
	 */
	private function get_variable_values( $context, $html ) {
		$order    = $context['order'];
		$customer = $context['customer'];
		$text     = array(
			'{shop_name}'           => $context['shop']['name'],
			'{shop_url}'            => $context['shop']['url'],
			'{site_title}'          => $context['shop']['name'],
			'{customer_name}'       => $customer['name'],
			'{customer_first_name}' => '' !== $customer['first_name'] ? $customer['first_name'] : $customer['name'],
			'{customer_email}'      => $customer['email'],
			'{customer_login}'      => $customer['login'],
			'{account_url}'         => $context['account_url'],
			'{order_number}'        => $order ? $order['ref'] : '',
			'{order_date}'          => $order ? $order['date'] : '',
			'{order_total}'         => $order ? $order['total_ttc_formatted'] : '',
			'{order_status}'        => $order ? $order['status_text'] : '',
			'{tracking_url}'        => $context['tracking_url'],
			'{tracking_number}'     => $context['tracking_number'],
			'{invoice_number}'      => $context['invoice_ref'],
			'{reset_password_url}'  => $context['reset_password_url'],
		);

		if ( ! $html ) {
			return array_merge( $text, array(
				'{account_link}'        => $context['account_url'],
				'{order_details}'       => '',
				'{tracking_link}'       => '' !== $context['tracking_url'] ? $context['tracking_url'] : $context['tracking_number'],
				'{order_admin_link}'    => $order ? $order['admin_url'] : '',
				'{reset_password_link}' => $context['reset_password_url'],
				'{set_password_link}'   => $context['set_password_url'],
			) );
		}

		$values = array_map( 'esc_html', $text );

		// "34,90 €" kept on one line.
		$values['{order_total}'] = str_replace( ' ', '&nbsp;', $values['{order_total}'] );

		foreach ( array( '{shop_url}', '{account_url}', '{tracking_url}', '{reset_password_url}' ) as $url_variable ) {
			$values[ $url_variable ] = esc_url( $text[ $url_variable ] );
		}

		$color = $this->get_color();

		$values['{account_link}']        = '<a href="' . esc_url( $context['account_url'] ) . '" style="color:' . esc_attr( $color ) . ';">' . esc_html__( 'your customer account', 'wpshop' ) . '</a>';
		$values['{order_details}']       = $this->render_order_details( $context );
		$values['{tracking_link}']       = '';

		if ( '' !== $context['tracking_url'] ) {
			$values['{tracking_link}'] = $this->button( $context['tracking_url'], __( 'Track my parcel', 'wpshop' ), $color );
		} elseif ( '' !== $context['tracking_number'] ) {
			// Carrier without tracking address in Dolibarr: the customer tracks the parcel with the number.
			/* translators: %s: parcel tracking number. */
			$values['{tracking_link}'] = '<p>' . sprintf( esc_html__( 'Parcel tracking number: %s', 'wpshop' ), '<strong>' . esc_html( $context['tracking_number'] ) . '</strong>' ) . '</p>';
		}
		$values['{reset_password_link}'] = '' !== $context['reset_password_url'] ? $this->button( $context['reset_password_url'], __( 'Choose a new password', 'wpshop' ), $color ) : '';
		$values['{set_password_link}']   = '' !== $context['set_password_url'] ? $this->button( $context['set_password_url'], __( 'Choose my password', 'wpshop' ), $color ) : '';
		$values['{order_admin_link}']    = ( $order && $order['admin_url'] ) ? '<a href="' . esc_url( $order['admin_url'] ) . '" style="color:' . esc_attr( $color ) . ';">' . esc_html( $order['ref'] ) . '</a>' : '';

		return $values;
	}

	/**
	 * Button of an email (table: displayed the same way in Outlook).
	 *
	 * @param string $url   Link.
	 * @param string $label Text.
	 * @param string $color Background color.
	 *
	 * @return string
	 */
	public function button( $url, $label, $color ) {
		return '<table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:24px 0;"><tr>'
			. '<td style="border-radius:6px;background:' . esc_attr( $color ) . ';">'
			. '<a href="' . esc_url( $url ) . '" style="display:inline-block;padding:12px 24px;font-weight:600;color:' . esc_attr( $this->get_contrast_color( $color ) ) . ';text-decoration:none;border-radius:6px;">' . esc_html( $label ) . '</a>'
			. '</td></tr></table>';
	}

	/**
	 * Readable text color (black or white) on a background.
	 *
	 * @since 2.7.0
	 *
	 * @param string $color Hex background color.
	 *
	 * @return string
	 */
	public function get_contrast_color( $color ) {
		$hex = ltrim( (string) $color, '#' );

		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		if ( 6 !== strlen( $hex ) ) {
			return '#ffffff';
		}

		$luminance = ( 0.299 * hexdec( substr( $hex, 0, 2 ) ) + 0.587 * hexdec( substr( $hex, 2, 2 ) ) + 0.114 * hexdec( substr( $hex, 4, 2 ) ) ) / 255;

		return $luminance > 0.6 ? '#1e1e1e' : '#ffffff';
	}

	/**
	 * Plain text version of an HTML email.
	 *
	 * @param string $html HTML.
	 *
	 * @return string
	 */
	private function to_plain_text( $html ) {
		$html = preg_replace( '#<(style|head)[^>]*>.*?</\1>#si', '', $html );
		// Keep the address of the links ("Track my parcel: https://...").
		$html = preg_replace( '#<a[^>]+href="([^"]+)"[^>]*>(.*?)</a>#si', '$2 ($1)', $html );
		$html = preg_replace( '#<br\s*/?>|</(p|tr|h[1-6]|table|div)>#i', "\n", $html );
		$html = preg_replace( '#</t[dh]>#i', "\t", $html );
		$text = html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' );
		$text = preg_replace( "/[ \t]+\n/", "\n", $text );
		$text = preg_replace( "/\n{3,}/", "\n\n", $text );

		return trim( $text );
	}

	/**
	 * "From" name, encoded when needed.
	 *
	 * @param string $name Name.
	 *
	 * @return string
	 */
	private function encode_name( $name ) {
		$name = str_replace( array( '"', "\r", "\n" ), '', $name );

		return preg_match( '/[,;:<>@()\[\]]/', $name ) ? '"' . $name . '"' : $name;
	}

	/**
	 * Création des lignes de log des mails envoyés.
	 *
	 * @since   2.0.0
	 * @version 2.7.0
	 *
	 * @param array $data_email Les données du mails envoyé.
	 */
	public function log_emails( $data_email ) {
		$filepath = $this->log_emails_directory . 'log.txt';

		if ( ! is_dir( $this->log_emails_directory ) || ( file_exists( $filepath ) && ! is_writable( $filepath ) ) ) {
			return;
		}

		$line = current_time( 'Y-m-d|H:i:s' ) . '|Email|' . $data_email['user_id'] . '|' . $data_email['user_email'] . '|' . str_replace( array( "\r", "\n", '|' ), ' ', $data_email['title'] ) . "|\n";

		file_put_contents( $filepath, $line, FILE_APPEND | LOCK_EX ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}

	/**
	 * IDs of the email template posts, keyed by email.
	 *
	 * @since 2.7.0
	 *
	 * @return int[]
	 */
	public function get_email_post_ids() {
		$page_ids = get_option( 'wps_page_ids', array() );
		$ids      = array();
		// "customer_completed_order" (never sent) is kept for the migration of the old sites.
		$keys = array_merge( array_keys( $this->get_definitions() ), array_keys( (array) Pages::g()->page_state_titles_private ) );

		foreach ( array_unique( $keys ) as $key ) {
			if ( ! empty( $page_ids[ $key ] ) ) {
				$ids[ $key ] = (int) $page_ids[ $key ];
			}
		}

		return $ids;
	}

	/**
	 * Creates the missing email template posts, with the default subject and text.
	 *
	 * @since 2.7.0
	 */
	public function create_email_posts() {
		$page_ids = get_option( 'wps_page_ids', array() );
		$page_ids = is_array( $page_ids ) ? $page_ids : array();
		$changed  = false;

		foreach ( $this->get_definitions() as $key => $definition ) {
			if ( $this->get_post( $key ) ) {
				continue;
			}

			$post_id = wp_insert_post( array(
				'post_title'   => $definition['subject'],
				'post_type'    => self::POST_TYPE,
				'post_name'    => $key,
				'post_status'  => 'private',
				'post_content' => $definition['content'],
			) );

			if ( $post_id && ! is_wp_error( $post_id ) ) {
				$page_ids[ $key ] = $post_id;
				$changed          = true;
			}
		}

		if ( $changed ) {
			update_option( 'wps_page_ids', $page_ids );
			Pages::g()->page_ids = $page_ids;
		}
	}

	/**
	 * Gives the default subject and text to the template posts never customized (the old defaults
	 * were English and without the order: "Paid order", "Delivered order"...). Customized ones are kept.
	 *
	 * @since 2.7.0
	 */
	public function update_default_templates() {
		$old_contents = array(
			'Welcome <br> This email confirms that your account has been created. <br> Thank you for your trust and see you soon on our shop.',
			'Hello <br> We have just recorded your order, thank you to send us your payment. <br> We thank you for your confidence and see you soon on our shop.',
			'Hello <br> This email confirms that your payment for your recent order has just been validated. <br> See you soon on our shop.',
			'Hello <br> You can access your invoices by logging in to your account.',
			'Paid order',
			'Delivered order',
			'',
		);
		$old_titles   = array( 'New account', 'Current order', 'Paid order', 'Invoice', 'Delivered order', 'Nouveau compte', 'Commande en cours', 'Commande payée', 'Factures', 'Facture', 'Commande livrée' );

		foreach ( $this->get_definitions() as $key => $definition ) {
			$post = $this->get_post( $key );

			if ( ! $post ) {
				continue;
			}

			$update = array( 'ID' => $post->ID );

			if ( in_array( trim( $post->post_content ), $old_contents, true ) ) {
				$update['post_content'] = $definition['content'];
			}

			if ( in_array( trim( $post->post_title ), $old_titles, true ) ) {
				$update['post_title'] = $definition['subject'];
			}

			if ( count( $update ) > 1 ) {
				wp_update_post( wp_slash( $update ) );
			}
		}
	}

	/**
	 * Moves the email templates out of the pages. Same posts, IDs and content:
	 * only the post type changes, so the settings links and the sending keep working.
	 *
	 * @since 2.7.0
	 */
	public function migrate_email_posts() {
		foreach ( $this->get_email_post_ids() as $post_id ) {
			$post = get_post( $post_id );

			if ( $post && 'page' === $post->post_type ) {
				set_post_type( $post_id, self::POST_TYPE );
			}
		}
	}

	/**
	 * URL of the preview of an email (sample order).
	 *
	 * @since 2.7.0
	 *
	 * @param string $key Email key.
	 *
	 * @return string
	 */
	public function get_preview_url( $key ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=wps_email_preview&email=' . rawurlencode( $key ) ), 'wps_email_preview' );
	}

	/**
	 * URL sending a test of an email (sample order) to the current user.
	 *
	 * @since 2.7.0
	 *
	 * @param string $key      Email key.
	 * @param string $redirect Back to.
	 *
	 * @return string
	 */
	public function get_test_url( $key, $redirect ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=wps_email_test&email=' . rawurlencode( $key ) . '&redirect=' . rawurlencode( $redirect ) ), 'wps_email_test' );
	}

	/**
	 * Address proposed for the test emails: the last one used, else the current user's.
	 *
	 * @since 2.7.0
	 *
	 * @return string
	 */
	public function get_test_address() {
		$last = get_user_meta( get_current_user_id(), 'wps_email_test_to', true );

		return is_email( $last ) ? $last : wp_get_current_user()->user_email;
	}

	/**
	 * URL of the "E-mails" tab of the WPshop settings.
	 *
	 * @since 2.7.0
	 *
	 * @return string
	 */
	public function get_settings_url() {
		return admin_url( 'admin.php?page=wps-settings&tab=emails' );
	}
}

Emails::g();
