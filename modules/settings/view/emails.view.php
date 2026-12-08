<?php
/**
 * La vue affichant la page "EMAILS" dans les réglages.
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
 * Documentation des variables utilisées dans la vue.
 *
 * @var array  $definitions Emails (Emails::get_definitions()).
 * @var array  $settings    Settings (Emails::get_settings()).
 * @var array  $post_ids    Email key => template post ID.
 * @var array  $sender      Sender used (name, email).
 * @var string $shop_email  Shop address.
 * @var string $color       Color used.
 * @var string $logo_url    Logo used.
 * @var string $test_to     Address of the test emails.
 */
?>
<style>
	/* The WPshop admin styles remove the WordPress table spacing. */
	.wps-emails-settings table.widefat th,
	.wps-emails-settings table.widefat td { padding: 12px 10px; vertical-align: top; }
	.wps-emails-settings table.widefat .button-small { margin: 0 4px 4px 0; }
	.wps-emails-settings input[type="text"],
	.wps-emails-settings input[type="email"] { padding: 4px 8px; min-height: 32px; }
	.wps-email-recipient-view { display: flex; align-items: flex-start; gap: 6px; }
	.wps-email-recipient-list { display: flex; flex-direction: column; gap: 2px; min-width: 0; overflow-wrap: anywhere; }
	.wps-email-recipient-list .description { font-size: 12px; }
	.wps-emails-settings .wps-email-recipient-edit { color: #646970; text-decoration: none; line-height: 1; padding: 2px; border-radius: 2px; }
	.wps-emails-settings .wps-email-recipient-edit:hover,
	.wps-emails-settings .wps-email-recipient-edit:focus { color: #2271b1; }
	.wps-email-recipient-edit .dashicons { font-size: 16px; width: 16px; height: 16px; }
	.wps-email-recipient-form input[type="text"] { width: 100%; max-width: 280px; }
	.wps-email-recipient-actions { display: inline-flex; gap: 4px; margin-top: 4px; vertical-align: top; }
	.wps-emails-settings .wps-email-recipient-actions .button-small { margin: 0; }
</style>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wps-emails-settings">
	<input type="hidden" name="action" value="wps_update_emails_settings">
	<?php wp_nonce_field( 'wps_update_emails_settings' ); ?>

	<h2><?php esc_html_e( 'E-mails of the shop', 'wpshop' ); ?></h2>
	<p class="description">
		<?php esc_html_e( 'Click an e-mail to edit its subject and text. The preview and the tests use a sample order.', 'wpshop' ); ?>
	</p>

	<table class="widefat striped" style="margin-top:12px;">
		<thead>
			<tr>
				<th style="width:70px;"><?php esc_html_e( 'Enabled', 'wpshop' ); ?></th>
				<th><?php esc_html_e( 'E-mail', 'wpshop' ); ?></th>
				<th style="width:300px;"><?php esc_html_e( 'Recipient', 'wpshop' ); ?></th>
				<th><?php esc_html_e( 'Actions', 'wpshop' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $definitions as $wps_key => $wps_definition ) : ?>
				<?php
				$wps_email    = $settings['emails'][ $wps_key ];
				$wps_edit_url = ! empty( $post_ids[ $wps_key ] ) ? get_edit_post_link( $post_ids[ $wps_key ] ) : '';
				$wps_field    = 'wps_emails[emails][' . $wps_key . ']';
				?>
				<tr>
					<td>
						<label class="screen-reader-text" for="wps-email-<?php echo esc_attr( $wps_key ); ?>"><?php echo esc_html( $wps_definition['label'] ); ?></label>
						<input type="checkbox" id="wps-email-<?php echo esc_attr( $wps_key ); ?>" name="<?php echo esc_attr( $wps_field ); ?>[enabled]" value="1" <?php checked( ! empty( $wps_email['enabled'] ) ); ?>>
					</td>
					<td>
						<strong>
							<?php if ( $wps_edit_url ) : ?>
								<a href="<?php echo esc_url( $wps_edit_url ); ?>"><?php echo esc_html( $wps_definition['label'] ); ?></a>
							<?php else : ?>
								<?php echo esc_html( $wps_definition['label'] ); ?>
							<?php endif; ?>
						</strong>
						<p class="description" style="margin:2px 0 0;"><?php echo esc_html( $wps_definition['description'] ); ?></p>
						<?php if ( $wps_definition['attach_invoice'] ) : ?>
							<label style="display:inline-block;margin-top:6px;">
								<input type="checkbox" name="<?php echo esc_attr( $wps_field ); ?>[attach_invoice]" value="1" <?php checked( ! empty( $wps_email['attach_invoice'] ) ); ?>>
								<?php esc_html_e( 'Attach the invoice PDF', 'wpshop' ); ?>
							</label>
						<?php endif; ?>
					</td>
					<td>
						<?php if ( 'admin' === $wps_definition['recipient'] ) : ?>
							<?php
							$wps_recipients = array_filter( array_map( 'trim', explode( ',', (string) $wps_email['recipient'] ) ) );
							$wps_input_id   = 'wps-email-recipient-' . $wps_key;
							?>
							<div class="wps-email-recipient">
								<div class="wps-email-recipient-view">
									<span class="wps-email-recipient-list">
										<?php if ( $wps_recipients ) : ?>
											<?php foreach ( $wps_recipients as $wps_recipient ) : ?>
												<span><?php echo esc_html( $wps_recipient ); ?></span>
											<?php endforeach; ?>
										<?php else : ?>
											<span><?php echo esc_html( $shop_email ); ?></span>
											<span class="description"><?php esc_html_e( 'Shop address', 'wpshop' ); ?></span>
										<?php endif; ?>
									</span>
									<button type="button" class="button-link wps-email-recipient-edit" aria-controls="<?php echo esc_attr( $wps_input_id ); ?>" aria-expanded="false">
										<span class="dashicons dashicons-edit" aria-hidden="true"></span>
										<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: email label. */ __( 'Edit the recipients of "%s"', 'wpshop' ), $wps_definition['label'] ) ); ?></span>
									</button>
								</div>
								<div class="wps-email-recipient-form" hidden>
									<label class="screen-reader-text" for="<?php echo esc_attr( $wps_input_id ); ?>"><?php esc_html_e( 'Recipients', 'wpshop' ); ?></label>
									<input type="text" class="regular-text" id="<?php echo esc_attr( $wps_input_id ); ?>" name="<?php echo esc_attr( $wps_field ); ?>[recipient]" value="<?php echo esc_attr( $wps_email['recipient'] ); ?>" placeholder="<?php echo esc_attr( $shop_email ); ?>" data-initial="<?php echo esc_attr( $wps_email['recipient'] ); ?>">
									<span class="wps-email-recipient-actions">
										<button type="submit" class="button button-primary button-small"><?php esc_html_e( 'Save', 'wpshop' ); ?></button>
										<button type="button" class="button button-small wps-email-recipient-cancel"><?php esc_html_e( 'Cancel', 'wpshop' ); ?></button>
									</span>
									<p class="description" style="margin:4px 0 0;"><?php esc_html_e( 'Separate the addresses with commas. Empty: shop address.', 'wpshop' ); ?></p>
								</div>
							</div>
						<?php else : ?>
							<?php esc_html_e( 'Customer', 'wpshop' ); ?>
						<?php endif; ?>
					</td>
					<td>
						<?php if ( $wps_edit_url ) : ?>
							<a href="<?php echo esc_url( $wps_edit_url ); ?>" class="button button-small"><?php esc_html_e( 'Edit', 'wpshop' ); ?></a>
						<?php endif; ?>
						<a href="<?php echo esc_url( Emails::g()->get_preview_url( $wps_key ) ); ?>" target="_blank" class="button button-small"><?php esc_html_e( 'Preview the e-mail', 'wpshop' ); ?></a>
						<button type="button" class="button button-small wps-email-test" data-url="<?php echo esc_url( Emails::g()->get_test_url( $wps_key, Emails::g()->get_settings_url() ) ); ?>" data-label="<?php echo esc_attr( $wps_definition['label'] ); ?>"><?php esc_html_e( 'Send a test', 'wpshop' ); ?></button>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<?php submit_button( null, 'primary', 'submit-emails', true, array( 'id' => 'submit-emails' ) ); ?>

	<h2 style="margin-top:32px;"><?php esc_html_e( 'Sender and layout', 'wpshop' ); ?></h2>

	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="wps-emails-sender-name"><?php esc_html_e( 'Sender name', 'wpshop' ); ?></label></th>
			<td><input type="text" class="regular-text" id="wps-emails-sender-name" name="wps_emails[sender_name]" value="<?php echo esc_attr( $settings['sender_name'] ); ?>" placeholder="<?php echo esc_attr( $sender['name'] ); ?>"></td>
		</tr>
		<tr>
			<th scope="row"><label for="wps-emails-sender-email"><?php esc_html_e( 'Sender address', 'wpshop' ); ?></label></th>
			<td>
				<input type="email" class="regular-text" id="wps-emails-sender-email" name="wps_emails[sender_email]" value="<?php echo esc_attr( $settings['sender_email'] ); ?>" placeholder="<?php echo esc_attr( $shop_email ); ?>">
				<p class="description"><?php esc_html_e( 'Empty: the shop e-mail of the General tab, else the site e-mail. Use an address of the site domain, or the e-mails may end up in spam.', 'wpshop' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Logo', 'wpshop' ); ?></th>
			<td>
				<div class="wps-emails-logo" style="display:flex;align-items:center;gap:12px;">
					<img src="<?php echo esc_url( $logo_url ); ?>" alt="" style="max-height:48px;max-width:160px;<?php echo $logo_url ? '' : 'display:none;'; ?>">
					<input type="hidden" name="wps_emails[logo_id]" value="<?php echo esc_attr( (int) $settings['logo_id'] ); ?>">
					<button type="button" class="button wps-emails-logo-select"><?php esc_html_e( 'Choose a logo', 'wpshop' ); ?></button>
					<button type="button" class="button-link wps-emails-logo-reset" <?php echo $settings['logo_id'] ? '' : 'hidden'; ?>><?php esc_html_e( 'Use the site logo', 'wpshop' ); ?></button>
				</div>
				<p class="description"><?php esc_html_e( 'By default, the site logo (or the site icon); without one, the shop name.', 'wpshop' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="wps-emails-color"><?php esc_html_e( 'Main color', 'wpshop' ); ?></label></th>
			<td>
				<input type="color" id="wps-emails-color" name="wps_emails[color]" value="<?php echo esc_attr( $color ); ?>">
				<label style="margin-left:12px;">
					<input type="checkbox" name="wps_emails[color_auto]" value="1" <?php checked( '' === $settings['color'] ); ?>>
					<?php esc_html_e( 'Color of the theme', 'wpshop' ); ?>
				</label>
				<p class="description"><?php esc_html_e( 'Top border, links and buttons of the e-mails.', 'wpshop' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="wps-emails-footer"><?php esc_html_e( 'Footer', 'wpshop' ); ?></label></th>
			<td>
				<textarea class="large-text" rows="3" id="wps-emails-footer" name="wps_emails[footer]" placeholder="{shop_name} — {shop_url}"><?php echo esc_textarea( $settings['footer'] ); ?></textarea>
				<p class="description"><?php esc_html_e( 'Shown under every e-mail: legal notice, address, phone... Variables {shop_name} and {shop_url} allowed.', 'wpshop' ); ?></p>
			</td>
		</tr>
	</table>

	<?php submit_button(); ?>
</form>

<?php \eoxia\View_Util::exec( 'wpshop', 'emails', 'admin/test-dialog', array( 'test_to' => $test_to ) ); ?>

<script>
( function () {
	document.querySelectorAll( '.wps-email-recipient' ).forEach( function ( box ) {
		var view = box.querySelector( '.wps-email-recipient-view' ),
			form = box.querySelector( '.wps-email-recipient-form' ),
			edit = box.querySelector( '.wps-email-recipient-edit' ),
			input = form.querySelector( 'input' );

		function toggle( open ) {
			view.hidden = open;
			form.hidden = ! open;
			edit.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			( open ? input : edit ).focus();
		}

		edit.addEventListener( 'click', function () {
			toggle( true );
		} );
		form.querySelector( '.wps-email-recipient-cancel' ).addEventListener( 'click', function () {
			input.value = input.dataset.initial;
			toggle( false );
		} );
		input.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key ) {
				event.preventDefault();
				input.value = input.dataset.initial;
				toggle( false );
			}
		} );
	} );
} )();

( function () {
	var box = document.querySelector( '.wps-emails-logo' );
	if ( ! box || ! window.wp || ! wp.media ) {
		return;
	}
	var input = box.querySelector( 'input' ), img = box.querySelector( 'img' ), reset = box.querySelector( '.wps-emails-logo-reset' ), frame;
	box.querySelector( '.wps-emails-logo-select' ).addEventListener( 'click', function () {
		frame = frame || wp.media( { library: { type: 'image' }, multiple: false } );
		frame.off( 'select' ).on( 'select', function () {
			var image = frame.state().get( 'selection' ).first().toJSON();
			input.value = image.id;
			img.src = ( image.sizes && image.sizes.medium ? image.sizes.medium : image ).url;
			img.style.display = '';
			reset.hidden = false;
		} );
		frame.open();
	} );
	reset.addEventListener( 'click', function () {
		input.value = 0;
		img.style.display = 'none';
		reset.hidden = true;
	} );
} )();
</script>
