<?php
/**
 * La classe gérant les fonctions principales des réglages.
 *
 * @package   WPshop
 * @author    Eoxia <technique@eoxia.com>
 * @copyright (c) 2011-2025 Eoxia <technique@eoxia.com>.
 * @since     2.0.0
 * @version   2.3.1
 */

namespace wpshop;

use eoxia\Singleton_Util;
use eoxia\View_Util;

defined( 'ABSPATH' ) || exit;

/**
 * Settings Class.
 */
class Settings extends Singleton_Util {

	/**
	 * Les options par défauts.
	 *
	 * @since   2.0.0
	 * @version 2.0.0
	 *
	 * @var array
	 */
	public $default_settings;

	/**
	 * Le constructeur.
	 *
	 * @since   2.0.0
	 * @version 2.3.1
	 */
	protected function construct() {

		$this->default_settings = array(
			'dolibarr_url'        => 'http://www.votredolibarr.ext',
			'dolibarr_secret'     => '',
			'shop_email'          => '',
			'error'               => '',
			'thumbnail_size'      => array(
				'width'  => 360,
				'height' => 460,
			),
			'split_product' => true,
			'price_min' => 0,
			'notice' => array(
				'error_erp'    => true,
				'activate_erp' => true,
			),


			'dolibarr_tiers_lists'     => '/societe/list.php',
			'dolibarr_products_lists'  => '/product/list.php',
			'dolibarr_proposals_lists' => '/comm/propal/list.php',
			'dolibarr_orders_lists'    => '/commande/list.php',
			'dolibarr_invoices_lists'  => '/compta/facture/list.php',
			'dolibarr_payments_lists'  => '/compta/bank/various_payment/list.php',
		
			'dolibarr_create_tier'     => '/societe/card.php?action=create',
			'dolibarr_create_product'  => '/product/card.php?action=create',
			'dolibarr_create_proposal' => '/comm/propal/card.php?action=create',
			'dolibarr_create_order'    => '/commande/card.php?action=create',
		);
	}

	/**
	 * Affiche l'onglet "Général" de la page réglages.
	 *
	 * @since   2.0.0
	 * @version 2.0.0
	 *
	 * @param string $section La section.
	 */
	public function display_general( $section = '' ) {
		$dolibarr_option = get_option( 'wps_dolibarr', $this->default_settings );

		View_Util::exec( 'wpshop', 'settings', 'general', array(
			'dolibarr_option' => $dolibarr_option,
		) );
	}

	/**
	 * Affiche l'onglet "Pages" de la page réglages.
	 *
	 * @since   2.0.0
	 * @version 2.0.0
	 *
	 * @param string $section La section.
	 */
	public function display_pages( $section = '' ) {
		$pages = get_pages();

		array_unshift( $pages, (object) array(
			'ID'         => 0,
			'post_title' => __( 'No page', 'wpshop' ),
		) );

		$page_ids_options = get_option( 'wps_page_ids', Pages::g()->default_options );
		$page_ids_options = get_option( 'wps_page_ids', Pages::g()->default_options );
		View_Util::exec( 'wpshop', 'settings', 'pages', array(
			'pages'            => $pages,
			'page_ids_options' => $page_ids_options,
		) );
	}

	/**
	 * Affiche l'onglet "Emails" de la page réglages.
	 *
	 * @since   2.0.0
	 * @version 2.0.0
	 *
	 * @param string $section La section.
	 */
	public function display_emails( $section = '' ) {
		// Template posts of the emails added since the install.
		Emails::g()->create_email_posts();

		View_Util::exec( 'wpshop', 'settings', 'emails', array(
			'definitions' => Emails::g()->get_definitions(),
			'settings'    => Emails::g()->get_settings(),
			'post_ids'    => Emails::g()->get_email_post_ids(),
			'sender'      => Emails::g()->get_sender(),
			'shop_email'  => Emails::g()->get_shop_email(),
			'color'       => Emails::g()->get_color(),
			'logo_url'    => Emails::g()->get_logo_url(),
			'test_to'     => Emails::g()->get_test_address(),
		) );
	}

	/**
	 * Affiche l'onglet "ERP" de la page options.
	 *
	 * @since   2.0.0
	 * @version 2.0.0
	 *
	 * @param string $section La section.
	 */
	public function display_erp( $section = '' ) {
		$dolibarr_option = get_option( 'wps_dolibarr', $this->default_settings );

		View_Util::exec( 'wpshop', 'settings', 'erp', array(
			'dolibarr_option' => $dolibarr_option,
		) );
	}

	/**
	 * Displays the "Payments" tab: the Dolibarr payment page of the shop (doliwpshop), its state
	 * and links to change it in Dolibarr. Payment methods can be added here later.
	 *
	 * @since 2.7.0
	 *
	 * @param string $section The section.
	 */
	public function display_payments( $section = '' ) {
		$active = $this->dolibarr_is_active();

		View_Util::exec( 'wpshop', 'settings', 'payment-page', array(
			'dolibarr_active' => $active,
			'status'          => $active ? Payment_Style::g()->get_payment_page_status() : array( 'available' => false ),
		) );
	}

	/**
	 * Affiche l'onglet "Catégories" de la page options.
	 *
	 * @since   2.0.0
	 * @version 2.0.0
	 *
	 * @param string $section La section.
	 */
	public function display_categories( $section = '' ) {
		$wp_categories = get_terms( array(
			'taxonomy'   => 'wps-product-cat',
			'hide_empty' => false,
		) );
		
		$doli_categories = Request_Util::get( 'categories?type=product' );
		
		$settings = get_option( 'wps_sync_categories', array() );

		View_Util::exec( 'wpshop', 'settings', 'categories', array(
			'wp_categories'   => $wp_categories,
			'doli_categories' => $doli_categories,
			'settings'        => $settings,
		) );
	}

	/**
	 * Affiche l'onglet "Synchronisation" de la page réglages.
	 *
	 * @since   2.4.0
	 * @version 2.4.0
	 *
	 * @param  string $section La section à afficher.
	 */
	public function display_sync( $section = '' ) {
		View_Util::exec( 'wpshop', 'settings', 'sync', array(
			'section' => $section,
		) );
	}

	/**
	 * Vérifie si dolibarr est actif.
	 *
	 * @since   2.0.0
	 * @version 2.0.0
	 *
	 * @return boolean true or false.
	 */
	public function dolibarr_is_active() {
		$dolibarr_option = get_option( 'wps_dolibarr', Settings::g()->default_settings );

		return ( ! empty( $dolibarr_option['dolibarr_url'] ) && ! empty( $dolibarr_option['dolibarr_secret'] ) && empty( $dolibarr_option['error'] ) );
	}

	/**
	 * Chiffre une chaîne de caractères en utilisant les clés de sécurité WordPress.
	 *
	 * @param string $string La chaîne à chiffrer.
	 * @return string La chaîne chiffrée.
	 */
	public function encrypt_key( $string ) {
		if ( empty( $string ) ) return $string;
		$key = defined( 'AUTH_KEY' ) ? AUTH_KEY : 'wpshop-default-encryption-key';
		$iv_length = openssl_cipher_iv_length( 'aes-256-cbc' );
		$iv = openssl_random_pseudo_bytes( $iv_length );
		$encrypted = openssl_encrypt( $string, 'aes-256-cbc', $key, 0, $iv );
		return base64_encode( $encrypted . '::' . $iv );
	}

	/**
	 * Déchiffre une chaîne de caractères chiffrée par encrypt_key().
	 *
	 * @param string $string La chaîne à déchiffrer.
	 * @return string La chaîne déchiffrée, ou la chaîne originale si non chiffrée.
	 */
	public function decrypt_key( $string ) {
		if ( empty( $string ) ) return $string;
		$data = base64_decode( $string, true );
		if ( false === $data || strpos( $data, '::' ) === false ) {
			return $string; // Not encrypted or old plain text key
		}
		$key = defined( 'AUTH_KEY' ) ? AUTH_KEY : 'wpshop-default-encryption-key';
		list( $encrypted_data, $iv ) = explode( '::', $data, 2 );
		$decrypted = openssl_decrypt( $encrypted_data, 'aes-256-cbc', $key, 0, $iv );
		return false !== $decrypted ? $decrypted : $string;
	}
}

Settings::g();
