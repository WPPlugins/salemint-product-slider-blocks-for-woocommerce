<?php
/**
 * Render callbacks for Free's card elements.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider;

defined( 'ABSPATH' ) || exit;

/**
 * Card element render callbacks, registered in the card element registry
 * (spec 06). Each returns HTML, or an empty string to output nothing.
 */
class Card_Elements {

	/**
	 * Render the given elements of one card, in order.
	 *
	 * Each element is wrapped in `.salemint-ps__el--{id}` and passes
	 * through `salemint_product_slider_card_element_html`.
	 *
	 * @param string[]    $ids     Ordered element ids.
	 * @param \WC_Product $product Product.
	 * @param array       $config  Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function render( $ids, $product, $config ) {
		$registry = Registry::get( Registry::CARD_ELEMENTS );
		$html     = '';

		foreach ( (array) $ids as $id ) {
			if ( ! isset( $registry[ $id ]['render_callback'] ) || ! is_callable( $registry[ $id ]['render_callback'] ) ) {
				continue;
			}

			$element = (string) call_user_func( $registry[ $id ]['render_callback'], $product, $config );

			/**
			 * Filters the HTML of one card element.
			 *
			 * @param string      $element Element HTML.
			 * @param string      $id      Element id.
			 * @param \WC_Product $product Product.
			 * @param array       $config  Normalized config.
			 *
			 * @since 1.0.0
			 */
			$element = (string) apply_filters( 'salemint_product_slider_card_element_html', $element, $id, $product, $config );

			if ( '' === trim( $element ) ) {
				continue;
			}

			$html .= sprintf( '<div class="salemint-ps__el salemint-ps__el--%1$s">%2$s</div>', esc_attr( $id ), $element );
		}

		return $html;
	}

	/**
	 * Every element id in a card template's default order. Elements the
	 * template hides by default follow the element before them in the
	 * registry. The editor has the same rule (elementOrder()).
	 *
	 * @param string $card_template Card template id.
	 *
	 * @since 1.0.0
	 *
	 * @return string[]
	 */
	public static function template_order( $card_template ) {
		$template = Registry::find( Registry::CARD_TEMPLATES, $card_template );
		$order    = array_values( (array) ( $template['elements'] ?? array() ) );
		$previous = null;

		foreach ( array_keys( Registry::get( Registry::CARD_ELEMENTS ) ) as $id ) {
			if ( ! in_array( $id, $order, true ) ) {
				$position = array_search( $previous, $order, true );
				array_splice( $order, false === $position ? 0 : $position + 1, 0, array( $id ) );
			}

			$previous = $id;
		}

		return $order;
	}

	/**
	 * Visible element ids that belong to a zone, in the card template's
	 * order (spec 06 §4, spec 07).
	 *
	 * @param string $zone   `media` or `body`.
	 * @param array  $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string[]
	 */
	public static function zone_ids( $zone, $config ) {
		$registry = Registry::get( Registry::CARD_ELEMENTS );
		$ids      = array();

		foreach ( array_intersect( self::template_order( (string) ( $config['cardTemplate'] ?? '' ) ), (array) ( $config['elements'] ?? array() ) ) as $id ) {
			if ( isset( $registry[ $id ] ) && ( $registry[ $id ]['zone'] ?? 'body' ) === $zone ) {
				$ids[] = $id;
			}
		}

		/**
		 * Filters the ordered element ids rendered in a card zone. The
		 * editor preview has the same filter in JavaScript,
		 * `salemint.productSlider.cardElementOrder`.
		 *
		 * @param string[] $ids    Element ids.
		 * @param string   $zone   Zone id.
		 * @param array    $config Normalized config.
		 *
		 * @since 1.0.0
		 */
		return (array) apply_filters( 'salemint_product_slider_card_element_order', $ids, $zone, $config );
	}

	/**
	 * Featured image, linked. The link is a hidden duplicate of the title
	 * link, so each card is one tab stop (spec 14).
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $config  Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function image( $product, $config ) {
		$attributes = array(
			'class' => 'salemint-ps__image',
			'sizes' => self::image_sizes_attribute( $config ),
		) + self::loading_attributes( $config );

		/**
		 * Filters the attributes of a product card's image.
		 *
		 * @param array       $attributes Attribute name => value.
		 * @param \WC_Product $product    Product.
		 * @param array       $config     Normalized config, with `eagerImage`
		 *                                and `priorityImage`.
		 *
		 * @since 1.0.0
		 */
		$attributes = (array) apply_filters( 'salemint_product_slider_image_attributes', $attributes, $product, $config );

		return sprintf(
			'<a class="salemint-ps__image-link" href="%1$s" tabindex="-1" aria-hidden="true">%2$s</a>',
			esc_url( $product->get_permalink() ),
			self::natural_ratio( $product->get_image( $config['imageSize'], $attributes ), $config )
		);
	}

	/**
	 * With the "Auto" aspect ratio, sets the image's own ratio, from its
	 * `width` and `height` attributes, on the image as
	 * `--salemint-ps-image-ratio`. A bare `aspect-ratio: auto` would drop the
	 * ratio the browser takes from those attributes, and lazy images with
	 * `sizes="auto"` are size-contained, so they would take WordPress's
	 * 3000x1500 placeholder size instead of the loaded image's.
	 *
	 * @param string $html   Image markup.
	 * @param array  $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function natural_ratio( $html, $config ) {
		if ( 'auto' !== ( $config['imageAspectRatio'] ?? '' )
			|| ! preg_match( '/<img\b[^>]*\swidth=["\']?(\d+)/i', $html, $width )
			|| ! preg_match( '/<img\b[^>]*\sheight=["\']?(\d+)/i', $html, $height )
			|| ! (int) $width[1]
			|| ! (int) $height[1]
		) {
			return $html;
		}

		$property = '--salemint-ps-image-ratio:' . (int) $width[1] . ' / ' . (int) $height[1] . ';';

		if ( preg_match( '/<img\b[^>]*\sstyle=(["\'])/i', $html ) ) {
			return preg_replace( '/(<img\b[^>]*\sstyle=(["\']))/i', '${1}' . $property, $html, 1 );
		}

		return preg_replace( '/<img\b/i', '<img style="' . $property . '"', $html, 1 );
	}

	/**
	 * The `sizes` attribute of a card image: one column's share of the
	 * viewport at each breakpoint.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function image_sizes_attribute( $config ) {
		$breakpoints = Breakpoints::get();

		return sprintf(
			'(max-width: %4$dpx) %1$dvw, (max-width: %5$dpx) %2$dvw, %3$dvw',
			ceil( 100 / $config['columnsMobile'] ),
			ceil( 100 / $config['columnsTablet'] ),
			ceil( 100 / $config['columns'] ),
			$breakpoints['mobile'] - 1,
			$breakpoints['tablet'] - 1
		);
	}

	/**
	 * Loading attributes of a card image (spec 14). `fetchpriority` is always
	 * set on eager images, so WordPress doesn't raise another one on its own.
	 *
	 * @param array $config Normalized config, with `eagerImage` and
	 *                      `priorityImage`.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function loading_attributes( $config ) {
		if ( empty( $config['eagerImage'] ) && Config::lazy_load() ) {
			return array(
				'loading'  => 'lazy',
				'decoding' => 'async',
			);
		}

		return array(
			'loading'       => 'eager',
			'fetchpriority' => empty( $config['priorityImage'] ) ? 'auto' : 'high',
		);
	}

	/**
	 * WooCommerce's sale flash, or the discount with `saleBadgeFormat`
	 * `percent`.
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $config  Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function sale_badge( $product, $config ) {
		if ( ! $product->is_on_sale() ) {
			return '';
		}

		$text = 'percent' === $config['saleBadgeFormat'] ? self::sale_percent_text( $product ) : '';
		$text = '' !== $text ? $text : __( 'Sale!', 'salemint-product-slider-blocks-for-woocommerce' );
		$html = '<span class="onsale salemint-ps__badge">' . esc_html( $text ) . '</span>';

		// Core WooCommerce filter, so theme customizations of the flash apply.
		return (string) apply_filters( 'woocommerce_sale_flash', $html, get_post( $product->get_id() ), $product ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	}

	/**
	 * The discount as text: "-20%", or "Up to -30%" for variable products,
	 * whose variations can have different discounts.
	 *
	 * @param \WC_Product $product Product.
	 *
	 * @since 1.0.0
	 *
	 * @return string Empty when there is no single price to compare.
	 */
	public static function sale_percent_text( $product ) {
		if ( ! $product->is_on_sale() ) {
			return '';
		}

		$variable = $product->is_type( 'variable' );
		$prices   = $variable ? $product->get_variation_prices() : array(
			'regular_price' => array( $product->get_regular_price() ),
			'price'         => array( $product->get_price() ),
		);
		$percent  = 0;

		foreach ( $prices['regular_price'] as $key => $regular ) {
			$price = $prices['price'][ $key ] ?? '';

			if ( (float) $regular > 0 && is_numeric( $price ) ) {
				$percent = max( $percent, (int) round( 100 * ( (float) $regular - (float) $price ) / (float) $regular ) );
			}
		}

		if ( $percent < 1 ) {
			return '';
		}

		return $variable
			/* translators: %d: largest discount in percent. */
			? sprintf( __( 'Up to -%d%%', 'salemint-product-slider-blocks-for-woocommerce' ), $percent )
			/* translators: %d: discount in percent. */
			: sprintf( __( '-%d%%', 'salemint-product-slider-blocks-for-woocommerce' ), $percent );
	}

	/**
	 * Primary category name.
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $config  Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function category( $product, $config ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Registry callback signature.
		$name = self::category_name( $product );

		return '' !== $name ? '<span class="salemint-ps__category">' . esc_html( $name ) . '</span>' : '';
	}

	/**
	 * Name of the product's primary category: the one chosen in Yoast SEO
	 * or Rank Math, else the first.
	 *
	 * @param \WC_Product $product Product.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function category_name( $product ) {
		$terms = get_the_terms( $product->get_id(), 'product_cat' );

		if ( ! is_array( $terms ) || ! $terms ) {
			return '';
		}

		$names = wp_list_pluck( $terms, 'name', 'term_id' );

		foreach ( array( '_yoast_wpseo_primary_product_cat', 'rank_math_primary_product_cat' ) as $key ) {
			$primary = (int) get_post_meta( $product->get_id(), $key, true );

			if ( isset( $names[ $primary ] ) ) {
				return (string) $names[ $primary ];
			}
		}

		return (string) reset( $names );
	}

	/**
	 * Product name, linked.
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $config  Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function title( $product, $config ) {
		$tag = in_array( $config['titleTag'] ?? 'h3', array( 'h2', 'h3', 'h4', 'h5', 'h6', 'p' ), true ) ? $config['titleTag'] : 'h3';

		return sprintf(
			'<%1$s class="salemint-ps__title"><a href="%2$s">%3$s</a></%1$s>',
			$tag,
			esc_url( $product->get_permalink() ),
			esc_html( $product->get_name() )
		);
	}

	/**
	 * Star rating; nothing when the product has no reviews.
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $config  Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function rating( $product, $config ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Registry callback signature.
		if ( ! $product->get_rating_count() ) {
			return '';
		}

		return wc_get_rating_html( $product->get_average_rating(), $product->get_rating_count() );
	}

	/**
	 * Price HTML.
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $config  Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function price( $product, $config ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Registry callback signature.
		$price = $product->get_price_html();

		return $price ? '<span class="price">' . $price . '</span>' : '';
	}

	/**
	 * Short description, without tags, trimmed.
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $config  Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function excerpt( $product, $config ) {
		$text = self::excerpt_text( $product, $config );

		return '' !== $text ? '<p class="salemint-ps__excerpt">' . esc_html( $text ) . '</p>' : '';
	}

	/**
	 * The trimmed short description.
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $config  Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function excerpt_text( $product, $config ) {
		/**
		 * Filters the number of words in the card's short description.
		 *
		 * @param int         $words   Number of words.
		 * @param \WC_Product $product Product.
		 * @param array       $config  Normalized config.
		 *
		 * @since 1.0.0
		 */
		$words = (int) apply_filters( 'salemint_product_slider_excerpt_length', 20, $product, $config );

		return wp_trim_words( strip_shortcodes( $product->get_short_description() ), max( 1, $words ), '…' );
	}

	/**
	 * Stock status.
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $config  Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function stock_status( $product, $config ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Registry callback signature.
		$stock = self::stock( $product );

		return sprintf( '<span class="salemint-ps__stock salemint-ps__stock--%1$s">%2$s</span>', esc_attr( $stock['status'] ), esc_html( $stock['text'] ) );
	}

	/**
	 * Stock status and its text. The quantity shows only when it is low,
	 * and never when the store hides quantities (WooCommerce > Settings >
	 * Products > Inventory > Stock display format).
	 *
	 * @param \WC_Product $product Product.
	 *
	 * @since 1.0.0
	 *
	 * @return array `status` (in-stock, low-stock, out-of-stock, on-backorder) and `text`.
	 */
	public static function stock( $product ) {
		if ( ! $product->is_in_stock() ) {
			return array(
				'status' => 'out-of-stock',
				'text'   => __( 'Out of stock', 'salemint-product-slider-blocks-for-woocommerce' ),
			);
		}

		if ( $product->is_on_backorder( 1 ) ) {
			return array(
				'status' => 'on-backorder',
				'text'   => __( 'On backorder', 'salemint-product-slider-blocks-for-woocommerce' ),
			);
		}

		if ( $product->managing_stock() && 'no_amount' !== get_option( 'woocommerce_stock_format' ) ) {
			$quantity = $product->get_stock_quantity();

			if ( $quantity > 0 && $quantity <= wc_get_low_stock_amount( $product ) ) {
				return array(
					'status' => 'low-stock',
					/* translators: %s: number of items left in stock. */
					'text'   => sprintf( __( 'Only %s left', 'salemint-product-slider-blocks-for-woocommerce' ), wc_format_stock_quantity_for_display( $quantity, $product ) ),
				);
			}
		}

		return array(
			'status' => 'in-stock',
			'text'   => __( 'In stock', 'salemint-product-slider-blocks-for-woocommerce' ),
		);
	}

	/**
	 * Whether the card's button puts the product straight in the cart: a
	 * simple product (or a type based on it) that can be bought now.
	 *
	 * @param \WC_Product $product Product.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function adds_to_cart( $product ) {
		return $product->supports( 'ajax_add_to_cart' ) && $product->is_purchasable() && $product->is_in_stock();
	}

	/**
	 * Text and accessible name of the card's button: WooCommerce's own,
	 * except that an out-of-stock variable product has no options to select.
	 *
	 * @param \WC_Product $product Product.
	 *
	 * @since 1.0.0
	 *
	 * @return array `text` and `label`.
	 */
	public static function button_text( $product ) {
		if ( $product->is_type( 'variable' ) && ! $product->is_in_stock() ) {
			return array(
				'text'  => __( 'Read more', 'salemint-product-slider-blocks-for-woocommerce' ),
				/* translators: %s: product name. */
				'label' => sprintf( __( 'Read more about “%s”', 'salemint-product-slider-blocks-for-woocommerce' ), wp_strip_all_tags( $product->get_name() ) ),
			);
		}

		return array(
			'text'  => $product->add_to_cart_text(),
			'label' => wp_strip_all_tags( $product->add_to_cart_description() ),
		);
	}

	/**
	 * URL of the card's button.
	 *
	 * @param \WC_Product $product Product.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private static function button_url( $product ) {
		$url = $product->add_to_cart_url();

		if ( $product->is_type( 'external' ) || false === strpos( $url, 'add-to-cart=' ) ) {
			return $url;
		}

		// Types that need choices first (bundles, add-ons) go to the product.
		if ( ! $product->supports( 'ajax_add_to_cart' ) ) {
			return $product->get_permalink();
		}

		// WooCommerce builds the link on the current URL, which in a REST
		// response (grid pages) is the REST route.
		return wp_is_serving_rest_request() ? add_query_arg( 'add-to-cart', $product->get_id(), $product->get_permalink() ) : $url;
	}

	/**
	 * Add to cart / Select options / Read more link. A plain link to
	 * WooCommerce's own add-to-cart URL, so it works without JavaScript and
	 * with "Redirect to the cart page". The view module adds the product
	 * through the Store API when the link has the `--ajax` class.
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $config  Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function add_to_cart( $product, $config ) {
		$class  = 'salemint-ps__button button wp-element-button';
		$data   = '';
		$button = self::button_text( $product );
		$text   = $button['text'];
		$label  = $button['label'];

		if ( self::adds_to_cart( $product ) ) {
			// WooCommerce's class, which themes style.
			$class .= ' add_to_cart_button';

			if ( '' !== $config['addToCartText'] ) {
				$text = $config['addToCartText'];
				/* translators: 1: button text, 2: product name. */
				$label = sprintf( __( '%1$s: “%2$s”', 'salemint-product-slider-blocks-for-woocommerce' ), $text, wp_strip_all_tags( $product->get_name() ) );
			}

			if ( $config['ajaxAddToCart'] && 'yes' !== get_option( 'woocommerce_cart_redirect_after_add' ) ) {
				$class .= ' salemint-ps__button--ajax';
				/* translators: %s: product name. */
				$data = sprintf( ' data-added-label="%s"', esc_attr( sprintf( __( 'Added: “%s”', 'salemint-product-slider-blocks-for-woocommerce' ), wp_strip_all_tags( $product->get_name() ) ) ) );
			}
		}

		return sprintf(
			'<a class="%1$s" href="%2$s" rel="%3$s" data-product_id="%4$d" aria-label="%5$s"%6$s>%7$s</a>',
			esc_attr( $class ),
			esc_url( self::button_url( $product ) ),
			esc_attr( $product->is_type( 'external' ) ? 'nofollow noopener' : 'nofollow' ),
			absint( $product->get_id() ),
			esc_attr( $label ),
			$data,
			esc_html( $text )
		);
	}
}
