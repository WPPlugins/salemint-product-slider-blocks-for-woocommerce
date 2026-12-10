<?php
/**
 * Quick View (spec 11).
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider;

defined( 'ABSPATH' ) || exit;

/**
 * The Quick View settings, the card button, the one shared dialog printed in
 * the footer and the modal content served by the REST route.
 */
class Quick_View {

	/**
	 * Prefix of the Quick View options.
	 *
	 * @since 1.0.0
	 */
	const OPTION_PREFIX = 'salemint_product_slider_quick_view_';

	/**
	 * Product types whose WooCommerce add-to-cart form works in the modal.
	 *
	 * @since 1.0.0
	 */
	const INLINE_TYPES = array( 'simple', 'variable', 'subscription', 'variable-subscription' );

	/**
	 * Class and function name prefixes of add-on and booking plugins whose
	 * fields need the product page's own scripts.
	 *
	 * @since 1.0.0
	 */
	const ADDON_PREFIXES = array( 'WC_Product_Addons', 'Product_Addon', 'WC_Booking', 'WC_Bookings', 'YITH_WAPO', 'THEMECOMPLETE_', 'THEMEHIGH_', 'THWEPO', 'PPOM', 'SW_WAPF', 'WCPA' );

	/**
	 * Default of every option.
	 *
	 * @since 1.0.0
	 *
	 * @return array Option name without the prefix => default.
	 */
	public static function defaults() {
		return array(
			'enabled'          => true,
			'label'            => __( 'Quick view', 'salemint-product-slider-blocks-for-woocommerce' ),
			'position'         => 'image-hover',
			'show_gallery'     => true,
			'show_description' => true,
			'show_sku'         => false,
			'show_categories'  => false,
			'show_meta_link'   => true,
		);
	}

	/**
	 * Button positions.
	 *
	 * @since 1.0.0
	 *
	 * @return array Value => label.
	 */
	public static function positions() {
		return array(
			'image-hover' => __( 'Over the image, on hover', 'salemint-product-slider-blocks-for-woocommerce' ),
			'below-price' => __( 'Under the price', 'salemint-product-slider-blocks-for-woocommerce' ),
			'icon-only'   => __( 'Eye icon on the image', 'salemint-product-slider-blocks-for-woocommerce' ),
		);
	}

	/**
	 * Read one option with its type: booleans are stored as `yes` / `no`, an
	 * empty label or unknown position takes the default.
	 *
	 * @param string $name Option name without the prefix.
	 *
	 * @since 1.0.0
	 *
	 * @return bool|string
	 */
	public static function option( $name ) {
		$defaults = self::defaults();
		$value    = get_option( self::OPTION_PREFIX . $name, $defaults[ $name ] );

		if ( is_bool( $defaults[ $name ] ) ) {
			return is_bool( $value ) ? $value : 'yes' === $value;
		}

		$value = trim( (string) $value );

		if ( 'position' === $name ) {
			return array_key_exists( $value, self::positions() ) ? $value : $defaults[ $name ];
		}

		return '' !== $value ? $value : $defaults[ $name ];
	}

	/**
	 * Whether Quick View is on for the store.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		return (bool) self::option( 'enabled' );
	}

	/**
	 * One card zone with the Quick View button in its configured place.
	 *
	 * The image positions need an image to sit on: without one the button
	 * goes to the end of the body.
	 *
	 * @param string      $zone    `media` or `body`.
	 * @param array       $ids     Ordered element ids of the zone.
	 * @param \WC_Product $product Product.
	 * @param array       $config  Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function zone_html( $zone, $ids, $product, $config ) {
		if ( empty( $config['quickView'] ) || ! in_array( $zone, array( 'media', 'body' ), true ) || ! $product->is_visible() ) {
			return Card_Elements::render( $ids, $product, $config );
		}

		$position = self::option( 'position' );
		$media    = 'media' === $zone ? $ids : Card_Elements::zone_ids( 'media', $config );
		$on_image = 'below-price' !== $position && in_array( 'image', $media, true );

		if ( 'media' === $zone ) {
			return Card_Elements::render( $ids, $product, $config ) . ( $on_image ? self::button( $product, $position ) : '' );
		}

		if ( $on_image ) {
			return Card_Elements::render( $ids, $product, $config );
		}

		$price = array_search( 'price', $ids, true );
		$split = false === $price ? count( $ids ) : $price + 1;

		return Card_Elements::render( array_slice( $ids, 0, $split ), $product, $config )
			. '<div class="salemint-ps__el salemint-ps__el--quick-view">' . self::button( $product, 'below-price' ) . '</div>'
			. Card_Elements::render( array_slice( $ids, $split ), $product, $config );
	}

	/**
	 * The card's button. It stays `hidden` until the view module is ready, so
	 * without JavaScript customers just use the card's links.
	 *
	 * @param \WC_Product $product  Product.
	 * @param string      $position Button position.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function button( $product, $position ) {
		$label = self::option( 'label' );
		$icon  = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M2 12s3.5-6.5 10-6.5S22 12 22 12s-3.5 6.5-10 6.5S2 12 2 12z" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="3" fill="currentColor"/></svg>';
		$class = 'salemint-ps__quick-view salemint-ps__quick-view--' . $position;

		if ( 'icon-only' !== $position ) {
			$class .= ' button wp-element-button';
		}

		return sprintf(
			'<button type="button" class="%1$s" data-product-id="%2$d" data-product-url="%3$s" aria-haspopup="dialog" aria-label="%4$s" hidden>%5$s</button>',
			esc_attr( $class ),
			absint( $product->get_id() ),
			esc_url( $product->get_permalink() ),
			/* translators: 1: button label, 2: product name. */
			esc_attr( sprintf( __( '%1$s: “%2$s”', 'salemint-product-slider-blocks-for-woocommerce' ), $label, wp_strip_all_tags( $product->get_name() ) ) ),
			'icon-only' === $position ? $icon : esc_html( $label )
		);
	}

	/**
	 * Print the shared dialog once at the end of the page.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function require_dialog() {
		if ( false === has_action( 'wp_footer', array( __CLASS__, 'print_dialog' ) ) ) {
			add_action( 'wp_footer', array( __CLASS__, 'print_dialog' ), 50 );
		}
	}

	/**
	 * The empty dialog every slider on the page shares. Its data attribute
	 * lists what the view module loads for a variable product's form.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function print_dialog() {
		$data = array(
			'scripts'         => self::script_list( 'wc-add-to-cart-variation' ),
			// The parameters WooCommerce localizes for its variation script,
			// which only happens on pages that enqueue it.
			'variationParams' => array(
				'wc_ajax_url'                      => \WC_AJAX::get_endpoint( '%%endpoint%%' ),
				'i18n_no_matching_variations_text' => __( 'Sorry, no products matched your selection. Please choose a different combination.', 'salemint-product-slider-blocks-for-woocommerce' ),
				'i18n_make_a_selection_text'       => __( 'Please select some product options before adding this product to your cart.', 'salemint-product-slider-blocks-for-woocommerce' ),
				'i18n_unavailable_text'            => __( 'Sorry, this product is unavailable. Please choose a different combination.', 'salemint-product-slider-blocks-for-woocommerce' ),
				'i18n_reset_alert_text'            => __( 'Your selection has been reset. Please select some product options before adding this product to your cart.', 'salemint-product-slider-blocks-for-woocommerce' ),
			),
		);

		printf(
			'<dialog id="salemint-ps-quick-view" class="salemint-ps-qv" data-quick-view="%1$s"><div class="salemint-ps-qv__panel"><button type="button" class="salemint-ps-qv__close" aria-label="%2$s">&times;</button><div class="salemint-ps-qv__content"></div></div></dialog>',
			esc_attr( wp_json_encode( $data ) ),
			esc_attr__( 'Close', 'salemint-product-slider-blocks-for-woocommerce' )
		);
	}

	/**
	 * A registered script and its dependencies, in load order, so the view
	 * module can add them when they are first needed.
	 *
	 * @param string $handle Script handle.
	 *
	 * @since 1.0.0
	 *
	 * @return array Items with `handle`, `src`, `before` and `after`.
	 */
	private static function script_list( $handle ) {
		$collected = array();

		self::add_script( $handle, wp_scripts(), $collected );

		return array_values( $collected );
	}

	/**
	 * Add one script after its dependencies.
	 *
	 * @param string      $handle  Script handle.
	 * @param \WP_Scripts $scripts Script registry.
	 * @param array       $collected    Collected scripts, keyed by handle.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private static function add_script( $handle, $scripts, array &$collected ) {
		$script = $scripts->registered[ $handle ] ?? null;

		if ( ! $script || isset( $collected[ $handle ] ) ) {
			return;
		}

		foreach ( $script->deps as $dependency ) {
			self::add_script( $dependency, $scripts, $collected );
		}

		$src = (string) $script->src;

		if ( '' !== $src ) {
			if ( ! preg_match( '#^(https?:)?//#', $src ) ) {
				$src = $scripts->base_url . $src;
			}

			$src = add_query_arg( 'ver', $script->ver ? $script->ver : $scripts->default_version, $src );
			$src = (string) apply_filters( 'script_loader_src', $src, $handle ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter, so CDN rewrites apply.
		}

		$before = array_merge( array( $scripts->get_data( $handle, 'data' ) ), (array) $scripts->get_data( $handle, 'before' ) );

		$collected[ $handle ] = array(
			'handle' => $handle,
			'src'    => $src,
			'before' => implode( "\n", array_filter( $before, 'is_string' ) ),
			'after'  => implode( "\n", array_filter( (array) $scripts->get_data( $handle, 'after' ), 'is_string' ) ),
		);
	}

	/**
	 * Whether the product can be added to the cart inside the modal. Grouped
	 * and external products never are.
	 *
	 * @param \WC_Product $product Product.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function supports_inline_cart( $product ) {
		if ( in_array( $product->get_type(), array( 'grouped', 'external' ), true ) ) {
			return false;
		}

		$supports = in_array( $product->get_type(), self::INLINE_TYPES, true ) && ! self::has_addon_fields();

		/**
		 * Filters whether the modal shows the add-to-cart form. False shows a
		 * "Choose options" link to the product page instead.
		 *
		 * @param bool        $supports Whether the form can be shown.
		 * @param \WC_Product $product  Product.
		 *
		 * @since 1.0.0
		 */
		return (bool) apply_filters( 'salemint_product_slider_quick_view_supports_inline_cart', $supports, $product );
	}

	/**
	 * Whether a known add-on plugin prints fields before the add-to-cart
	 * button.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	private static function has_addon_fields() {
		global $wp_filter;

		$hook = $wp_filter['woocommerce_before_add_to_cart_button'] ?? null;

		if ( ! has_action( 'woocommerce_before_add_to_cart_button' ) || empty( $hook->callbacks ) ) {
			return false;
		}

		foreach ( $hook->callbacks as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$function = $callback['function'];

				if ( is_array( $function ) ) {
					$function = is_object( $function[0] ) ? get_class( $function[0] ) : $function[0];
				} elseif ( is_object( $function ) ) {
					$function = get_class( $function );
				}

				foreach ( self::ADDON_PREFIXES as $prefix ) {
					if ( 0 === stripos( ltrim( (string) $function, '\\' ), $prefix ) ) {
						return true;
					}
				}
			}
		}

		return false;
	}

	/**
	 * The link shown in place of the form.
	 *
	 * @param \WC_Product $product Product.
	 *
	 * @since 1.0.0
	 *
	 * @return array `url`, `text` and `external` (bool).
	 */
	private static function product_link( $product ) {
		$link = array(
			'url'      => $product->get_permalink(),
			'text'     => __( 'Choose options', 'salemint-product-slider-blocks-for-woocommerce' ),
			'external' => false,
		);

		if ( $product->is_type( 'grouped' ) ) {
			$link['text'] = __( 'View product', 'salemint-product-slider-blocks-for-woocommerce' );
		} elseif ( $product->is_type( 'external' ) ) {
			$url  = (string) $product->get_product_url();
			$text = (string) $product->single_add_to_cart_text();

			$link = array(
				'url'      => '' !== $url ? $url : $link['url'],
				'text'     => '' !== $text ? $text : __( 'View product', 'salemint-product-slider-blocks-for-woocommerce' ),
				'external' => '' !== $url,
			);
		}

		return $link;
	}

	/**
	 * The modal content of one product, from templates/quick-view.php.
	 *
	 * @param \WC_Product $product Product.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function render( $product ) {
		// WooCommerce loads these for page views, not for REST requests.
		if ( ! function_exists( 'woocommerce_template_single_add_to_cart' ) ) {
			WC()->frontend_includes();
			WC()->include_template_functions();
		}

		// WooCommerce's form templates read the global product and post.
		$previous_product = $GLOBALS['product'] ?? null;
		$previous_post    = $GLOBALS['post'] ?? null;
		$post             = get_post( $product->get_id() );

		$GLOBALS['product'] = $product; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- WooCommerce's global, restored below.

		if ( $post ) {
			$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored below.
			setup_postdata( $post );
		}

		$images = array_filter( array( (int) $product->get_image_id() ) );

		if ( self::option( 'show_gallery' ) ) {
			$images = array_values( array_unique( array_filter( array_merge( $images, array_map( 'intval', $product->get_gallery_image_ids() ) ) ) ) );
		}

		$inline = self::supports_inline_cart( $product );

		$html = salemint_product_slider_get_template_html(
			'quick-view.php',
			array(
				'product' => $product,
				'images'  => $images,
				'inline'  => $inline,
				'link'    => $inline ? null : self::product_link( $product ),
				'show'    => array(
					'gallery'     => self::option( 'show_gallery' ),
					'description' => self::option( 'show_description' ),
					'sku'         => self::option( 'show_sku' ),
					'categories'  => self::option( 'show_categories' ),
					'meta_link'   => self::option( 'show_meta_link' ),
				),
			)
		);

		$GLOBALS['product'] = $previous_product; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Restores the value.
		$GLOBALS['post']    = $previous_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restores the value.

		/**
		 * Filters the Quick View modal markup.
		 *
		 * @param string      $html    Markup.
		 * @param \WC_Product $product Product.
		 *
		 * @since 1.0.0
		 */
		return (string) apply_filters( 'salemint_product_slider_quick_view_html', $html, $product );
	}
}
