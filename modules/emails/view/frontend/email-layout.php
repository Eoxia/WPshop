<?php
/**
 * Common layout of the WPshop emails.
 *
 * Override it in the theme: wpshop/emails/email-layout.php.
 * Tables and inline styles: the mail clients (Outlook above all) ignore most of the CSS.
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
 * @var string $content   Text of the email (HTML).
 * @var string $subject   Subject, hidden preview text.
 * @var string $color     Main color.
 * @var string $logo_url  Logo, '' = shop name.
 * @var string $shop_name Shop name.
 * @var string $shop_url  Shop address.
 * @var string $footer    Footer (HTML).
 * @var string $email_key Email key.
 * @var array  $context   Data of the email.
 */

$wps_font = "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif";
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="x-apple-disable-message-reformatting">
	<title><?php echo esc_html( $subject ); ?></title>
	<style>
		body { margin: 0; padding: 0; }
		.wps-email-content p { margin: 0 0 16px; }
		.wps-email-content a { color: <?php echo esc_attr( $color ); ?>; }
		.wps-email-content h1, .wps-email-content h2, .wps-email-content h3 { margin: 0 0 16px; line-height: 1.3; color: #1e1e1e; }
		.wps-email-content img { max-width: 100%; height: auto; }
		@media only screen and (max-width: 620px) {
			.wps-email-container { width: 100% !important; }
			.wps-email-body { padding: 24px 20px !important; }
			.wps-email-hide-mobile { display: none !important; }
		}
	</style>
</head>
<body style="margin:0;padding:0;background-color:#f4f4f5;">
	<div style="display:none;max-height:0;overflow:hidden;opacity:0;"><?php echo esc_html( $subject ); ?></div>
	<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f4f4f5;">
		<tr>
			<td align="center" style="padding:32px 12px;">
				<table role="presentation" class="wps-email-container" width="600" cellspacing="0" cellpadding="0" border="0" style="width:600px;max-width:600px;">
					<tr>
						<td align="center" style="padding:0 0 24px;font-family:<?php echo esc_attr( $wps_font ); ?>;">
							<a href="<?php echo esc_url( $shop_url ); ?>" style="text-decoration:none;color:#1e1e1e;font-size:22px;font-weight:700;">
								<?php if ( $logo_url ) : ?>
									<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $shop_name ); ?>" style="display:block;max-height:64px;max-width:240px;width:auto;height:auto;border:0;">
								<?php else : ?>
									<?php echo esc_html( $shop_name ); ?>
								<?php endif; ?>
							</a>
						</td>
					</tr>
					<tr>
						<td class="wps-email-body wps-email-content" style="background-color:#ffffff;border-top:4px solid <?php echo esc_attr( $color ); ?>;border-radius:8px;padding:36px 40px;font-family:<?php echo esc_attr( $wps_font ); ?>;font-size:15px;line-height:1.6;color:#3c434a;">
							<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Email text of the admin, variables escaped. ?>
						</td>
					</tr>
					<tr>
						<td align="center" style="padding:24px 12px 0;font-family:<?php echo esc_attr( $wps_font ); ?>;font-size:12px;line-height:1.5;color:#787c82;">
							<?php echo wp_kses_post( $footer ); ?>
						</td>
					</tr>
				</table>
			</td>
		</tr>
	</table>
</body>
</html>
