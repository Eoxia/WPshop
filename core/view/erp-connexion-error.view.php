<?php
/**
 * La notice pour informer l'utilisateur d'une erreur de connexion avec son ERP.
 *
 * @package   WPshop
 * @author    Eoxia <technique@eoxia.com>
 * @copyright (c) 2011-2022 Eoxia <technique@eoxia.com>.
 * @since     2.0.0
 * @version   2.0.0
 */

namespace wpshop;

defined( 'ABSPATH' ) || exit; ?>

<div class="notice notice-error is-dismissible wps-erp-notice" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;padding:8px 38px 8px 12px;position:relative;">
	<div style="display:flex;align-items:center;flex-wrap:wrap;gap:6px;">
		<strong>WPshop — <?php esc_html_e( 'Connection failed with your ERP', 'wpshop' ); ?></strong>
		<span style="color:#50575e;">(WPS-ERP-002)</span>
		<?php
		$detailed_error = get_transient( 'wps_request_error' );
		if ( ! empty( $detailed_error ) ) :
			?>
			<details style="display:inline-block;">
				<summary style="cursor:pointer;color:#2271b1;"><?php esc_html_e( 'Details:', 'wpshop' ); ?></summary>
				<div style="margin-top:6px;font-size:12px;line-height:1.4;">
					<?php echo nl2br( esc_html( $detailed_error ) ); ?>
				</div>
			</details>
		<?php endif; ?>
	</div>
	<div style="display:flex;align-items:center;flex-wrap:wrap;gap:10px;">
		<label style="display:inline-flex;align-items:center;gap:4px;font-size:12px;color:#50575e;cursor:pointer;">
			<input type="checkbox" class="wps-erp-never-remind" data-nonce="<?php echo esc_attr( wp_create_nonce( 'wps_dismiss_erp_notice' ) ); ?>" />
			<?php esc_html_e( 'Ne plus rappeler', 'wpshop' ); ?>
		</label>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=wps-settings&tab=erp' ) ); ?>" class="button button-small button-primary">
			<?php esc_html_e( 'Configure ERP', 'wpshop' ); ?>
		</a>
		<a href="https://wpshop.fr/documentation/" target="_blank" rel="noopener noreferrer">
			<?php esc_html_e( 'Need help ? Follow this guide', 'wpshop' ); ?>
		</a>
	</div>
	<button type="button" class="notice-dismiss" onclick="var n=this.closest('.notice');if(n){n.remove();}try{sessionStorage.setItem('wps_erp_notice_dismissed','1');}catch(e){}">
		<span class="screen-reader-text"><?php esc_html_e( 'Dismiss this notice.' ); ?></span>
	</button>
</div>
