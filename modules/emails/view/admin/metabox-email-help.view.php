<?php
/**
 * Meta box of the email editor: when the email is sent, variables, preview and test.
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
 * @var string $key         Email key.
 * @var array  $definition  Email definition.
 * @var array  $variables   Variable => [ description, contexts ].
 * @var string $preview_url Preview.
 * @var string $test_url    Test sending.
 */
?>
<p><?php echo esc_html( $definition['description'] ); ?></p>
<p class="description"><?php esc_html_e( 'The title of the e-mail is its subject. Variables are replaced when the e-mail is sent:', 'wpshop' ); ?></p>

<ul style="margin:8px 0 16px;">
	<?php foreach ( $variables as $wps_variable => $wps_help ) : ?>
		<li style="margin-bottom:6px;">
			<code style="user-select:all;"><?php echo esc_html( $wps_variable ); ?></code><br>
			<span class="description"><?php echo esc_html( $wps_help[0] ); ?></span>
		</li>
	<?php endforeach; ?>
</ul>

<p class="description"><?php esc_html_e( 'Save your changes before the preview or the test.', 'wpshop' ); ?></p>
<p>
	<a href="<?php echo esc_url( $preview_url ); ?>" target="_blank" class="button"><?php esc_html_e( 'Preview the e-mail', 'wpshop' ); ?></a>
	<button type="button" class="button wps-email-test" data-url="<?php echo esc_url( $test_url ); ?>" data-label="<?php echo esc_attr( $definition['label'] ); ?>"><?php esc_html_e( 'Send a test', 'wpshop' ); ?></button>
</p>

<?php \eoxia\View_Util::exec( 'wpshop', 'emails', 'admin/test-dialog', array( 'test_to' => Emails::g()->get_test_address() ) ); ?>
