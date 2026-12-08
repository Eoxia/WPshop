<?php
/**
 * La vue principale de la page des réglages.
 *
 * @package   WPshop
 * @author    Eoxia <technique@eoxia.com>
 * @copyright (c) 2011-2022 Eoxia <technique@eoxia.com>.
 * @since     2.0.0
 * @version   2.4.0
 */

namespace wpshop;

defined( 'ABSPATH' ) || exit;

/**
 * Documentation des variables utilisées dans la vue.
 *
 * @var string $transient Un message.
 * @var string $tab       L'onglet de navigation.
 * @var string $section   Les informations.
 */
?>

<div class="wrap wpeo-wrap">
	<?php
	if ( ! empty( $transient ) ) :
		?>
		<div class="notice <?php echo (stripos($transient, __( 'Error' )) !== false) ? 'notice-error' : 'notice-success'; ?> is-dismissible">
			<p><?php echo $transient; ?></p>
		</div>
		<?php
	endif;
	?>

	<div class="wpeo-tab">
		<ul class="tab-list">
			<a href="<?php echo esc_url( admin_url( 'admin-post.php?action=wps_load_settings_tab&_wpnonce=' . wp_create_nonce( 'callback_load_tab' ) . '&tab=general' ) ); ?>" class="tab-element <?php echo ( 'general' === $tab ) ? 'tab-active' : ''; ?>"><?php esc_html_e( 'General', 'wpshop' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin-post.php?action=wps_load_settings_tab&_wpnonce=' . wp_create_nonce( 'callback_load_tab' ) . '&tab=pages' ) ); ?>" class="tab-element <?php echo ( 'pages' === $tab ) ? 'tab-active' : ''; ?>"><?php esc_html_e( 'Pages', 'wpshop' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin-post.php?action=wps_load_settings_tab&_wpnonce=' . wp_create_nonce( 'callback_load_tab' ) . '&tab=emails' ) ); ?>" class="tab-element <?php echo ( 'emails' === $tab ) ? 'tab-active' : ''; ?>"><?php esc_html_e( 'Emails', 'wpshop' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin-post.php?action=wps_load_settings_tab&_wpnonce=' . wp_create_nonce( 'callback_load_tab' ) . '&tab=erp' ) ); ?>" class="tab-element <?php echo ( 'erp' === $tab ) ? 'tab-active' : ''; ?>"><?php esc_html_e( 'ERP', 'wpshop' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin-post.php?action=wps_load_settings_tab&_wpnonce=' . wp_create_nonce( 'callback_load_tab' ) . '&tab=payments' ) ); ?>" class="tab-element <?php echo ( 'payments' === $tab ) ? 'tab-active' : ''; ?>"><?php esc_html_e( 'Payments', 'wpshop' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin-post.php?action=wps_load_settings_tab&_wpnonce=' . wp_create_nonce( 'callback_load_tab' ) . '&tab=categories' ) ); ?>" class="tab-element <?php echo ( 'categories' === $tab ) ? 'tab-active' : ''; ?>"><?php esc_html_e( 'Catégories', 'wpshop' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin-post.php?action=wps_load_settings_tab&_wpnonce=' . wp_create_nonce( 'callback_load_tab' ) . '&tab=sync' ) ); ?>" class="tab-element <?php echo ( 'sync' === $tab ) ? 'tab-active' : ''; ?>"><?php esc_html_e( 'Synchronisation', 'wpshop' ); ?></a>
		</ul>

		<div class="tab-container">
			<div class="tab-content tab-active">
				<?php call_user_func( array( Settings::g(), 'display_' . $tab ), $section ); ?>
			</div>
		</div>
	</div>
</div>
