<?php
/**
 * Meta box of the order page: emails sent, send one by hand.
 *
 * @package   WPshop
 * @author    Eoxia <technique@eoxia.com>
 * @copyright (c) 2026 Eoxia <technique@eoxia.com>.
 * @since     2.7.0
 */

namespace wpshop;

defined( 'ABSPATH' ) || exit;

/**
 * Variables of the view.
 *
 * @var int        $doli_id Dolibarr order ID.
 * @var array      $emails  Order emails (definitions).
 * @var array      $sent    Email key => timestamp of the last sending.
 * @var array|null $notice  Result of the last sending (message, type).
 */
?>
<div class="wps-metabox gridw-2 wps-order-emails">
	<h3 class="metabox-title"><?php esc_html_e( 'E-mails', 'wpshop' ); ?></h3>

	<?php if ( $notice ) : ?>
		<div class="notice notice-<?php echo esc_attr( 'error' === $notice['type'] ? 'error' : 'success' ); ?> inline" style="margin:0 0 12px;"><p><?php echo esc_html( $notice['message'] ); ?></p></div>
	<?php endif; ?>

	<?php if ( $sent ) : ?>
		<ul style="margin:0 0 12px;">
			<?php foreach ( $sent as $wps_key => $wps_time ) : ?>
				<?php if ( isset( $emails[ $wps_key ] ) ) : ?>
					<li>
						<span class="dashicons dashicons-email-alt" style="color:#787c82;" aria-hidden="true"></span>
						<?php
						/* translators: 1: email name, 2: date and time. */
						echo esc_html( sprintf( __( '%1$s, sent on %2$s', 'wpshop' ), $emails[ $wps_key ]['label'], wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $wps_time ) ) );
						?>
					</li>
				<?php endif; ?>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<p class="description" style="margin:0 0 12px;"><?php esc_html_e( 'No e-mail sent for this order from this site yet.', 'wpshop' ); ?></p>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
		<input type="hidden" name="action" value="wps_send_order_email">
		<input type="hidden" name="order_id" value="<?php echo esc_attr( $doli_id ); ?>">
		<?php wp_nonce_field( 'wps_send_order_email' ); ?>
		<label class="screen-reader-text" for="wps-order-email"><?php esc_html_e( 'E-mail to send', 'wpshop' ); ?></label>
		<select name="email" id="wps-order-email">
			<?php foreach ( $emails as $wps_key => $wps_email ) : ?>
				<option value="<?php echo esc_attr( $wps_key ); ?>" <?php selected( 'customer_invoice', $wps_key ); ?>><?php echo esc_html( $wps_email['label'] ); ?></option>
			<?php endforeach; ?>
		</select>
		<button type="submit" class="button button-primary"><?php esc_html_e( 'Send', 'wpshop' ); ?></button>
	</form>
</div>
