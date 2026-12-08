<?php
/**
 * La classe gérant les actions des emails.
 *
 * @package   WPshop
 * @author    Eoxia <technique@eoxia.com>
 * @copyright (c) 2011-2026 Eoxia <technique@eoxia.com>.
 * @since     2.0.0
 * @version   2.7.0
 */

namespace wpshop;

use eoxia\View_Util;
use eoxia\LOG_Util;

defined( 'ABSPATH' ) || exit;

/**
 * Emails Action Class.
 */
class Emails_Action {

	/**
	 * Le constructeur.
	 *
	 * @since   2.0.0
	 * @version 2.7.0
	 */
	public function __construct() {
		// Before WPshop::default_install() (init 10), which creates and migrates the email posts.
		add_action( 'init', array( $this, 'register_post_type' ), 5 );
		add_action( 'load-edit.php', array( $this, 'redirect_email_list' ) );
		add_filter( 'parent_file', array( $this, 'highlight_settings_menu' ) );
		add_filter( 'submenu_file', array( $this, 'highlight_settings_submenu' ) );

		// Editor of an email: variables, preview, test.
		add_action( 'add_meta_boxes_' . Emails::POST_TYPE, array( $this, 'add_meta_boxes' ) );
		add_action( 'admin_notices', array( $this, 'display_notice' ) );

		// Settings → E-mails.
		add_action( 'admin_post_wps_update_emails_settings', array( $this, 'save_settings' ) );
		add_action( 'admin_post_wps_email_preview', array( $this, 'preview' ) );
		add_action( 'admin_post_wps_email_test', array( $this, 'send_test' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_settings_scripts' ) );

		// Order emails: doliwpshop tells WordPress when an order changes; hourly check as a fallback.
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_action( Email_Watcher::CRON_HOOK, array( Email_Watcher::g(), 'check_orders' ) );
		add_action( 'init', array( $this, 'schedule_watcher' ), 20 );

		// Order page: emails sent, send one by hand.
		add_action( 'wps_order', array( $this, 'order_metabox' ), 50, 1 );
		add_action( 'admin_post_wps_send_order_email', array( $this, 'send_order_email' ) );

		// Forgotten password of the customers.
		add_filter( 'retrieve_password_notification_email', array( $this, 'reset_password_email' ), 10, 4 );
	}

	/**
	 * Registers the email templates post type: editable with the block editor,
	 * but kept out of the Pages list, the front, the search and the link pickers.
	 *
	 * @since 2.7.0
	 */
	public function register_post_type() {
		register_post_type( Emails::POST_TYPE, array(
			'labels'              => array(
				'name'               => __( 'E-mails', 'wpshop' ),
				'singular_name'      => __( 'E-mail', 'wpshop' ),
				'edit_item'          => __( 'Edit the e-mail', 'wpshop' ),
				'view_item'          => __( 'View the e-mail', 'wpshop' ),
				'item_updated'       => __( 'E-mail updated.', 'wpshop' ),
				'not_found'          => __( 'No e-mail found.', 'wpshop' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => false,
			'show_in_nav_menus'   => false,
			'show_in_admin_bar'   => false,
			'show_in_rest'        => true,
			'rewrite'             => false,
			'query_var'           => false,
			'has_archive'         => false,
			'hierarchical'        => false,
			'capability_type'     => 'page',
			'map_meta_cap'        => true,
			'supports'            => array( 'title', 'editor', 'revisions' ),
		) );
	}

	/**
	 * The emails are managed from WPshop → Settings → E-mails: send their list there
	 * (e.g. the block editor "back" button).
	 *
	 * @since 2.7.0
	 */
	public function redirect_email_list() {
		if ( isset( $_GET['post_type'] ) && Emails::POST_TYPE === $_GET['post_type'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			wp_safe_redirect( Emails::g()->get_settings_url() );
			exit;
		}
	}

	/**
	 * Highlights the WPshop menu while an email is being edited.
	 *
	 * @since 2.7.0
	 *
	 * @param string $parent_file The parent menu slug.
	 *
	 * @return string
	 */
	public function highlight_settings_menu( $parent_file ) {
		return $this->is_email_screen() ? 'wpshop' : $parent_file;
	}

	/**
	 * Highlights WPshop → Settings while an email is being edited.
	 *
	 * @since 2.7.0
	 *
	 * @param string|null $submenu_file The submenu slug.
	 *
	 * @return string|null
	 */
	public function highlight_settings_submenu( $submenu_file ) {
		return $this->is_email_screen() ? 'wps-settings' : $submenu_file;
	}

	/**
	 * Whether the current admin screen edits an email.
	 *
	 * @since 2.7.0
	 *
	 * @return bool
	 */
	private function is_email_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return $screen && Emails::POST_TYPE === $screen->post_type;
	}

	/**
	 * Email key of a template post.
	 *
	 * @param int $post_id Post ID.
	 *
	 * @return string '' when the post is not a WPshop email.
	 */
	private function get_key_of_post( $post_id ) {
		$key = array_search( (int) $post_id, Emails::g()->get_email_post_ids(), true );

		return ( false !== $key && Emails::g()->get_definition( $key ) ) ? $key : '';
	}

	/**
	 * Meta box of the email editor: when it is sent, variables, preview and test.
	 *
	 * @since 2.7.0
	 *
	 * @param \WP_Post $post Email post.
	 */
	public function add_meta_boxes( $post ) {
		$key = $this->get_key_of_post( $post->ID );

		if ( ! $key ) {
			return;
		}

		add_meta_box( 'wps-email-help', __( 'WPshop e-mail', 'wpshop' ), array( $this, 'email_help_metabox' ), null, 'side', 'high', array( 'key' => $key ) );
	}

	/**
	 * Content of the meta box of the email editor.
	 *
	 * @param \WP_Post $post Email post.
	 * @param array    $box  Meta box (args: key).
	 */
	public function email_help_metabox( $post, $box ) {
		$key        = $box['args']['key'];
		$definition = Emails::g()->get_definition( $key );
		$variables  = array_filter( Emails::g()->get_variables_help(), function ( $variable ) use ( $definition ) {
			return '' === $variable[1] || in_array( $definition['context'], explode( ' ', $variable[1] ), true );
		} );

		View_Util::exec( 'wpshop', 'emails', 'admin/metabox-email-help', array(
			'key'         => $key,
			'definition'  => $definition,
			'variables'   => $variables,
			'preview_url' => Emails::g()->get_preview_url( $key ),
			'test_url'    => Emails::g()->get_test_url( $key, get_edit_post_link( $post->ID, 'raw' ) ),
		) );
	}

	/**
	 * Preview of an email with a sample order.
	 *
	 * @since 2.7.0
	 */
	public function preview() {
		check_admin_referer( 'wps_email_preview' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wpshop' ), 403 );
		}

		$key = isset( $_GET['email'] ) ? sanitize_key( wp_unslash( $_GET['email'] ) ) : '';

		if ( ! Emails::g()->get_definition( $key ) ) {
			wp_die( esc_html__( 'Unknown e-mail.', 'wpshop' ), 404 );
		}

		$context  = Email_Context::g()->get_sample();
		$template = Emails::g()->get_template( $key );
		$subject  = Emails::g()->replace_variables( $template['subject'], $context, false );

		header( 'Content-Type: text/html; charset=UTF-8' );
		echo Emails::g()->render( $key, $context, $template['content'], $subject ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Sends a test of an email (sample order) to the current user.
	 *
	 * @since 2.7.0
	 */
	public function send_test() {
		check_admin_referer( 'wps_email_test' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wpshop' ), 403 );
		}

		$key      = isset( $_GET['email'] ) ? sanitize_key( wp_unslash( $_GET['email'] ) ) : '';
		$redirect = isset( $_GET['redirect'] ) ? esc_url_raw( wp_unslash( $_GET['redirect'] ) ) : '';
		$redirect = $redirect ? $redirect : Emails::g()->get_settings_url();
		$to       = isset( $_GET['to'] ) ? sanitize_email( wp_unslash( $_GET['to'] ) ) : wp_get_current_user()->user_email;

		if ( ! Emails::g()->get_definition( $key ) ) {
			wp_safe_redirect( $redirect );
			exit;
		}

		if ( ! is_email( $to ) ) {
			$this->set_notice( __( 'The test e-mail could not be sent: invalid e-mail address.', 'wpshop' ), 'error' );
			wp_safe_redirect( $redirect );
			exit;
		}

		// Proposed again for the next test.
		update_user_meta( get_current_user_id(), 'wps_email_test_to', $to );

		$sent = Emails::g()->send( $key, Email_Context::g()->get_sample(), array(
			'to'   => $to,
			'test' => true,
		) );

		if ( $sent ) {
			/* translators: %s: email address. */
			$this->set_notice( sprintf( __( 'Test e-mail sent to %s.', 'wpshop' ), $to ) );
		} else {
			/* translators: %s: error message. */
			$this->set_notice( sprintf( __( 'The test e-mail could not be sent: %s', 'wpshop' ), Emails::g()->get_last_error() ? Emails::g()->get_last_error() : __( 'unknown error, check the e-mail sending of the site.', 'wpshop' ) ), 'error' );
		}

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Saves Settings → E-mails.
	 *
	 * @since 2.7.0
	 */
	public function save_settings() {
		check_admin_referer( 'wps_update_emails_settings' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wpshop' ), 403 );
		}

		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized below.
		$posted   = isset( $_POST['wps_emails'] ) && is_array( $_POST['wps_emails'] ) ? wp_unslash( $_POST['wps_emails'] ) : array();
		// phpcs:enable
		$settings = Emails::g()->get_settings();
		$color    = isset( $posted['color'] ) ? sanitize_hex_color( $posted['color'] ) : '';

		$settings['sender_name']  = isset( $posted['sender_name'] ) ? sanitize_text_field( $posted['sender_name'] ) : '';
		$settings['sender_email'] = isset( $posted['sender_email'] ) ? sanitize_email( $posted['sender_email'] ) : '';
		$settings['logo_id']      = isset( $posted['logo_id'] ) ? absint( $posted['logo_id'] ) : 0;
		$settings['color']        = ( $color && empty( $posted['color_auto'] ) ) ? $color : '';
		$settings['footer']       = isset( $posted['footer'] ) ? wp_kses_post( $posted['footer'] ) : '';

		foreach ( Emails::g()->get_definitions() as $key => $definition ) {
			$email      = isset( $posted['emails'][ $key ] ) && is_array( $posted['emails'][ $key ] ) ? $posted['emails'][ $key ] : array();
			$recipients = isset( $email['recipient'] ) ? array_filter( array_map( 'sanitize_email', explode( ',', $email['recipient'] ) ) ) : array();

			$settings['emails'][ $key ] = array(
				'enabled'        => ! empty( $email['enabled'] ),
				'recipient'      => 'admin' === $definition['recipient'] ? implode( ', ', $recipients ) : '',
				'attach_invoice' => $definition['attach_invoice'] ? ! empty( $email['attach_invoice'] ) : false,
			);
		}

		update_option( Emails::OPTION, $settings );

		set_transient( 'updated_wpshop_option_' . get_current_user_id(), __( 'Your options has been successfully saved', 'wpshop' ), 30 );

		wp_safe_redirect( Emails::g()->get_settings_url() );
		exit;
	}

	/**
	 * Media library for the logo field of Settings → E-mails.
	 *
	 * @param string $hook_suffix Admin page.
	 */
	public function enqueue_settings_scripts( $hook_suffix ) {
		if ( false === strpos( $hook_suffix, 'wps-settings' ) || ! isset( $_GET['tab'] ) || 'emails' !== trim( sanitize_key( wp_unslash( $_GET['tab'] ) ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		wp_enqueue_media();
	}

	/**
	 * Route called by doliwpshop when an order changes in Dolibarr (paid, shipped, closed,
	 * canceled). Authenticated with the WPshop API key, like the other Dolibarr routes.
	 *
	 * @since 2.7.0
	 */
	public function register_routes() {
		register_rest_route( 'wpshop/v2', '/order/notify', array(
			'methods'             => array( 'POST' ),
			'callback'            => array( $this, 'notify_order' ),
			'permission_callback' => function ( $request ) {
				return \eoxia\Rest_Class::g()->check_cap( 'get', $request );
			},
			'args'                => array(
				'order_id' => array(
					'required'          => true,
					'type'              => 'integer',
					'minimum'           => 1,
					'sanitize_callback' => 'absint',
				),
			),
		) );
	}

	/**
	 * An order changed in Dolibarr: the data sent is not trusted, the order is read again in
	 * Dolibarr and the emails due are sent (once). Orders not placed on the shop are ignored.
	 *
	 * @since 2.7.0
	 *
	 * @param \WP_REST_Request $request Request (order_id: Dolibarr order ID).
	 *
	 * @return \WP_REST_Response
	 */
	public function notify_order( $request ) {
		$doli_id = (int) $request['order_id'];
		$entry   = Email_Watcher::g()->get_entry( $doli_id );

		if ( empty( $entry['watch'] ) ) {
			return new \WP_REST_Response( array(
				'order_id'  => $doli_id,
				'processed' => false,
				'reason'    => 'not_watched',
			), 200 );
		}

		$doli_order = Request_Util::get( 'orders/' . $doli_id );

		if ( ! is_object( $doli_order ) || empty( $doli_order->id ) ) {
			return new \WP_REST_Response( array(
				'order_id'  => $doli_id,
				'processed' => false,
				'reason'    => 'not_found',
			), 404 );
		}

		$before = $entry['sent'];

		Email_Watcher::g()->process( $doli_order );

		$entry = Email_Watcher::g()->get_entry( $doli_id );

		return new \WP_REST_Response( array(
			'order_id'  => $doli_id,
			'processed' => true,
			'sent'      => array_keys( array_diff_key( $entry['sent'], $before ) ),
		), 200 );
	}

	/**
	 * Schedules the hourly check of the watched orders (fallback when Dolibarr could not
	 * tell WordPress). Replaces the former 10 minutes schedule.
	 */
	public function schedule_watcher() {
		$schedule = wp_get_schedule( Email_Watcher::CRON_HOOK );

		if ( $schedule && 'hourly' !== $schedule ) {
			wp_clear_scheduled_hook( Email_Watcher::CRON_HOOK );
			$schedule = false;
		}

		if ( ! $schedule && Settings::g()->dolibarr_is_active() ) {
			Email_Watcher::g()->schedule();
		}
	}

	/**
	 * Meta box of the order page: emails sent to the customer, send one by hand.
	 *
	 * @since 2.7.0
	 *
	 * @param Doli_Order $order Order.
	 */
	public function order_metabox( $order ) {
		$doli_id = ! empty( $order->data['external_id'] ) ? (int) $order->data['external_id'] : 0;

		if ( ! $doli_id ) {
			return;
		}

		// The admin looks at a watched order: send what is due now rather than at the next task.
		$entry = Email_Watcher::g()->get_entry( $doli_id );

		if ( ! empty( $entry['watch'] ) ) {
			$doli_order = Request_Util::get( 'orders/' . $doli_id );

			if ( is_object( $doli_order ) && ! empty( $doli_order->id ) ) {
				Email_Watcher::g()->process( $doli_order );
				$entry = Email_Watcher::g()->get_entry( $doli_id );
			}
		}

		$emails = array();

		foreach ( Emails::g()->get_definitions() as $key => $definition ) {
			if ( 'order' === $definition['context'] ) {
				$emails[ $key ] = $definition;
			}
		}

		View_Util::exec( 'wpshop', 'emails', 'admin/metabox-order-emails', array(
			'doli_id' => $doli_id,
			'emails'  => $emails,
			'sent'    => $entry['sent'],
			'notice'  => $this->take_notice(),
		) );
	}

	/**
	 * Sends an order email by hand, from the order page.
	 *
	 * @since 2.7.0
	 */
	public function send_order_email() {
		check_admin_referer( 'wps_send_order_email' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'wpshop' ), 403 );
		}

		$doli_id    = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;
		$key        = isset( $_POST['email'] ) ? sanitize_key( wp_unslash( $_POST['email'] ) ) : '';
		$definition = Emails::g()->get_definition( $key );
		$redirect   = admin_url( 'admin.php?page=wps-order&id=' . $doli_id );
		$doli_order = $doli_id ? Request_Util::get( 'orders/' . $doli_id ) : null;

		if ( ! $definition || 'order' !== $definition['context'] || ! is_object( $doli_order ) || empty( $doli_order->id ) ) {
			$this->set_notice( __( 'The e-mail could not be sent: order or e-mail not found.', 'wpshop' ), 'error' );
			wp_safe_redirect( $redirect );
			exit;
		}

		$data = array();

		if ( 'customer_delivered_order' === $key ) {
			$data = Email_Order::g()->get_tracking( $doli_order );
		}

		// Sent by hand: also when the email is disabled for the automatic sending.
		add_filter( 'option_' . Emails::OPTION, $enable = function ( $settings ) use ( $key ) {
			$settings['emails'][ $key ]['enabled'] = true;
			return $settings;
		} );

		$sent = Email_Watcher::g()->send( $key, $doli_order, $data );

		remove_filter( 'option_' . Emails::OPTION, $enable );

		if ( $sent ) {
			/* translators: 1: email name, 2: order number. */
			$this->set_notice( sprintf( __( 'E-mail "%1$s" sent for the order %2$s.', 'wpshop' ), $definition['label'], $doli_order->ref ) );
		} else {
			/* translators: %s: error message. */
			$this->set_notice( sprintf( __( 'The e-mail could not be sent: %s', 'wpshop' ), Emails::g()->get_last_error() ? Emails::g()->get_last_error() : __( 'unknown error, check the e-mail sending of the site.', 'wpshop' ) ), 'error' );
		}

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Forgotten password: WPshop email for the customers (users who cannot edit posts).
	 *
	 * @since 2.7.0
	 *
	 * @param array    $defaults   to, subject, message, headers.
	 * @param string   $key        Reset key.
	 * @param string   $user_login Username.
	 * @param \WP_User $user_data  User.
	 *
	 * @return array
	 */
	public function reset_password_email( $defaults, $key, $user_login, $user_data ) {
		$settings = Emails::g()->get_settings();

		if ( empty( $settings['emails']['customer_reset_password']['enabled'] ) || user_can( $user_data, 'edit_posts' ) ) {
			return $defaults;
		}

		$context  = Email_Context::g()->build( array(
			'user'               => $user_data,
			'reset_password_url' => network_site_url( 'wp-login.php?action=rp&key=' . $key . '&login=' . rawurlencode( $user_login ), 'login' ),
		) );
		$template = Emails::g()->get_template( 'customer_reset_password' );
		$sender   = Emails::g()->get_sender();

		$defaults['subject'] = wp_specialchars_decode( wp_strip_all_tags( Emails::g()->replace_variables( $template['subject'], $context, false ) ), ENT_QUOTES );
		$defaults['message'] = Emails::g()->render( 'customer_reset_password', $context, $template['content'], $defaults['subject'] );
		$defaults['headers'] = array(
			'From: ' . $sender['name'] . ' <' . $sender['email'] . '>',
			'Content-Type: text/html; charset=UTF-8',
		);

		return $defaults;
	}

	/**
	 * Notice for the next admin page of the current user.
	 *
	 * @param string $message Message.
	 * @param string $type    success or error.
	 */
	private function set_notice( $message, $type = 'success' ) {
		set_transient( 'wps_email_notice_' . get_current_user_id(), array(
			'message' => $message,
			'type'    => $type,
		), 60 );
	}

	/**
	 * Notice set by set_notice(), removed once read.
	 *
	 * @return array|null message, type.
	 */
	private function take_notice() {
		$notice = get_transient( 'wps_email_notice_' . get_current_user_id() );

		if ( $notice ) {
			delete_transient( 'wps_email_notice_' . get_current_user_id() );
		}

		return is_array( $notice ) ? $notice : null;
	}

	/**
	 * Notices of the email actions (test, manual sending) on the settings and email screens.
	 */
	public function display_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || ( ! $this->is_email_screen() && false === strpos( $screen->id, 'wps-settings' ) ) ) {
			return;
		}

		$notice = $this->take_notice();

		if ( $notice ) {
			printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( 'error' === $notice['type'] ? 'error' : 'success' ), esc_html( $notice['message'] ) );
		}
	}
}

new Emails_Action();
