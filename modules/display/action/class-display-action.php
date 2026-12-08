<?php
/**
 * Hooks of the display mode: page templates, single product, checkout return and my account access.
 *
 * @package   WPshop
 * @author    Eoxia <technique@eoxia.com>
 * @copyright (c) 2011-2026 Eoxia <technique@eoxia.com>.
 * @since     2.7.0
 */

namespace wpshop;

defined( 'ABSPATH' ) || exit;

/**
 * Display_Action class.
 */
class Display_Action {

	/**
	 * Prevents appending the page blocks twice (the_content may run several times).
	 *
	 * @var bool
	 */
	private $rendering = false;

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Mode "Nouveaux modèles".
		add_action( 'init', array( $this, 'register_block_templates' ), 20 );
		add_filter( 'theme_page_templates', array( $this, 'add_page_templates' ), 10, 1 );
		add_filter( 'the_content', array( $this, 'append_page_blocks' ), 20 );

		add_action( 'pre_get_posts', array( $this, 'category_main_query' ) );
		add_filter( 'hooked_block_types', array( $this, 'hook_header_blocks' ), 10, 4 );

		// Product catalogue (Query Loop), both modes.
		add_action( 'init', array( $this, 'register_catalogue_style' ) );
		add_action( 'init', array( $this, 'register_front_style' ), 20 );
		add_filter( 'get_block_type_variations', array( $this, 'add_catalogue_variation' ), 10, 2 );
		add_filter( 'query_loop_block_query_vars', array( $this, 'catalogue_query_vars' ), 10, 1 );
		add_filter( 'rest_wps-product_query', array( $this, 'catalogue_rest_query' ), 10, 1 );

		// Both modes.
		add_filter( 'render_block_wpshop/checkout-block', array( $this, 'checkout_legacy_steps' ), 10, 1 );
		add_action( 'template_redirect', array( $this, 'redirect_guest_from_my_account' ) );
		add_action( 'template_redirect', array( $this, 'redirect_to_shop_page' ), 1 );

		// Settings.
		add_action( 'admin_post_wps_update_display_mode', array( $this, 'callback_update_display_mode' ) );

		// Identity of the shop for the Dolibarr payment page (doliwpshop).
		add_action( 'rest_api_init', array( $this, 'register_payment_style_route' ) );
	}

	/**
	 * Route GET wpshop/v2/payment-style: name, logo and main color of the shop, read by
	 * doliwpshop to prefill the style of the Dolibarr payment page. Authenticated with the
	 * WPshop API key, like the other Dolibarr routes.
	 *
	 * @since 2.7.0
	 */
	public function register_payment_style_route() {
		register_rest_route( 'wpshop/v2', '/payment-style', array(
			'methods'             => array( 'GET' ),
			'callback'            => array( Payment_Style::g(), 'rest_get_style' ),
			'permission_callback' => function ( $request ) {
				return \eoxia\Rest_Class::g()->check_cap( 'get', $request );
			},
		) );
	}

	/**
	 * Registers the WPshop block templates (block themes, WordPress 6.7+).
	 */
	public function register_block_templates() {
		if ( ! Display_Mode::g()->is_templates_mode() || ! Display_Mode::g()->has_block_templates() ) {
			return;
		}

		foreach ( Display_Mode::g()->get_page_templates() as $key => $template ) {
			register_block_template( Display_Mode::TEMPLATE_NAMESPACE . '//' . $template['slug'], array(
				'title'       => $template['title'],
				'description' => $template['description'],
				'content'     => Display_Mode::g()->get_page_block_template_content( $key ),
				'post_types'  => array( 'page' ),
			) );
		}

		register_block_template( Display_Mode::TEMPLATE_NAMESPACE . '//' . Display_Mode::PRODUCT_TEMPLATE, array(
			'title'       => __( 'Single product (WPshop)', 'wpshop' ),
			'description' => __( 'Displays a WPshop product with its image, price and add to cart button.', 'wpshop' ),
			'content'     => Display_Mode::g()->get_product_block_template_content(),
		) );

		register_block_template( Display_Mode::TEMPLATE_NAMESPACE . '//' . Display_Mode::CATEGORY_TEMPLATE, array(
			'title'       => __( 'Product category (WPshop)', 'wpshop' ),
			'description' => __( 'Displays the products of a WPshop category with a Query Loop.', 'wpshop' ),
			'content'     => Display_Mode::g()->get_category_block_template_content(),
		) );
	}

	/**
	 * Category archive of a block theme (mode "Nouveaux modèles"): the main query feeds the
	 * catalogue Query Loop of the template, so it gets the shop rules.
	 *
	 * @param \WP_Query $query The query.
	 */
	public function category_main_query( $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_tax( 'wps-product-cat' ) ) {
			return;
		}

		if ( ! Display_Mode::g()->is_templates_mode() || ! Display_Mode::g()->has_block_templates() ) {
			return;
		}

		$query->set( 'post_type', Product::g()->get_type() );
		$query->set( 'posts_per_page', 12 );

		foreach ( Display_Mode::g()->apply_catalogue_rules( array() ) as $var => $value ) {
			$query->set( $var, $value );
		}
	}

	/**
	 * Catalogue card styles, loaded with the core Query Loop block (front and editor) and
	 * scoped to its "wps-catalogue" class.
	 */
	public function register_catalogue_style() {
		if ( ! function_exists( 'wp_enqueue_block_style' ) ) {
			return;
		}

		wp_enqueue_block_style( 'core/query', array(
			'handle' => 'wpshop-catalogue',
			'src'    => PLUGIN_WPSHOP_URL . 'modules/display/asset/css/catalogue.css',
			'path'   => PLUGIN_WPSHOP_PATH . 'modules/display/asset/css/catalogue.css',
			'ver'    => (string) filemtime( PLUGIN_WPSHOP_PATH . 'modules/display/asset/css/catalogue.css' ),
		) );
	}

	/**
	 * Block hooks: adds the account link and the mini cart after the navigation of the theme
	 * header (block themes, "Nouveaux modèles" mode). Once the admin removes or moves one in
	 * the site editor, WordPress remembers it and stops inserting it.
	 *
	 * @param string[]                        $hooked_blocks Hooked block names.
	 * @param string                          $position      before, after, first_child or last_child.
	 * @param string                          $anchor_block  Anchor block name.
	 * @param \WP_Block_Template|\WP_Post|array $context     Template, template part, pattern or navigation.
	 *
	 * @return string[]
	 */
	public function hook_header_blocks( $hooked_blocks, $position, $anchor_block, $context ) {
		if ( 'after' !== $position || 'core/navigation' !== $anchor_block || ! Display_Mode::g()->is_templates_mode() ) {
			return $hooked_blocks;
		}

		if ( ! $context instanceof \WP_Block_Template || 'wp_template_part' !== $context->type || 'header' !== $context->area ) {
			return $hooked_blocks;
		}

		$content = (string) $context->content;

		// In this order: user icon, then cart. Skipped when already placed by hand in this header.
		if ( false === strpos( $content, 'wp:wpshop/account-link' ) ) {
			$hooked_blocks[] = 'wpshop/account-link';
		}

		if ( false === strpos( $content, 'wp:wpshop/mini-cart' ) && Cart::g()->can_add_product() ) {
			$hooked_blocks[] = 'wpshop/mini-cart';
		}

		return $hooked_blocks;
	}

	/**
	 * Shared front styles of the WPshop blocks (design tokens, buttons, fields, cart,
	 * checkout, account, connection, single product), loaded with every WPshop block, on
	 * the front and in the editor. Registered after the blocks (init, priority 20).
	 */
	public function register_front_style() {
		if ( ! function_exists( 'wp_enqueue_block_style' ) ) {
			return;
		}

		$path = PLUGIN_WPSHOP_PATH . 'modules/display/asset/css/front.css';

		foreach ( array_keys( \WP_Block_Type_Registry::get_instance()->get_all_registered() ) as $block_name ) {
			if ( 0 !== strpos( $block_name, 'wpshop/' ) ) {
				continue;
			}

			wp_enqueue_block_style( $block_name, array(
				'handle' => 'wpshop-front',
				'src'    => PLUGIN_WPSHOP_URL . 'modules/display/asset/css/front.css',
				'path'   => $path,
				'ver'    => (string) filemtime( $path ),
			) );
		}
	}

	/**
	 * Adds the "Catalogue de produits (WPshop)" variation to the core Query Loop block.
	 *
	 * @param array          $variations Block variations.
	 * @param \WP_Block_Type $block_type Block type.
	 *
	 * @return array
	 */
	public function add_catalogue_variation( $variations, $block_type ) {
		if ( 'core/query' === $block_type->name ) {
			$variations[] = Display_Mode::g()->get_catalogue_variation();
		}

		return $variations;
	}

	/**
	 * Shop rules on every Query Loop displaying WPshop products (custom queries; loops
	 * inheriting the main query are handled by category_main_query()).
	 *
	 * @param array $query WP_Query arguments built from the Query Loop block.
	 *
	 * @return array
	 */
	public function catalogue_query_vars( $query ) {
		if ( isset( $query['post_type'] ) && Product::g()->get_type() === $query['post_type'] ) {
			$query = Display_Mode::g()->apply_catalogue_rules( $query );
		}

		return $query;
	}

	/**
	 * Same rules for the Query Loop preview in the editor (REST API).
	 *
	 * @param array $args WP_Query arguments of the REST request.
	 *
	 * @return array
	 */
	public function catalogue_rest_query( $args ) {
		return Display_Mode::g()->apply_catalogue_rules( $args );
	}

	/**
	 * Lists the WPshop templates in the page "Template" selector of classic themes.
	 *
	 * Block themes (WordPress 6.7+) list the registered block templates instead.
	 *
	 * @param array $templates Page templates (slug => name).
	 *
	 * @return array
	 */
	public function add_page_templates( $templates ) {
		if ( ! Display_Mode::g()->is_templates_mode() || Display_Mode::g()->has_block_templates() ) {
			return $templates;
		}

		foreach ( Display_Mode::g()->get_page_templates() as $template ) {
			$templates[ $template['slug'] ] = $template['title'];
		}

		return $templates;
	}

	/**
	 * Appends the WPshop blocks to a page using a WPshop template, when the theme cannot
	 * render it as a block template (classic themes, WordPress < 6.7). The theme's own page
	 * template is used, so the shop fits the theme layout.
	 *
	 * @param string $content Page content.
	 *
	 * @return string
	 */
	public function append_page_blocks( $content ) {
		if ( $this->rendering || is_admin() || ! is_page() || Display_Mode::g()->has_block_templates() ) {
			return $content;
		}

		$post = get_post();

		if ( ! $post || (int) $post->ID !== (int) get_queried_object_id() || ! Display_Mode::g()->page_uses_template( $post ) ) {
			return $content;
		}

		$key = Display_Mode::g()->get_page_key_by_template( $post );

		if ( Display_Mode::g()->content_has_page_block( $key, $post ) ) {
			return $content;
		}

		$this->rendering = true;
		$content        .= Display_Mode::g()->render_page_blocks( $key );
		$this->rendering = false;

		return $content;
	}

	/**
	 * The checkout block only handles the form: on the payment return ("received") and on
	 * direct payment links, the legacy views are displayed instead, whatever the mode.
	 *
	 * @param string $block_content Rendered checkout block.
	 *
	 * @return string
	 */
	public function checkout_legacy_steps( $block_content ) {
		global $wp;

		$is_received = array_key_exists( 'type', $wp->query_vars ) && in_array( 'received', $wp->query_vars, true );
		$is_payment  = array_key_exists( 'id', $wp->query_vars );

		if ( ! $is_received && ! $is_payment ) {
			return $block_content;
		}

		ob_start();
		Checkout_Shortcode::g()->callback_checkout( array() );

		return ob_get_clean();
	}

	/**
	 * Fixed address of a shop page, used by Dolibarr after an online payment:
	 * ?wps_page=my-account sends to the current permalink of the page chosen in the
	 * WPshop settings, so the link stays right if the page or its slug changes.
	 * Only known keys, only to pages of this site.
	 *
	 * @since 2.7.0
	 */
	public function redirect_to_shop_page() {
		if ( empty( $_GET['wps_page'] ) || ! is_string( $_GET['wps_page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$pages = array(
			'my-account' => 'my_account_id',
		);
		$key   = sanitize_key( wp_unslash( $_GET['wps_page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! isset( $pages[ $key ] ) ) {
			return;
		}

		$page_ids = get_option( 'wps_page_ids', Pages::g()->default_options );
		$page_id  = ! empty( $page_ids[ $pages[ $key ] ] ) ? (int) $page_ids[ $pages[ $key ] ] : 0;
		$url      = ( $page_id && 'publish' === get_post_status( $page_id ) ) ? get_permalink( $page_id ) : '';

		nocache_headers();
		wp_safe_redirect( $url ? $url : home_url( '/' ) );
		exit;
	}

	/**
	 * Sends guests from the my account page to the connection page, before any output
	 * (the account block cannot redirect once the theme has started printing the page).
	 */
	public function redirect_guest_from_my_account() {
		if ( is_user_logged_in() ) {
			return;
		}

		$page_ids      = get_option( 'wps_page_ids', Pages::g()->default_options );
		$account_id    = ! empty( $page_ids['my_account_id'] ) ? (int) $page_ids['my_account_id'] : 0;
		$connection_id = ! empty( $page_ids['connection_id'] ) ? (int) $page_ids['connection_id'] : 0;

		if ( ! $account_id || ! $connection_id || $account_id === $connection_id || ! is_page( $account_id ) ) {
			return;
		}

		if ( 'publish' !== get_post_status( $connection_id ) ) {
			return;
		}

		wp_safe_redirect( get_permalink( $connection_id ) );
		exit;
	}

	/**
	 * Saves the display mode (WPshop > Settings > Pages).
	 */
	public function callback_update_display_mode() {
		check_admin_referer( 'callback_update_display_mode' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die();
		}

		$mode   = ! empty( $_POST['display_mode'] ) ? sanitize_key( $_POST['display_mode'] ) : Display_Mode::CLASSIC;
		$report = Display_Mode::g()->set_mode( $mode );

		$message = Display_Mode::TEMPLATES === Display_Mode::g()->get_mode()
			? __( 'Display mode "New templates" enabled.', 'wpshop' )
			: __( 'Display mode "Classic" enabled: the WPshop pages are back to their default template.', 'wpshop' );

		$skipped = array();
		foreach ( $report as $key => $line ) {
			if ( in_array( $line['status'], array( 'custom', 'has_block' ), true ) ) {
				$skipped[] = get_the_title( $line['page_id'] );
			}
		}

		if ( ! empty( $skipped ) ) {
			/* translators: %s: list of page titles. */
			$message .= ' ' . sprintf( __( 'Left untouched (other template or block already in the content): %s.', 'wpshop' ), implode( ', ', $skipped ) );
		}

		set_transient( 'updated_wpshop_option_' . get_current_user_id(), $message, 30 );

		wp_safe_redirect( admin_url( 'admin.php?page=wps-settings&tab=pages' ) );
		exit;
	}
}

new Display_Action();
