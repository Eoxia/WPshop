<?php
/**
 * Block "Payment page" of the Payments settings tab: state of the Dolibarr payment page of the
 * shop (doliwpshop) and links to change it in Dolibarr.
 *
 * @package   WPshop
 * @author    Eoxia <technique@eoxia.com>
 * @copyright (c) 2011-2026 Eoxia <technique@eoxia.com>.
 * @since     2.7.0
 */

namespace wpshop;

defined( 'ABSPATH' ) || exit;

/**
 * Documentation des variables utilisées dans la vue.
 *
 * @var bool  $dolibarr_active Whether Dolibarr is connected (ERP tab).
 * @var array $status          State from Payment_Style::get_payment_page_status().
 */

$badge = 'display:inline-block;padding:2px 10px;border-radius:999px;font-weight:600;font-size:12px;';
?>

<div class="wps-payment-page-settings" style="max-width:760px;">
	<h2 style="margin-bottom:4px;"><?php esc_html_e( 'Payment page', 'wpshop' ); ?></h2>
	<p class="description" style="margin-top:0;">
		<?php esc_html_e( 'Customers pay their orders on the Dolibarr payment page. Its look is set in Dolibarr, in the DoliWPshop module, and only applies to the payments of this shop.', 'wpshop' ); ?>
	</p>

	<?php if ( empty( $dolibarr_active ) ) : ?>
		<div class="notice notice-warning inline">
			<p>
				<?php esc_html_e( 'Connect Dolibarr in the ERP tab to see the state of the payment page.', 'wpshop' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wps-settings&tab=erp' ) ); ?>"><?php esc_html_e( 'Configure', 'wpshop' ); ?></a>
			</p>
		</div>
	<?php elseif ( empty( $status['available'] ) ) : ?>
		<div class="notice notice-warning inline">
			<p><?php esc_html_e( 'The state of the payment page could not be read. Update the DoliWPshop module in Dolibarr to give the payment page the look of the shop.', 'wpshop' ); ?></p>
		</div>
	<?php else : ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Shop style', 'wpshop' ); ?></th>
				<td>
					<?php if ( $status['active'] ) : ?>
						<span style="<?php echo esc_attr( $badge ); ?>background:#e7f6ec;color:#15803d;"><?php esc_html_e( 'Active', 'wpshop' ); ?></span>
					<?php elseif ( $status['enabled'] ) : ?>
						<span style="<?php echo esc_attr( $badge ); ?>background:#fff4e5;color:#b45309;"><?php esc_html_e( 'Not applied yet', 'wpshop' ); ?></span>
						<p class="description"><?php esc_html_e( 'Disable then enable the DoliWPshop module in Dolibarr so that the shop style applies.', 'wpshop' ); ?></p>
					<?php else : ?>
						<span style="<?php echo esc_attr( $badge ); ?>background:#f0f0f1;color:#50575e;"><?php esc_html_e( 'Disabled', 'wpshop' ); ?></span>
						<p class="description"><?php esc_html_e( 'Customers see the standard Dolibarr payment page.', 'wpshop' ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
			<?php if ( $status['enabled'] ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Displayed name', 'wpshop' ); ?></th>
					<td><?php echo '' !== $status['creditor'] ? esc_html( $status['creditor'] ) : '—'; ?></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Logo', 'wpshop' ); ?></th>
					<td><?php $status['logo'] ? esc_html_e( 'Yes', 'wpshop' ) : esc_html_e( 'No', 'wpshop' ); ?></td>
				</tr>
				<?php if ( '' !== $status['primary'] ) : ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Main color', 'wpshop' ); ?></th>
						<td>
							<span style="display:inline-block;width:18px;height:18px;border-radius:4px;vertical-align:middle;border:1px solid rgba(0,0,0,.15);background:<?php echo esc_attr( $status['primary'] ); ?>;"></span>
							<code style="margin-left:6px;"><?php echo esc_html( $status['primary'] ); ?></code>
						</td>
					</tr>
				<?php endif; ?>
			<?php endif; ?>
		</table>

		<?php if ( ! $status['security_ok'] ) : ?>
			<div class="notice notice-error inline">
				<p>
					<?php
					if ( $status['accept_any_token'] ) {
						esc_html_e( 'The payment links are not protected: the Dolibarr option PAYMENT_SECURITY_ACCEPT_ANY_TOKEN accepts any key. Remove this constant in Dolibarr.', 'wpshop' );
					} else {
						esc_html_e( 'The payment links are not protected: no security key is set in Dolibarr (PAYMENT_SECURITY_TOKEN). Anyone can open the payment page of an order by guessing its reference. Set the key in the settings of the Stripe or PayPal module of Dolibarr.', 'wpshop' );
					}
					?>
				</p>
			</div>
		<?php endif; ?>

		<?php if ( '' !== $status['settings_url'] || ( $status['enabled'] && '' !== $status['preview_url'] ) ) : ?>
			<p style="display:flex;gap:12px;flex-wrap:wrap;margin-top:16px;">
				<?php if ( '' !== $status['settings_url'] ) : ?>
					<a class="wpeo-button button-main" href="<?php echo esc_url( $status['settings_url'] ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Customize in Dolibarr', 'wpshop' ); ?>
					</a>
				<?php endif; ?>
				<?php if ( $status['enabled'] && '' !== $status['preview_url'] ) : ?>
					<a class="wpeo-button button-bordered button-main" style="background:transparent;" href="<?php echo esc_url( $status['preview_url'] ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Preview the payment page', 'wpshop' ); ?>
					</a>
				<?php endif; ?>
			</p>
			<p class="description"><?php esc_html_e( 'Opens Dolibarr in a new tab: you need to be logged in there as an administrator.', 'wpshop' ); ?></p>
		<?php endif; ?>
	<?php endif; ?>
</div>
