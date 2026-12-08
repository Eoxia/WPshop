<?php
/**
 * La classe gérant les actions des réglages.
 *
 * @package   WPshop
 * @author    Eoxia <technique@eoxia.com>
 * @copyright (c) 2011-2022 Eoxia <technique@eoxia.com>.
 * @since     2.0.0
 * @version   2.4.0
 */

namespace wpshop;

use eoxia\View_Util;
use \eoxia\Custom_Menu_Handler as CMH;

defined( 'ABSPATH' ) || exit;

/**
 * Settings Action Class.
 */
class Settings_Action {

	/**
	 * Le constructeur.
	 *
	 * @since   2.0.0
	 * @version 2.0.0
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'callback_admin_menu' ), 70 );
		add_action( 'admin_notices', array( $this, 'notice_activate_erp' ) );

		add_action( 'admin_post_wps_load_settings_tab', array( $this, 'callback_load_tab' ) );

		add_action( 'admin_post_wps_update_general_settings', array( $this, 'callback_update_general_settings' ) );
		add_action( 'admin_post_wps_update_pages_settings', array( $this, 'callback_update_pages_settings' ) );
		add_action( 'admin_post_wps_update_erp_settings', array( $this, 'callback_update_erp_settings' ) );
		add_action( 'admin_post_wps_update_categories_settings', array( $this, 'callback_update_categories_settings' ) );
		add_action( 'admin_post_wps_update_sync_settings', array( $this, 'callback_update_sync_settings' ) );

		add_action( 'wp_ajax_wps_hide_notice_erp', array( $this, 'dismiss_notice_erp' ) );

		add_action( 'init', array( $this, 'callback_add_product_thumbnail_size' ) );

	}

	/**
	 * Initialise la page "Réglages".
	 *
	 * @since   2.0.0
	 * @version 2.4.0
	 */
	public function callback_admin_menu() {
		if ( user_can( get_current_user_id(), 'manage_options' ) ) {
			add_submenu_page( 'wpshop', __( 'Settings', 'wpshop' ), __( 'Settings', 'wpshop' ), 'manage_options', 'wps-settings', array( $this, 'callback_add_menu_page' ), 7 );
		}
	}

	/**
	 * Sauvegarde les réglages de personnalisation des couleurs de synchronisation.
	 *
	 * @since   2.4.0
	 */
	public function callback_update_sync_settings() {
		check_admin_referer( 'callback_update_sync_settings' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die();
		}

		$tab = ! empty( $_POST['tab'] ) ? sanitize_text_field( $_POST['tab'] ) : 'sync';

		$sync_settings = get_option( 'wps_sync_settings', array() );

		if ( isset( $_POST['wps_sync_color_error'] ) ) {
			$sync_settings['color_error'] = sanitize_hex_color( $_POST['wps_sync_color_error'] );
		}
		if ( isset( $_POST['wps_sync_color_orange'] ) ) {
			$sync_settings['color_orange'] = sanitize_hex_color( $_POST['wps_sync_color_orange'] );
		}
		if ( isset( $_POST['wps_sync_color_ok'] ) ) {
			$sync_settings['color_ok'] = sanitize_hex_color( $_POST['wps_sync_color_ok'] );
		}

		// Nouveaux réglages de déclenchement automatique
		$sync_settings['auto_sync_list'] = isset( $_POST['wps_auto_sync_list'] ) ? 1 : 0;
		$sync_settings['auto_sync_edit'] = isset( $_POST['wps_auto_sync_edit'] ) ? 1 : 0;
		$sync_settings['auto_sync_shop'] = isset( $_POST['wps_auto_sync_shop'] ) ? 1 : 0;
		$sync_settings['auto_sync_ttl']  = isset( $_POST['wps_auto_sync_ttl'] ) ? (int) $_POST['wps_auto_sync_ttl'] : 4;

		update_option( 'wps_sync_settings', $sync_settings );

		set_transient( 'updated_wpshop_option_' . get_current_user_id(), __( 'Your options has been successfully saved', 'wpshop' ), 30 );

		wp_safe_redirect( admin_url( 'admin.php?page=wps-settings&tab=' . $tab ) );
		exit;
	}

	/**
	 * Call notice activate erp view if dolibarr url and secret is empty.
	 *
	 * @since   2.0.0
	 * @version 2.0.0
	 */
	public function notice_activate_erp() {
		$user = wp_get_current_user();

		if ( in_array( 'administrator', (array) $user->roles ) ) {
			$dolibarr_option = get_option('wps_dolibarr', Settings::g()->default_settings);

			if ( ! empty( $dolibarr_option['error'] ) && $dolibarr_option['notice'] && $dolibarr_option['notice']['error_erp'] ) {
				View_Util::exec( 'wpshop', 'settings', 'notice-error-erp', array('error' => $dolibarr_option['error']  ) );
			} elseif ( ( empty($dolibarr_option['dolibarr_url'] ) || empty( $dolibarr_option['dolibarr_secret'] ) ) && ( $dolibarr_option['notice'] && $dolibarr_option['notice']['activate_erp'] ) ) {
				View_Util::exec('wpshop', 'settings', 'notice-activate-erp' );
			}
		}
	}

	/**
	 * Appel la vue "main" du module "Réglages".
	 *
	 * @since   2.0.0
	 * @version 2.0.0
	 */
	public function callback_add_menu_page() {
		$tab     = ! empty( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'general';
		$section = ! empty( $_GET['section'] ) ? sanitize_text_field( $_GET['section'] ) : '';

		$transient = get_transient( 'updated_wpshop_option_' . get_current_user_id() );
		delete_transient( 'updated_wpshop_option_' . get_current_user_id() );

		View_Util::exec( 'wpshop', 'settings', 'main', array(
			'tab'       => $tab,
			'section'   => $section,
			'transient' => $transient,
		) );
	}

	/**
	 * Redirige vers le bon onglet dans la page réglages.
	 *
	 * @since   2.0.0
	 * @version 2.0.0
	 */
	public function callback_load_tab() {
		check_admin_referer( 'callback_load_tab' );

		$tab     = ! empty( $_GET['tab'] ) ? sanitize_text_field( $_GET['tab'] ) : 'general';
		$section = ! empty( $_GET['section'] ) ? sanitize_text_field( $_GET['section'] ) : '';

		$url = 'admin.php?page=wps-settings&tab= ' . $tab;

		if ( ! empty( $section ) ) {
			$url .= '&section=' . $section;
		}

		wp_redirect( admin_url( $url ) );
	}

	/**
	 * Met à jour les options général.
	 *
	 * @since   2.0.0
	 * @version 2.1.0
	 */
	public function callback_update_general_settings() {
		check_admin_referer( 'callback_update_general_settings' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die();
		}

		$tab                      = ! empty( $_POST['tab'] ) ? sanitize_text_field( $_POST['tab'] ) : 'general';
		$shop_email               = ! empty( $_POST['shop_email'] ) ? sanitize_text_field( $_POST['shop_email'] ) : '';
		$thumbnail_size           = ! empty( $_POST['thumbnail_size'] ) ? (array) $_POST['thumbnail_size'] : array();
		$thumbnail_size['width']  = ! empty( $thumbnail_size['width'] ) ? (int) $thumbnail_size['width'] : 0;
		$thumbnail_size['height'] = ! empty( $thumbnail_size['height'] ) ? (int) $thumbnail_size['height'] : 0;
		$split_product            = isset( $_POST['split_product'] ) && 'on' == $_POST['split_product'] ? true : false;
		$price_min                = ! empty( $_POST['price_min'] ) ? (int) $_POST['price_min'] : 0;

		$re_captcha = isset( $_POST['re_captcha'] ) && 'on' == $_POST['re_captcha'] ? true : false;
		$re_captcha_private_key = ! empty( $_POST['re_captcha_private_key'] ) ? sanitize_text_field( $_POST['re_captcha_private_key'] ) : '';
		$re_captcha_public_key = ! empty( $_POST['re_captcha_public_key'] ) ? sanitize_text_field( $_POST['re_captcha_public_key'] ) : '';

		$dolibarr_option = get_option( 'wps_dolibarr', Settings::g()->default_settings );

		$dolibarr_option['shop_email']               = $shop_email;
		$dolibarr_option['thumbnail_size']['width']  = $thumbnail_size['width'];
		$dolibarr_option['thumbnail_size']['height'] = $thumbnail_size['height'];
		$dolibarr_option['split_product']            = $split_product;
		$dolibarr_option['price_min']                = $price_min;

		$dolibarr_option['re_captcha']               = $re_captcha;
		$dolibarr_option['re_captcha_private_key']   = $re_captcha_private_key;
		$dolibarr_option['re_captcha_public_key']    = $re_captcha_public_key;


		update_option( 'wps_dolibarr', $dolibarr_option );

		$response = Request_Util::get( 'doliwpshop/checkPermissions' );
		if ( false === $response ) {
			$base_error = Error_Util::get( 'WPS-ERP-001' );
			$errorMessage = get_transient( 'wps_request_error' );
			delete_transient( 'wps_request_error' );
			
			if ( ! empty( $errorMessage ) ) {
				$error = __('Error') . ' : ' . $errorMessage;
				$dolibarr_option['error'] = $base_error . '<br><strong>' . __( 'Details:', 'wpshop' ) . '</strong><br>' . nl2br( esc_html( $errorMessage ) );
			} else {
				$dolibarr_option['error'] = $base_error;
			}

		} else {
			$dolibarr_option['error'] = '';
		}

		update_option( 'wps_dolibarr', $dolibarr_option );

		set_transient( 'updated_wpshop_option_' . get_current_user_id(), __( 'Your settings have been saved.', 'wpshop' ), 30 );

		wp_redirect( admin_url( 'admin.php?page=wps-settings&tab= ' . $tab ) );
	}

	/**
	 * Met à jour les options "pages".
	 *
	 * @since   2.0.0
	 * @version 2.0.0
	 */
	public function callback_update_pages_settings() {
		check_admin_referer( 'callback_update_pages_settings' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die();
		}

		$tab = ! empty( $_POST['tab'] ) ? sanitize_text_field( $_POST['tab'] ) : 'general';
		
		$page_ids_options = get_option( 'wps_page_ids', Pages::g()->default_options );
		if ( ! is_array( $page_ids_options ) ) {
			$page_ids_options = Pages::g()->default_options;
		}

		foreach ( Pages::g()->page_state_titles as $key => $title ) {
			$post_key = 'wps_page_' . $key;
			if ( isset( $_POST[ $post_key ] ) ) {
				$page_ids_options[ $key ] = (int) $_POST[ $post_key ];
			}
		}

		update_option( 'wps_page_ids', $page_ids_options );

		// Mode "Nouveaux modèles": the newly selected pages get their WPshop template.
		if ( Display_Mode::g()->is_templates_mode() ) {
			Display_Mode::g()->apply_page_templates();
		}

		set_transient( 'updated_wpshop_option_' . get_current_user_id(), __( 'Your settings have been saved.', 'wpshop' ), 30 );

		wp_redirect( admin_url( 'admin.php?page=wps-settings&tab=' . $tab ) );
		exit;
	}

	/**
	 * Met à jour les options erp.
	 *
	 * @since   2.0.0
	 * @version 2.0.0
	 */
	public function callback_update_erp_settings() {
		check_admin_referer( 'callback_update_erp_settings' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die();
		}

		$tab                 = ! empty( $_POST['tab'] ) ? sanitize_text_field( $_POST['tab'] ) : 'general';
		$dolibarr_url        = ! empty( $_POST['dolibarr_url'] ) ? sanitize_text_field( $_POST['dolibarr_url'] ) : '';
		$dolibarr_secret_raw = ! empty( $_POST['dolibarr_secret'] ) ? sanitize_text_field( $_POST['dolibarr_secret'] ) : '';
		$error               = '';

		$dolibarr_option = get_option( 'wps_dolibarr', Settings::g()->default_settings );

		$dolibarr_option['dolibarr_url']        = $dolibarr_url;
		
		$actual_secret = Settings::g()->decrypt_key( $dolibarr_option['dolibarr_secret'] );
		
		if ( ! empty( $dolibarr_secret_raw ) && $dolibarr_secret_raw !== '••••••••••••••••••••' ) {
			$actual_secret = $dolibarr_secret_raw;
			$dolibarr_option['dolibarr_secret'] = Settings::g()->encrypt_key( $actual_secret );
		} elseif ( empty( $dolibarr_secret_raw ) ) {
			$actual_secret = '';
			$dolibarr_option['dolibarr_secret'] = '';
		}

		update_option( 'wps_dolibarr', $dolibarr_option );
		delete_transient( 'wps_payment_page_status' );

		$test_result = Request_Util::test_erp_connection( $dolibarr_url, $actual_secret );
		
		if ( false === $test_result['statut'] ) {
			$base_error = Error_Util::get( 'WPS-ERP-001' );
			$errorMessage = $test_result['detailed_error'];
			
			if ( ! empty( $errorMessage ) ) {
				$error = __('Error') . ' : ' . $errorMessage;
				$dolibarr_option['error'] = $base_error . '<br><br><strong>' . __( 'Details:', 'wpshop' ) . '</strong><br>' . nl2br( esc_html( $errorMessage ) );
			} else {
				$dolibarr_option['error'] = $base_error;
			}
		} else {
			$dolibarr_option['error'] = '';
		}

		update_option( 'wps_dolibarr', $dolibarr_option );

		if ( empty( $error ) ) {
			set_transient( 'updated_wpshop_option_' . get_current_user_id(), __( 'Your settings have been saved.', 'wpshop' ), 30 );
		} else {
			set_transient( 'updated_wpshop_option_' . get_current_user_id(), $error, 30 );
		}

		wp_redirect( admin_url( 'admin.php?page=wps-settings&tab= ' . $tab ) );
	}

	/**
	 * Met à jour les options catégories.
	 *
	 * @since   2.4.0
	 */
	public function callback_update_categories_settings() {
		check_admin_referer( 'callback_update_categories_settings' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die();
		}

		$tab = ! empty( $_POST['tab'] ) ? sanitize_text_field( $_POST['tab'] ) : 'general';
		
		if ( isset( $_POST['wps_sync_categories'] ) && is_array( $_POST['wps_sync_categories'] ) ) {
			$sync_categories = array();
			foreach ( $_POST['wps_sync_categories'] as $term_id => $data ) {
				$sync_categories[ intval( $term_id ) ] = array(
					'sync'   => isset( $data['sync'] ) ? intval( $data['sync'] ) : 0,
					'parent' => isset( $data['parent'] ) ? intval( $data['parent'] ) : 0,
				);
			}
			update_option( 'wps_sync_categories', $sync_categories );
		} else {
			update_option( 'wps_sync_categories', array() );
		}

		set_transient( 'updated_wpshop_option_' . get_current_user_id(), __( 'Your settings have been saved.', 'wpshop' ), 30 );

		wp_redirect( admin_url( 'admin.php?page=wps-settings&tab=' . $tab ) );
	}

	/**
	 * Ajoute la taille des images des produits.
	 *
	 * @since   2.0.0
	 * @version 2.0.0
	 */
	public function callback_add_product_thumbnail_size() {
		$dolibarr_option = get_option( 'wps_dolibarr', Settings::g()->default_settings );

		if ( ! empty( $dolibarr_option['thumbnail_size']['width'] ) && ! empty( $dolibarr_option['thumbnail_size']['height'] ) ) {
			add_image_size( 'wps-product-thumbnail', $dolibarr_option['thumbnail_size']['width'], $dolibarr_option['thumbnail_size']['height'], true );
		}
	}

	/**
	 * Chache la notice concernant l'ERP.
	 *
	 * @since   2.0.0
	 * @version 2.0.0
	 */
	public function dismiss_notice_erp() {
		check_ajax_referer( 'wps_hide_notice_erp' );

		$type = ! empty( $_POST['type'] ) ? sanitize_text_field( $_POST['type'] ) : '';

		if ( empty( $type ) ) {
			wp_send_json_error();
		}

		$dolibarr_option = get_option( 'wps_dolibarr', Settings::g()->default_settings );

		$dolibarr_option['notice'][ $type ] = false;

		update_option( 'wps_dolibarr', $dolibarr_option );

		wp_send_json_success( array(
			'namespace'        => 'wpshop',
			'module'           => 'settings',
			'callback_success' => 'dismiss',
		) );
	}
}

new Settings_Action();
