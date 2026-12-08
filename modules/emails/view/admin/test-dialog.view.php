<?php
/**
 * Window asking the address of a test email. Opened by the buttons ".wps-email-test" (data-url:
 * test URL, data-label: email name). Moved to <body>: no form inside the settings or editor forms.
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
 * @var string $test_to Address proposed.
 */
?>
<dialog class="wps-email-test-dialog" aria-labelledby="wps-email-test-title" style="border:0;border-radius:8px;padding:24px;width:min(420px, 90vw);box-shadow:0 10px 40px rgba(0,0,0,.25);">
	<form method="dialog">
		<h2 id="wps-email-test-title" style="margin:0 0 4px;font-size:18px;"><?php esc_html_e( 'Send a test', 'wpshop' ); ?></h2>
		<p class="wps-email-test-name description" style="margin:0 0 16px;"></p>
		<label for="wps-email-test-to" style="display:block;font-weight:600;margin-bottom:6px;"><?php esc_html_e( 'Send the test to', 'wpshop' ); ?></label>
		<input type="email" id="wps-email-test-to" required class="regular-text" style="width:100%;" value="<?php echo esc_attr( $test_to ); ?>">
		<p class="description" style="margin:8px 0 20px;"><?php esc_html_e( 'The test uses a sample order; its subject starts with [Test].', 'wpshop' ); ?></p>
		<div style="display:flex;justify-content:flex-end;gap:8px;">
			<button type="button" class="button wps-email-test-cancel"><?php esc_html_e( 'Cancel', 'wpshop' ); ?></button>
			<button type="submit" class="button button-primary" value="send"><?php esc_html_e( 'Send', 'wpshop' ); ?></button>
		</div>
	</form>
</dialog>
<script>
( function () {
	var dialog = document.querySelector( '.wps-email-test-dialog' );
	if ( ! dialog || dialog.dataset.ready ) {
		return;
	}
	dialog.dataset.ready = '1';
	document.body.appendChild( dialog );

	var input = dialog.querySelector( 'input' ), url = '';

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '.wps-email-test' );
		if ( ! button ) {
			return;
		}
		event.preventDefault();
		url = button.dataset.url;
		dialog.querySelector( '.wps-email-test-name' ).textContent = button.dataset.label || '';
		dialog.showModal();
		input.select();
	} );

	dialog.querySelector( '.wps-email-test-cancel' ).addEventListener( 'click', function () {
		dialog.close();
	} );

	dialog.querySelector( 'form' ).addEventListener( 'submit', function ( event ) {
		event.preventDefault();
		if ( ! input.checkValidity() ) {
			input.reportValidity();
			return;
		}
		window.location.href = url + '&to=' + encodeURIComponent( input.value.trim() );
	} );
} )();
</script>
