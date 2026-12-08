<?php
/**
 * Identity of the shop given to doliwpshop, so that the Dolibarr payment page of the shop
 * payments can take the look of the site: name, logo and main color.
 *
 * doliwpshop only uses it to prefill its "Page de paiement" settings; the administrator of
 * Dolibarr checks and saves them there. WordPress never changes the Dolibarr settings.
 *
 * @package   WPshop
 * @author    Eoxia <technique@eoxia.com>
 * @copyright (c) 2011-2026 Eoxia <technique@eoxia.com>.
 * @since     2.7.0
 */

namespace wpshop;

use eoxia\Singleton_Util;

defined( 'ABSPATH' ) || exit;

/**
 * Payment_Style class.
 */
class Payment_Style extends Singleton_Util {

	/**
	 * Logo formats doliwpshop accepts (no SVG: it may carry scripts).
	 *
	 * @var string[]
	 */
	const LOGO_MIME_TYPES = array( 'image/png', 'image/jpeg', 'image/webp' );

	/**
	 * Largest logo file doliwpshop accepts, in bytes.
	 *
	 * @var int
	 */
	const LOGO_MAX_SIZE = 1048576;

	/**
	 * Palette slugs looked for, in order, for the main color. "primary" is the one the WPshop
	 * front uses (--wps-accent in front.css).
	 *
	 * @var string[]
	 */
	const PRIMARY_SLUGS = array( 'primary', 'accent' );

	/**
	 * Constructor.
	 */
	protected function construct() {}

	/**
	 * Identity of the shop.
	 *
	 * @since 2.7.0
	 *
	 * @return array{name: string, logo: array{url: string, mime: string, width: int, height: int}|null, colors: array<string, string>}
	 */
	public function get_style() {
		$colors  = array();
		$primary = $this->get_primary_color();
		if ( '' !== $primary ) {
			$colors['primary'] = $primary;
		}

		return array(
			'name'   => wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ),
			'logo'   => $this->get_logo(),
			'colors' => $colors,
		);
	}

	/**
	 * Logo of the site: logo of the theme (custom logo or site logo block), else the site icon.
	 * Only PNG, JPEG or WebP files of at most 1 MB; the smallest size that stays sharp on the
	 * payment page (48 px high, double density) is preferred.
	 *
	 * @since 2.7.0
	 *
	 * @return array{url: string, mime: string, width: int, height: int}|null
	 */
	public function get_logo() {
		$candidates = array(
			(int) get_theme_mod( 'custom_logo' ),
			(int) get_option( 'site_logo' ),
			(int) get_option( 'site_icon' ),
		);

		foreach ( array_unique( array_filter( $candidates ) ) as $attachment_id ) {
			$logo = $this->get_attachment_logo( $attachment_id );
			if ( null !== $logo ) {
				return $logo;
			}
		}

		return null;
	}

	/**
	 * Usable logo file of an attachment.
	 *
	 * @since 2.7.0
	 *
	 * @param int $attachment_id Attachment ID.
	 *
	 * @return array{url: string, mime: string, width: int, height: int}|null
	 */
	private function get_attachment_logo( $attachment_id ) {
		$mime = (string) get_post_mime_type( $attachment_id );
		if ( ! in_array( $mime, self::LOGO_MIME_TYPES, true ) ) {
			return null;
		}

		foreach ( array( 'medium', 'medium_large', 'large', 'full' ) as $size ) {
			$image = wp_get_attachment_image_src( $attachment_id, $size );
			if ( empty( $image[0] ) ) {
				continue;
			}

			// Too small to stay sharp: try a larger size, unless this one is the original.
			if ( 'full' !== $size && (int) $image[2] < 96 ) {
				continue;
			}

			$file = $this->get_size_path( $attachment_id, $size );
			if ( '' !== $file && file_exists( $file ) && filesize( $file ) > self::LOGO_MAX_SIZE ) {
				continue;
			}

			return array(
				'url'    => (string) $image[0],
				'mime'   => $mime,
				'width'  => (int) $image[1],
				'height' => (int) $image[2],
			);
		}

		return null;
	}

	/**
	 * Path on disk of an image size of an attachment.
	 *
	 * @since 2.7.0
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $size          Image size.
	 *
	 * @return string Empty when unknown.
	 */
	private function get_size_path( $attachment_id, $size ) {
		$original = get_attached_file( $attachment_id );
		if ( empty( $original ) ) {
			return '';
		}
		if ( 'full' === $size ) {
			return $original;
		}

		$metadata = wp_get_attachment_metadata( $attachment_id );
		if ( empty( $metadata['sizes'][ $size ]['file'] ) ) {
			return $original;
		}

		return trailingslashit( dirname( $original ) ) . $metadata['sizes'][ $size ]['file'];
	}

	/**
	 * Main color of the site, as a #rrggbb color.
	 *
	 * Palette color "primary" (or "accent") of the global styles (user palette first, then the
	 * theme), else the background of the buttons. Empty when nothing usable is found (classic
	 * theme without palette, color that is not hexadecimal).
	 *
	 * @since 2.7.0
	 *
	 * @return string
	 */
	public function get_primary_color() {
		if ( ! function_exists( 'wp_get_global_settings' ) ) {
			return '';
		}

		$palette = $this->get_palette();
		foreach ( self::PRIMARY_SLUGS as $slug ) {
			if ( isset( $palette[ $slug ] ) ) {
				$color = $this->normalize_hex( $palette[ $slug ] );
				if ( '' !== $color ) {
					return $color;
				}
			}
		}

		$button = wp_get_global_styles( array( 'elements', 'button', 'color', 'background' ) );
		if ( is_string( $button ) ) {
			if ( preg_match( '/^var\(--wp--preset--color--([a-z0-9-]+)\)$/', $button, $matches ) || preg_match( '/^var:preset\|color\|([a-z0-9-]+)$/', $button, $matches ) ) {
				$button = isset( $palette[ $matches[1] ] ) ? $palette[ $matches[1] ] : '';
			}
			return $this->normalize_hex( $button );
		}

		return '';
	}

	/**
	 * Palette of the global styles, by slug: user colors override the theme ones, which override
	 * the default ones.
	 *
	 * @since 2.7.0
	 *
	 * @return array<string, string>
	 */
	private function get_palette() {
		$settings = wp_get_global_settings( array( 'color', 'palette' ) );
		$palette  = array();

		foreach ( array( 'default', 'theme', 'custom' ) as $origin ) {
			if ( empty( $settings[ $origin ] ) || ! is_array( $settings[ $origin ] ) ) {
				continue;
			}
			foreach ( $settings[ $origin ] as $entry ) {
				if ( isset( $entry['slug'], $entry['color'] ) ) {
					$palette[ (string) $entry['slug'] ] = (string) $entry['color'];
				}
			}
		}

		return $palette;
	}

	/**
	 * Color as #rrggbb, lowercase.
	 *
	 * @since 2.7.0
	 *
	 * @param string $color Color.
	 *
	 * @return string Empty when the color is not a hexadecimal color.
	 */
	private function normalize_hex( $color ) {
		$color = trim( (string) $color );
		if ( preg_match( '/^#([0-9a-f]{3})$/i', $color, $matches ) ) {
			$short = $matches[1];
			$color = '#' . $short[0] . $short[0] . $short[1] . $short[1] . $short[2] . $short[2];
		}

		return preg_match( '/^#[0-9a-f]{6}$/i', $color ) ? strtolower( $color ) : '';
	}

	/**
	 * Route GET wpshop/v2/payment-style, called by doliwpshop with the WPshop API key.
	 *
	 * @since 2.7.0
	 *
	 * @return \WP_REST_Response
	 */
	public function rest_get_style() {
		return new \WP_REST_Response( $this->get_style(), 200 );
	}

	/**
	 * State of the Dolibarr payment page of the shop, for the ERP settings tab.
	 *
	 * Read from doliwpshop (route getPaymentPageStatus), kept one minute. Every value is
	 * checked: the links must point to the Dolibarr set in the ERP settings.
	 *
	 * @since 2.7.0
	 *
	 * @return array available false when Dolibarr cannot answer (doliwpshop without the route,
	 *               connection error); otherwise enabled, active, hook_active, logo, creditor,
	 *               primary, security_ok, token_set, accept_any_token, settings_url, preview_url.
	 */
	public function get_payment_page_status() {
		$cached = get_transient( 'wps_payment_page_status' );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$response = Request_Util::get( 'doliwpshop/getPaymentPageStatus' );
		// A failure here is shown in the block itself, not as an ERP connection error.
		delete_transient( 'wps_request_error' );

		$status = array( 'available' => false );

		if ( is_object( $response ) && isset( $response->enabled ) ) {
			$security = isset( $response->security ) && is_object( $response->security ) ? $response->security : new \stdClass();
			$colors   = isset( $response->colors ) && is_object( $response->colors ) ? $response->colors : new \stdClass();

			$status = array(
				'available'        => true,
				'enabled'          => ! empty( $response->enabled ),
				'active'           => ! empty( $response->active ),
				'hook_active'      => ! empty( $response->hook_active ),
				'logo'             => ! empty( $response->logo ),
				'creditor'         => isset( $response->creditor ) && is_string( $response->creditor ) ? sanitize_text_field( $response->creditor ) : '',
				'primary'          => isset( $colors->primary ) ? $this->normalize_hex( $colors->primary ) : '',
				'security_ok'      => ! empty( $security->ok ),
				'token_set'        => ! empty( $security->token_set ),
				'accept_any_token' => ! empty( $security->accept_any_token ),
				'settings_url'     => isset( $response->settings_url ) ? $this->dolibarr_url( $response->settings_url ) : '',
				'preview_url'      => isset( $response->preview_url ) ? $this->dolibarr_url( $response->preview_url ) : '',
			);
		}

		set_transient( 'wps_payment_page_status', $status, MINUTE_IN_SECONDS );

		return $status;
	}

	/**
	 * Keeps a URL only when it points to the Dolibarr of the ERP settings (same scheme, host and port).
	 *
	 * @since 2.7.0
	 *
	 * @param mixed $url URL sent by Dolibarr.
	 *
	 * @return string The URL, or empty.
	 */
	private function dolibarr_url( $url ) {
		if ( ! is_string( $url ) || '' === $url ) {
			return '';
		}

		$dolibarr_option = get_option( 'wps_dolibarr', Settings::g()->default_settings );
		$dolibarr        = wp_parse_url( trim( (string) $dolibarr_option['dolibarr_url'] ) );
		$target          = wp_parse_url( $url );

		if ( empty( $dolibarr['host'] ) || empty( $target['host'] ) || empty( $target['scheme'] ) || ! in_array( strtolower( $target['scheme'] ), array( 'http', 'https' ), true ) ) {
			return '';
		}

		$same = strtolower( $target['scheme'] ) === strtolower( isset( $dolibarr['scheme'] ) ? $dolibarr['scheme'] : '' )
			&& strtolower( $target['host'] ) === strtolower( $dolibarr['host'] )
			&& ( isset( $target['port'] ) ? $target['port'] : null ) === ( isset( $dolibarr['port'] ) ? $dolibarr['port'] : null );

		return $same ? esc_url_raw( $url ) : '';
	}
}

Payment_Style::g();
