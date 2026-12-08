<?php
/**
 * Order details of the emails: products, totals, customer address.
 *
 * Override it in the theme: wpshop/emails/order-details.php.
 *
 * @package   WPshop
 * @author    Eoxia <technique@eoxia.com>
 * @copyright (c) 2011-2026 Eoxia <technique@eoxia.com>.
 * @since     2.0.0
 * @version   2.7.0
 */

namespace wpshop;

defined( 'ABSPATH' ) || exit;

/**
 * Variables of the view.
 *
 * @var array  $order    Order (Email_Order::normalize()).
 * @var array  $customer Customer (name, email...).
 * @var string $color    Main color.
 * @var array  $context  Data of the email.
 */

$wps_cell    = 'padding:10px 0;border-bottom:1px solid #e6e6e6;vertical-align:middle;';
$wps_address = array_filter( array(
	! empty( $order['customer']['title'] ) ? $order['customer']['title'] : $customer['name'],
	isset( $order['customer']['address'] ) ? $order['customer']['address'] : '',
	trim( ( isset( $order['customer']['zip'] ) ? $order['customer']['zip'] : '' ) . ' ' . ( isset( $order['customer']['town'] ) ? $order['customer']['town'] : '' ) ),
	isset( $order['customer']['country'] ) ? $order['customer']['country'] : '',
	isset( $order['customer']['phone'] ) ? $order['customer']['phone'] : '',
	! empty( $order['customer']['email'] ) ? $order['customer']['email'] : $customer['email'],
) );

do_action( 'wps_email_before_order_table', $order, $context );
?>
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:24px 0 8px;">
	<tr>
		<td style="font-size:17px;font-weight:700;color:#1e1e1e;padding-bottom:4px;">
			<?php
			/* translators: %s: order number. */
			echo esc_html( sprintf( __( 'Order %s', 'wpshop' ), $order['ref'] ) );
			?>
		</td>
		<td align="right" style="font-size:13px;color:#787c82;padding-bottom:4px;"><?php echo esc_html( $order['date'] ); ?></td>
	</tr>
</table>

<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;font-size:14px;">
	<thead>
		<tr>
			<th align="left" style="padding:8px 0;border-bottom:2px solid #1e1e1e;font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:#1e1e1e;"><?php esc_html_e( 'Product', 'wpshop' ); ?></th>
			<th align="center" style="padding:8px 0;border-bottom:2px solid #1e1e1e;font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:#1e1e1e;width:60px;"><?php esc_html_e( 'Qty', 'wpshop' ); ?></th>
			<th align="right" style="padding:8px 0;border-bottom:2px solid #1e1e1e;font-size:12px;text-transform:uppercase;letter-spacing:.04em;color:#1e1e1e;width:110px;"><?php esc_html_e( 'Total incl. tax', 'wpshop' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php foreach ( $order['lines'] as $wps_line ) : ?>
			<tr>
				<td style="<?php echo esc_attr( $wps_cell ); ?>color:#1e1e1e;padding-right:8px;">
					<table role="presentation" cellspacing="0" cellpadding="0" border="0"><tr>
						<?php if ( ! empty( $wps_line['image'] ) ) : ?>
							<td class="wps-email-hide-mobile" style="padding-right:12px;vertical-align:middle;">
								<img src="<?php echo esc_url( $wps_line['image'] ); ?>" alt="" width="44" height="44" style="display:block;width:44px;height:44px;object-fit:cover;border-radius:4px;border:0;">
							</td>
						<?php endif; ?>
						<td style="vertical-align:middle;font-size:14px;">
							<?php if ( ! empty( $wps_line['url'] ) ) : ?>
								<a href="<?php echo esc_url( $wps_line['url'] ); ?>" style="color:#1e1e1e;text-decoration:none;font-weight:600;"><?php echo esc_html( $wps_line['name'] ); ?></a>
							<?php else : ?>
								<strong><?php echo esc_html( $wps_line['name'] ); ?></strong>
							<?php endif; ?>
						</td>
					</tr></table>
				</td>
				<td align="center" style="<?php echo esc_attr( $wps_cell ); ?>"><?php echo esc_html( (float) $wps_line['qty'] == (int) $wps_line['qty'] ? (int) $wps_line['qty'] : $wps_line['qty'] ); // phpcs:ignore Universal.Operators.StrictComparisons ?></td>
				<td align="right" style="<?php echo esc_attr( $wps_cell ); ?>white-space:nowrap;"><?php echo esc_html( $wps_line['total_ttc_formatted'] ); ?></td>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>

<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="font-size:14px;margin-top:8px;">
	<tr>
		<td style="padding:4px 0;color:#787c82;"><?php esc_html_e( 'Total excl. tax', 'wpshop' ); ?></td>
		<td align="right" style="padding:4px 0;white-space:nowrap;"><?php echo esc_html( $order['total_ht_formatted'] ); ?></td>
	</tr>
	<?php foreach ( $order['tva_lines'] as $wps_rate => $wps_amount ) : ?>
		<tr>
			<td style="padding:4px 0;color:#787c82;">
				<?php
				/* translators: %s: VAT rate. */
				echo esc_html( sprintf( __( 'VAT %s %%', 'wpshop' ), number_format_i18n( (float) $wps_rate, ( floor( (float) $wps_rate ) == (float) $wps_rate ) ? 0 : 1 ) ) ); // phpcs:ignore Universal.Operators.StrictComparisons
				?>
			</td>
			<td align="right" style="padding:4px 0;white-space:nowrap;"><?php echo esc_html( format_price( $wps_amount ) ); ?></td>
		</tr>
	<?php endforeach; ?>
	<tr>
		<td style="padding:10px 0 4px;border-top:2px solid #1e1e1e;font-size:16px;font-weight:700;color:#1e1e1e;"><?php esc_html_e( 'Total incl. tax', 'wpshop' ); ?></td>
		<td align="right" style="padding:10px 0 4px;border-top:2px solid #1e1e1e;font-size:16px;font-weight:700;color:#1e1e1e;white-space:nowrap;"><?php echo esc_html( $order['total_ttc_formatted'] ); ?></td>
	</tr>
</table>

<?php if ( $wps_address ) : ?>
	<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-top:24px;font-size:14px;">
		<tr>
			<td style="padding:16px;background:#f6f7f7;border-radius:6px;line-height:1.6;">
				<strong style="display:block;margin-bottom:4px;color:#1e1e1e;"><?php esc_html_e( 'Billing address', 'wpshop' ); ?></strong>
				<?php echo implode( '<br>', array_map( 'esc_html', $wps_address ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</td>
		</tr>
	</table>
<?php endif; ?>
<?php
do_action( 'wps_email_after_order_table', $order, $context );
