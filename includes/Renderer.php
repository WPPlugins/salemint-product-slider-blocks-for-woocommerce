<?php
/**
 * The single front-end renderer.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider;

defined( 'ABSPATH' ) || exit;

/**
 * The only producer of slider markup (spec 00, "One rendering path"). The
 * block's render.php, the shortcode, REST HTML responses and Pro all call
 * render() with a config from Config::normalize().
 */
class Renderer {

	/**
	 * Card style attributes (spec 07) and the custom property each one sets
	 * on the slider root. preview.js has the same list.
	 *
	 * @since 1.0.0
	 */
	const CARD_PROPERTIES = array(
		'cardBackground'      => '--salemint-ps-card-bg',
		'cardBorderRadius'    => '--salemint-ps-card-radius',
		'cardPadding'         => '--salemint-ps-card-padding',
		'buttonBackground'    => '--salemint-ps-button-bg',
		'buttonColor'         => '--salemint-ps-button-color',
		'priceColor'          => '--salemint-ps-price-color',
		'saleBadgeBackground' => '--salemint-ps-badge-bg',
	);

	/**
	 * Navigation color attributes (spec 09) and the custom property each one
	 * sets on the slider root. preview.js has the same list.
	 *
	 * @since 1.0.0
	 */
	const NAVIGATION_COLORS = array(
		'arrowsColor'           => '--salemint-ps-arrow-color',
		'arrowsBackground'      => '--salemint-ps-arrow-bg',
		'arrowsHoverColor'      => '--salemint-ps-arrow-hover-color',
		'arrowsHoverBackground' => '--salemint-ps-arrow-hover-bg',
		'dotsColor'             => '--salemint-ps-dot-color',
		'dotsActiveColor'       => '--salemint-ps-dot-active-color',
	);

	/**
	 * Behavior attributes (spec 08) the view module reads from a carousel's
	 * context.
	 *
	 * @since 1.0.0
	 */
	const BEHAVIOR = array( 'autoplay', 'autoplayDelay', 'pauseOnHover', 'speed', 'loop', 'slidesToScroll', 'centerMode', 'freeMode', 'draggable', 'mouseWheel', 'adaptiveHeight', 'effect' );

	/**
	 * Sliders rendered in this request, for unique DOM ids.
	 *
	 * @var int
	 *
	 * @since 1.0.0
	 */
	private static $instances = 0;

	/**
	 * Whether the critical CSS was printed in this request.
	 *
	 * @var bool
	 *
	 * @since 1.0.0
	 */
	private static $critical_printed = false;

	/**
	 * Whether a missing card template was logged in this request.
	 *
	 * @var bool
	 *
	 * @since 1.0.0
	 */
	private static $template_logged = false;

	/**
	 * Render a slider.
	 *
	 * Returns an empty string when there are no products and no
	 * `emptyMessage`, so an empty slider leaves no wrapper or gap.
	 *
	 * @param array $config  Normalized config (Config::normalize()).
	 * @param array $context Optional render context: `page` (int) renders
	 *                       that page of a paginated layout instead of the
	 *                       page in the URL, and `seed` (int) the random
	 *                       order seed instead of the URL's (REST requests),
	 *                       and `tab` (int) the filter tab instead of the
	 *                       URL's.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function render( array $config, array $context = array() ) {
		$buffers = ob_get_level();

		try {
			return self::markup( $config, $context );
		} catch ( \Throwable $error ) {
			// A template that threw left its output buffer open.
			while ( ob_get_level() > $buffers ) {
				ob_end_clean();
			}

			return self::failed( $error );
		}
	}

	/**
	 * Log a slider that couldn't render. It outputs nothing, so the rest of
	 * the page is fine; with WP_DEBUG, store managers see why (spec 15 §6).
	 *
	 * @param \Throwable $error Error.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private static function failed( $error ) {
		wc_get_logger()->error(
			sprintf( 'A slider failed to render: %1$s in %2$s:%3$d', $error->getMessage(), $error->getFile(), $error->getLine() ),
			array( 'source' => 'salemint-product-slider' )
		);

		if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG || ! current_user_can( 'manage_woocommerce' ) ) {
			return '';
		}

		/* translators: %s: error message. */
		return '<p class="salemint-ps-render-error">' . esc_html( sprintf( __( 'This slider could not be shown: %s', 'salemint-product-slider-blocks-for-woocommerce' ), $error->getMessage() ) ) . '</p>';
	}

	/**
	 * Build a slider's markup.
	 *
	 * @param array $config  Normalized config.
	 * @param array $context Render context, as for render().
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private static function markup( array $config, array $context ) {
		$input = $config;

		/**
		 * Filters the normalized config before the query runs.
		 *
		 * @param array $config Normalized config.
		 *
		 * @since 1.0.0
		 */
		$config = (array) apply_filters( 'salemint_product_slider_config', $config );

		/**
		 * Short-circuits rendering before the query runs. Return a string
		 * (an empty one outputs nothing, not even the block wrapper) to
		 * use it as the slider's markup; null renders as usual. The markup
		 * filter and asset loading are skipped too.
		 *
		 * @param string|null $html    Null to render.
		 * @param array       $config  Normalized config, after the config
		 *                             filter.
		 * @param array       $context Render context, as for render().
		 *
		 * @since 1.0.0
		 */
		$pre = apply_filters( 'salemint_product_slider_pre_render', null, $config, $context );

		if ( null !== $pre ) {
			return (string) $pre;
		}

		$config = Multilingual::map_config( $config );

		$layout = Registry::find( Registry::LAYOUTS, $config['layout'] ?? '' );

		if ( Config::CATEGORY === ( $config['type'] ?? '' ) ) {
			return self::finish( self::render_categories( $config, $layout, $input ), $config, array() );
		}

		$paginated = Pagination::is_active( $config, $layout );
		$tabs      = Tabs::state( $config, $layout, $context['tab'] ?? null );
		$query     = $tabs ? Tabs::query_config( $config, $tabs['active'] ) : $config;

		if ( $paginated ) {
			$page = isset( $context['page'] ) ? (int) $context['page'] : Pagination::requested_page( $config );

			// Random order keeps one seed across pages, so no product
			// shows on two pages (spec 05 §5).
			$seed = 0;
			if ( Query_Controls::is_random( $config ) ) {
				$seed = Query_Controls::sanitize_seed( $context['seed'] ?? 0 );
				$seed = $seed ? $seed : Pagination::requested_seed( $config );
				$seed = $seed ? $seed : Query_Controls::new_seed();
			}

			$result         = Query_Builder::paged( $query, $page, $seed );
			$result['seed'] = $seed;
		} else {
			$result = Query_Builder::query( $query );
		}

		$products = Query_Builder::products( $result['ids'] );
		// A tabbed slider keeps its tabs when one of them is empty.
		$html = $products || $tabs ? self::render_slider( $config, $layout, self::product_cards( $products, $config ), $products, $paginated ? $result : null, $input, $tabs ) : self::render_empty( $config );

		return self::finish( $html, $config, $products );
	}

	/**
	 * Filter the markup and load the assets when there is any.
	 *
	 * @param string        $html     Markup; empty when nothing renders.
	 * @param array         $config   Normalized config.
	 * @param \WC_Product[] $products Products shown.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private static function finish( $html, $config, $products ) {
		/**
		 * Filters the final slider markup.
		 *
		 * @param string        $html     Markup; empty when nothing renders.
		 * @param array         $config   Normalized config.
		 * @param \WC_Product[] $products Products shown; empty for a
		 *                                category slider.
		 *
		 * @since 1.0.0
		 */
		$html = (string) apply_filters( 'salemint_product_slider_html', $html, $config, $products );

		if ( '' !== $html ) {
			Assets::enqueue_frontend();
			$html = self::critical_css() . $html;
		}

		return $html;
	}

	/**
	 * Cards of a product slider.
	 *
	 * @param \WC_Product[] $products Products.
	 * @param array         $config   Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string[]
	 */
	private static function product_cards( $products, $config ) {
		$cards = array();
		$above = self::is_above_fold();
		$eager = self::eager_images( $config, $above );

		foreach ( $products as $index => $product ) {
			$cards[] = self::render_card( $product, self::image_flags( $index, $eager, $above ) + $config );
		}

		return $cards;
	}

	/**
	 * Whether the slider about to render is likely above the fold: the first
	 * one in the request, on a page whose content starts with a slider
	 * (spec 14 §4).
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	private static function is_above_fold() {
		if ( self::$instances > 0 || ! is_singular() ) {
			return false;
		}

		$post = get_post( get_queried_object_id() );

		return $post && self::starts_with_slider( parse_blocks( (string) $post->post_content ) );
	}

	/**
	 * Whether the first block of some content is a slider block or
	 * shortcode. Wrappers such as Group and Columns are looked into.
	 *
	 * @param array $blocks Parsed blocks.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	private static function starts_with_slider( $blocks ) {
		foreach ( $blocks as $block ) {
			$name = (string) $block['blockName'];

			// Line breaks between blocks.
			if ( '' === $name && '' === trim( $block['innerHTML'] ) ) {
				continue;
			}

			if ( in_array( $name, array( Blocks::PRODUCT_SLIDER, Blocks::CATEGORY_SLIDER ), true ) ) {
				return true;
			}

			if ( ! empty( $block['innerBlocks'] ) ) {
				return self::starts_with_slider( $block['innerBlocks'] );
			}

			// Classic content, and the Shortcode block.
			$text = ltrim( wp_strip_all_tags( $block['innerHTML'] ) );

			return 0 === strpos( $text, '[' . Frontend\Shortcode::TAG )
				|| 0 === strpos( $text, '[' . Frontend\Category_Shortcode::TAG );
		}

		return false;
	}

	/**
	 * Number of images a slider loads eagerly: one row of the desktop layout
	 * above the fold, none elsewhere.
	 *
	 * @param array $config     Normalized config.
	 * @param bool  $above_fold Whether the slider is likely above the fold.
	 *
	 * @since 1.0.0
	 *
	 * @return int
	 */
	private static function eager_images( $config, $above_fold ) {
		/**
		 * Filters the number of images a slider loads eagerly.
		 *
		 * @param int   $count      Desktop columns above the fold, else 0.
		 * @param array $config     Normalized config.
		 * @param bool  $above_fold Whether the slider is likely above the fold.
		 *
		 * @since 1.0.0
		 */
		return max( 0, (int) apply_filters( 'salemint_product_slider_eager_images', $above_fold ? (int) $config['columns'] : 0, $config, $above_fold ) );
	}

	/**
	 * How one card's image loads.
	 *
	 * @param int  $index      Position of the card.
	 * @param int  $eager      Number of eager images.
	 * @param bool $above_fold Whether the slider is likely above the fold.
	 *
	 * @since 1.0.0
	 *
	 * @return array `eagerImage` and `priorityImage`.
	 */
	private static function image_flags( $index, $eager, $above_fold ) {
		return array(
			'eagerImage'    => $index < $eager,
			'priorityImage' => $above_fold && 0 === $index && $eager > 0,
		);
	}

	/**
	 * Markup of a category slider (spec 13). No categories renders nothing.
	 *
	 * @param array $config Normalized category config.
	 * @param array $layout Layout registry item.
	 * @param array $input  Config before the config filter.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private static function render_categories( $config, $layout, $input ) {
		$cards = array();
		$above = self::is_above_fold();
		$eager = self::eager_images( $config, $above );

		foreach ( Categories::query( $config ) as $index => $term ) {
			$cards[] = Categories::card( $term, self::image_flags( $index, $eager, $above ) + $config );
		}

		return $cards ? self::render_slider( $config, $layout, $cards, array(), null, $input, null ) : '';
	}

	/**
	 * Markup for a slider with cards.
	 *
	 * @param array         $config   Normalized config.
	 * @param array         $layout   Layout registry item.
	 * @param string[]      $cards    Rendered card markup.
	 * @param \WC_Product[] $products Products; empty for a category slider.
	 * @param array|null    $paging   Query_Builder::paged() result for a
	 *                                paginated layout, else null.
	 * @param array         $input    Config before the config filter, sent
	 *                                back by page and tab requests.
	 * @param array|null    $tabs     Tabs::state() result, or null.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private static function render_slider( $config, $layout, $cards, $products, $paging, $input, $tabs ) {
		$is_slider  = ! empty( $layout['isSlider'] );
		$is_ticker  = 'ticker' === $layout['id'];
		$slides     = self::slide_count( $layout, $config, count( $cards ) );
		$attributes = self::root_attributes( $config, $layout );
		$navigation = array_fill_keys( Navigation::SLOTS, '' );
		$context    = array(
			'layout' => $layout['id'],
			'total'  => $slides,
		);

		if ( $is_slider ) {
			$attributes['aria-roledescription'] = __( 'carousel', 'salemint-product-slider-blocks-for-woocommerce' );
		}

		if ( 'center' === $config['alignItems'] ) {
			$attributes['class'] .= ' salemint-ps--align-center';
		}

		// Rendered when some breakpoint shows fewer products than there are.
		// Another tab may have more, so a tabbed carousel always has it and
		// the view module hides it when everything fits.
		$show_navigation = $is_slider && ! $is_ticker && ( $tabs || $slides > min( $config['columns'], $config['columnsTablet'], $config['columnsMobile'] ) );

		if ( $is_slider && ! $is_ticker ) {
			$attributes['style'] .= self::peek_properties( $config, $slides );
		}

		if ( $is_ticker ) {
			$context['speed']     = (int) $config['tickerSpeed'];
			$context['direction'] = $config['tickerDirection'];

			if ( $config['pauseOnHover'] ) {
				$attributes['class'] .= ' salemint-ps--pause-on-hover';
			}
		} elseif ( $is_slider ) {
			foreach ( self::BEHAVIOR as $name ) {
				$context[ $name ] = $config[ $name ];
			}

			if ( Config::CATEGORY === ( $config['type'] ?? '' ) ) {
				/* translators: 1: first visible category, 2: last visible category, 3: number of categories. */
				$context['showing'] = __( 'Showing categories %1$s to %2$s of %3$s', 'salemint-product-slider-blocks-for-woocommerce' );
			}

			$attributes['class'] .= self::behavior_classes( $config );

			if ( $config['centerMode'] ) {
				$attributes['style'] .= sprintf( ';--salemint-ps-center-peek:%dpx', $config['centerPeek'] );
			}
		}

		// The button stays in the markup, for keyboard users and autoplay.
		if ( $is_slider && ! $config['pauseButton'] ) {
			$attributes['class'] .= ' salemint-ps--no-pause-button';
		}

		if ( $show_navigation ) {
			$attributes['class'] .= self::fits_classes( $config, $slides );
		}

		if ( $show_navigation && $config['navigation'] ) {
			$context['navigation'] = $config['navigation'];
			$navigation            = Navigation::render( $config );
			$attributes['class']  .= self::navigation_classes( $config );
		}

		$pagination = '';
		if ( $paging ) {
			$context['pagination'] = $config['pagination'];
			$context['page']       = $paging['page'];
			$context['pages']      = $paging['pages'];
			$context['queryVar']   = Pagination::query_var( $config );
			$context['config']     = Config::compact( $input );

			if ( ! empty( $paging['seed'] ) ) {
				$context['seed']    = (int) $paging['seed'];
				$context['seedVar'] = Pagination::seed_var( $config );
			}

			$pagination = Pagination::render(
				$config,
				array(
					'page'  => $paging['page'],
					'pages' => $paging['pages'],
					'total' => $paging['total'],
					'seed'  => (int) ( $paging['seed'] ?? 0 ),
				)
			);
		}

		if ( $tabs ) {
			$attributes['class'] .= ' salemint-ps--tabbed';

			if ( 'select' === $config['tabsMobile'] ) {
				$attributes['class'] .= ' salemint-ps--tabs-select';
			}

			if ( ! $cards ) {
				$attributes['class'] .= ' salemint-ps--tab-empty';
			}

			$context = self::tabs_context( $config, $tabs, $input ) + $context;
		}

		if ( ! empty( $config['quickView'] ) ) {
			Quick_View::require_dialog();
		}

		// The view module also opens Quick View.
		if ( $is_slider || $paging || $tabs || ! empty( $config['quickView'] ) ) {
			$attributes['data-wp-interactive'] = 'salemint/product-slider';
			$attributes['data-wp-context']     = wp_json_encode( $context );
			$attributes['data-wp-init']        = 'callbacks.init';
		}

		// Static grids need it too, for AJAX add to cart.
		self::interactivity_state();

		$inner = salemint_product_slider_get_template_html(
			$layout['template'],
			array(
				'config'          => $config,
				'layout'          => $layout,
				'cards'           => $cards,
				'products'        => $products,
				'show_navigation' => $show_navigation,
				'navigation'      => $navigation,
				'pagination'      => $pagination,
				'page'            => $paging ? $paging['page'] : 1,
				'pages'           => $paging ? $paging['pages'] : 1,
			),
			$layout['default_path'] ?? ''
		);

		if ( $tabs ) {
			$inner = self::tabbed( $config, $tabs, $attributes['id'], $inner, ! $cards );
		}

		return sprintf(
			'<div %1$s>%2$s%3$s</div>',
			self::attributes_html( $attributes ),
			self::heading( $config ),
			$inner
		);
	}

	/**
	 * Number of slides a layout makes from its cards: one per card, unless
	 * the layout groups them (`slides_callback`, e.g. Pro's multi-row
	 * carousel). Navigation, peek and the "everything fits" classes count
	 * slides, as the view module does.
	 *
	 * @param array $layout Layout registry item.
	 * @param array $config Normalized config.
	 * @param int   $cards  Number of cards.
	 *
	 * @since 1.0.0
	 *
	 * @return int
	 */
	private static function slide_count( $layout, $config, $cards ) {
		if ( empty( $layout['slides_callback'] ) || ! is_callable( $layout['slides_callback'] ) ) {
			return $cards;
		}

		return max( 0, (int) call_user_func( $layout['slides_callback'], $cards, $config ) );
	}

	/**
	 * What the view module needs to switch tabs: the active tab, the URL
	 * query vars and the config to request other tabs with.
	 *
	 * @param array $config Normalized config.
	 * @param array $tabs   Tabs::state() result.
	 * @param array $input  Config before the config filter.
	 *
	 * @since 1.0.0
	 *
	 * @return array Context entries.
	 */
	private static function tabs_context( $config, $tabs, $input ) {
		$slugs = array_column( $tabs['items'], 'slug', 'id' );

		return array(
			'tab'      => $tabs['active'],
			'tabs'     => array(
				'var'  => Tabs::query_var(),
				'key'  => Tabs::key( $config ),
				'slug' => $slugs[ $tabs['active'] ] ?? '',
				'url'  => (bool) $config['tabsUrl'],
			),
			'queryVar' => Pagination::query_var( $config ),
			'seedVar'  => Pagination::seed_var( $config ),
			'config'   => Config::compact( $input ),
		);
	}

	/**
	 * The tab row, and the layout wrapped in its tab panel (spec 12).
	 *
	 * @param array  $config   Normalized config.
	 * @param array  $tabs     Tabs::state() result.
	 * @param string $root_id  Id of the slider root.
	 * @param string $inner    Layout markup.
	 * @param bool   $is_empty Whether the active tab has no products.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private static function tabbed( $config, $tabs, $root_id, $inner, $is_empty ) {
		$panel_id = $root_id . '-panel';
		$items    = array();
		$labelled = '';

		foreach ( $tabs['items'] as $item ) {
			$item['dom_id']   = $root_id . '-tab-' . (int) $item['id'];
			$item['selected'] = (int) $item['id'] === $tabs['active'];
			$item['url']      = Tabs::url( $config, $item['slug'] );
			$items[]          = $item;

			if ( $item['selected'] ) {
				$labelled = $item['dom_id'];
			}
		}

		$row = salemint_product_slider_get_template_html(
			'layouts/partials/tabs.php',
			array(
				'config'   => $config,
				'tabs'     => $items,
				'panel_id' => $panel_id,
			)
		);

		if ( $is_empty ) {
			$inner .= sprintf( '<p class="salemint-ps__empty salemint-ps__tab-empty" role="status">%s</p>', esc_html( Tabs::empty_message( $config, $tabs['active'] ) ) );
		}

		return sprintf(
			'%1$s<div class="salemint-ps__panel" id="%2$s" role="tabpanel"%3$s>%4$s</div>',
			$row,
			esc_attr( $panel_id ),
			$labelled ? ' aria-labelledby="' . esc_attr( $labelled ) . '"' : '',
			$inner
		);
	}

	/**
	 * Custom properties of the partly shown next card (spec 10). Only at the
	 * breakpoints where there are more products than columns: otherwise
	 * there is nothing more to hint at. Tablets use the desktop value.
	 *
	 * @param array $config Normalized config.
	 * @param int   $total  Number of cards.
	 *
	 * @since 1.0.0
	 *
	 * @return string Declarations, with a leading semicolon.
	 */
	private static function peek_properties( $config, $total ) {
		$devices = array(
			'--salemint-ps-peek'   => array( 'peek', 'columns' ),
			'--salemint-ps-peek-t' => array( 'peek', 'columnsTablet' ),
			'--salemint-ps-peek-m' => array( 'peekMobile', 'columnsMobile' ),
		);
		$style   = '';

		foreach ( $devices as $property => list( $peek, $columns ) ) {
			if ( $config[ $peek ] > 0 && $total > $config[ $columns ] ) {
				$style .= ';' . $property . ':' . (float) $config[ $peek ];
			}
		}

		return $style;
	}

	/**
	 * Classes of the breakpoints where every card fits, so the stylesheet
	 * keeps no room for navigation there and nothing shifts when the view
	 * module starts (spec 10 §10).
	 *
	 * @param array $config Normalized config.
	 * @param int   $total  Number of cards.
	 *
	 * @since 1.0.0
	 *
	 * @return string Classes, with a leading space.
	 */
	private static function fits_classes( $config, $total ) {
		$classes = '';

		foreach ( array(
			'd' => 'columns',
			't' => 'columnsTablet',
			'm' => 'columnsMobile',
		) as $device => $columns ) {
			if ( $total <= $config[ $columns ] ) {
				$classes .= ' salemint-ps--fits-' . $device;
			}
		}

		return $classes;
	}

	/**
	 * Root modifier classes of a carousel's behavior options (spec 08).
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string Classes, with a leading space.
	 */
	private static function behavior_classes( $config ) {
		$classes = ' salemint-ps--effect-' . sanitize_html_class( $config['effect'] );

		$modifiers = array(
			'centerMode'     => 'center',
			'freeMode'       => 'free',
			'draggable'      => 'draggable',
			'adaptiveHeight' => 'adaptive',
		);

		foreach ( $modifiers as $name => $modifier ) {
			if ( $config[ $name ] ) {
				$classes .= ' salemint-ps--' . $modifier;
			}
		}

		return $classes;
	}

	/**
	 * Root modifier classes of the arrow and dot styles (spec 09).
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string Classes, with a leading space.
	 */
	private static function navigation_classes( $config ) {
		$classes = '';

		if ( in_array( 'arrows', $config['navigation'], true ) ) {
			$classes .= sprintf( ' salemint-ps--arrows-%1$s salemint-ps--arrows-%2$s', sanitize_html_class( $config['arrowsPosition'] ), sanitize_html_class( $config['arrowsStyle'] ) );
		}

		if ( in_array( 'dots', $config['navigation'], true ) ) {
			$classes .= ' salemint-ps--dots-' . sanitize_html_class( $config['dotsStyle'] );
		}

		return $classes;
	}

	/**
	 * Shared state of the view module: translated strings, the REST URL
	 * for page requests and what AJAX add to cart needs (spec 06). Public
	 * for sliders whose markup arrives after the page loads, so the state
	 * is on the page even when no other slider printed it.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function interactivity_state() {
		// REST requests don't know the page's language by themselves.
		$language = Multilingual::request_language();
		$products = rest_url( Api::REST_NAMESPACE . '/products' );

		wp_interactivity_state(
			'salemint/product-slider',
			array(
				'restUrl'   => '' !== $language ? add_query_arg( 'lang', $language, $products ) : $products,
				'quickView' => array(
					'lang'   => $language,
					'url'    => rest_url( Api::REST_NAMESPACE . '/quick-view/' ),
					'addUrl' => \WC_AJAX::get_endpoint( Frontend\Quick_View_Cart::ENDPOINT ),
				),
				'cart'      => array(
					'apiUrl'       => rest_url( 'wc/store/v1/cart' ),
					'fragmentsUrl' => \WC_AJAX::get_endpoint( 'get_refreshed_fragments' ),
					'url'          => wc_get_cart_url(),
				),
				'i18n'      => array(
					/* translators: 1: page number, 2: number of pages. */
					'goToPage'       => __( 'Go to page %1$s of %2$s', 'salemint-product-slider-blocks-for-woocommerce' ),
					/* translators: 1: first visible product, 2: last visible product, 3: number of products. */
					'showing'        => __( 'Showing products %1$s to %2$s of %3$s', 'salemint-product-slider-blocks-for-woocommerce' ),
					/* translators: 1: current page, 2: number of pages. */
					'page'           => __( 'Page %1$s of %2$s', 'salemint-product-slider-blocks-for-woocommerce' ),
					'loadError'      => __( 'Couldn’t load products.', 'salemint-product-slider-blocks-for-woocommerce' ),
					'retry'          => __( 'Try again', 'salemint-product-slider-blocks-for-woocommerce' ),
					'pause'          => __( 'Pause', 'salemint-product-slider-blocks-for-woocommerce' ),
					'play'           => __( 'Play', 'salemint-product-slider-blocks-for-woocommerce' ),
					'added'          => __( 'Added', 'salemint-product-slider-blocks-for-woocommerce' ),
					'viewCart'       => __( 'View cart', 'salemint-product-slider-blocks-for-woocommerce' ),
					'quickView'      => __( 'Quick view', 'salemint-product-slider-blocks-for-woocommerce' ),
					'quickViewError' => __( 'Couldn’t load this product.', 'salemint-product-slider-blocks-for-woocommerce' ),
					'viewProduct'    => __( 'View product', 'salemint-product-slider-blocks-for-woocommerce' ),
					'addedToCart'    => __( 'Added to cart', 'salemint-product-slider-blocks-for-woocommerce' ),
					'addError'       => __( 'Couldn’t add this product to your cart.', 'salemint-product-slider-blocks-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * Markup when there are no products: the empty message, or nothing.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private static function render_empty( $config ) {
		if ( '' === trim( (string) $config['emptyMessage'] ) ) {
			return '';
		}

		$layout     = Registry::find( Registry::LAYOUTS, $config['layout'] );
		$attributes = self::root_attributes( $config, $layout );

		$attributes['class'] .= ' salemint-ps--empty';

		return sprintf(
			'<div %1$s>%2$s<p class="salemint-ps__empty">%3$s</p></div>',
			self::attributes_html( $attributes ),
			self::heading( $config ),
			esc_html( $config['emptyMessage'] )
		);
	}

	/**
	 * Render one card with the configured card template, falling back to
	 * Classic when the template file is missing (spec 07 §6).
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $config  Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private static function render_card( $product, $config ) {
		$template = Registry::find( Registry::CARD_TEMPLATES, $config['cardTemplate'] );
		$html     = self::card_html( $template, $product, $config );

		if ( '' === $html ) {
			self::log_missing_template( $template );

			if ( Registry::default_id( Registry::CARD_TEMPLATES ) !== $template['id'] ) {
				$html = self::card_html( Registry::find( Registry::CARD_TEMPLATES, '' ), $product, $config );
			}
		}

		ob_start();

		/**
		 * Fires before a product card; output is printed above the card.
		 *
		 * @param \WC_Product $product Product.
		 * @param array       $config  Normalized config.
		 *
		 * @since 1.0.0
		 */
		do_action( 'salemint_product_slider_card_before', $product, $config );

		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card templates escape their own output.

		/**
		 * Fires after a product card; output is printed below the card.
		 *
		 * @param \WC_Product $product Product.
		 * @param array       $config  Normalized config.
		 *
		 * @since 1.0.0
		 */
		do_action( 'salemint_product_slider_card_after', $product, $config );

		return (string) ob_get_clean();
	}

	/**
	 * Markup of one card from a card template.
	 *
	 * @param array       $template Card template registry item.
	 * @param \WC_Product $product  Product.
	 * @param array       $config   Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string Empty when the template file is missing.
	 */
	private static function card_html( $template, $product, $config ) {
		$default_path = $template['default_path'] ?? '';

		// Including a missing file would print a PHP warning in the card.
		if ( ! file_exists( salemint_product_slider_locate_template( $template['template'], $default_path ) ) ) {
			return '';
		}

		$classes = array( 'salemint-ps__card', 'salemint-ps__card--' . $template['id'] );

		if ( 'light' === $config['overlayTone'] ) {
			$classes[] = 'salemint-ps__card--light';
		}

		/**
		 * Filters the CSS classes of a product card.
		 *
		 * @param string[]    $classes Class names.
		 * @param \WC_Product $product Product.
		 * @param array       $config  Normalized config.
		 *
		 * @since 1.0.0
		 */
		$classes = (array) apply_filters( 'salemint_product_slider_card_classes', $classes, $product, $config );

		return salemint_product_slider_get_template_html(
			$template['template'],
			array(
				'product'  => $product,
				'config'   => $config,
				'elements' => $config['elements'],
				'classes'  => implode( ' ', $classes ),
			),
			$default_path
		);
	}

	/**
	 * Log a card template that rendered nothing, once per request.
	 *
	 * @param array $template Card template registry item.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private static function log_missing_template( $template ) {
		if ( self::$template_logged ) {
			return;
		}

		self::$template_logged = true;

		wc_get_logger()->warning(
			sprintf( 'Card template "%1$s" (%2$s) is missing or empty.', $template['id'], $template['template'] ),
			array( 'source' => 'salemint-product-slider' )
		);
	}

	/**
	 * Attributes shared by the root of every layout.
	 *
	 * @param array $config Normalized config.
	 * @param array $layout Layout registry item.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	private static function root_attributes( $config, $layout ) {
		++self::$instances;

		$heading = trim( (string) $config['heading'] );

		if ( Config::CATEGORY === ( $config['type'] ?? '' ) ) {
			$modifier = 'salemint-ps--categories salemint-ps--category-' . sanitize_html_class( $config['categoryTemplate'] );
			$label    = __( 'Product categories', 'salemint-product-slider-blocks-for-woocommerce' );
		} else {
			$modifier = 'salemint-ps--card-' . sanitize_html_class( $config['cardTemplate'] );
			$label    = __( 'Products', 'salemint-product-slider-blocks-for-woocommerce' );
		}

		$attributes = array(
			'id'         => 'salemint-ps-' . self::$instances,
			'class'      => sprintf( 'salemint-ps salemint-ps--%s %s', sanitize_html_class( $layout['id'] ), $modifier ),
			'role'       => 'region',
			'aria-label' => '' !== $heading ? $heading : $label,
			'style'      => self::style_properties( $config ),
		);

		if ( Breakpoints::is_custom() ) {
			$attributes['class'] .= ' ' . Breakpoints::CUSTOM_CLASS;
		}

		if ( '' !== (string) $config['sliderId'] ) {
			$attributes['data-slider-id'] = $config['sliderId'];
		}

		return $attributes;
	}

	/**
	 * Inline custom properties for columns and gaps, so the layout is final
	 * before any JavaScript runs (spec 10). Image and title options (spec
	 * 06) and card style options (spec 07) are added only when they differ
	 * from the stylesheet's defaults.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private static function style_properties( $config ) {
		$card = '';

		// Category sliders have no card options.
		$config += array(
			'imageAspectRatio' => '1',
			'imageFit'         => 'cover',
			'titleLines'       => 2,
			'cardBorderWidth'  => '',
			'cardBorderColor'  => '',
		);

		if ( '1' !== $config['imageAspectRatio'] ) {
			$card .= ';--salemint-ps-image-ratio:' . $config['imageAspectRatio'];
		}

		if ( 'cover' !== $config['imageFit'] ) {
			$card .= ';--salemint-ps-image-fit:' . $config['imageFit'];
		}

		if ( 2 !== $config['titleLines'] ) {
			$card .= ';--salemint-ps-title-lines:' . ( $config['titleLines'] > 0 ? $config['titleLines'] : 'none' );
		}

		if ( 40 !== $config['arrowsSize'] ) {
			$card .= ';--salemint-ps-arrow-size:' . $config['arrowsSize'] . 'px';
		}

		foreach ( self::CARD_PROPERTIES + self::NAVIGATION_COLORS as $name => $property ) {
			if ( '' !== ( $config[ $name ] ?? '' ) ) {
				$card .= ';' . $property . ':' . self::css_value( $config[ $name ] );
			}
		}

		// A width or a color alone is enough to show a border.
		if ( '' !== $config['cardBorderWidth'] || '' !== $config['cardBorderColor'] ) {
			$card .= sprintf(
				';--salemint-ps-card-border:%1$s solid %2$s',
				'' !== $config['cardBorderWidth'] ? $config['cardBorderWidth'] : '1px',
				'' !== $config['cardBorderColor'] ? self::css_value( $config['cardBorderColor'] ) : 'currentColor'
			);
		}

		return sprintf(
			'--salemint-ps-cols:%d;--salemint-ps-cols-t:%d;--salemint-ps-cols-m:%d;--salemint-ps-gap:%dpx;--salemint-ps-gap-t:%dpx;--salemint-ps-gap-m:%dpx',
			$config['columns'],
			$config['columnsTablet'],
			$config['columnsMobile'],
			$config['gap'],
			$config['gapTablet'],
			$config['gapMobile']
		) . $card;
	}

	/**
	 * A sanitized config value as CSS: palette colors such as
	 * `var:preset|color|primary` become their custom property.
	 *
	 * @param string $value Color or length.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private static function css_value( $value ) {
		if ( 0 !== strpos( $value, 'var:' ) ) {
			return $value;
		}

		$styles = wp_style_engine_get_styles( array( 'color' => array( 'text' => $value ) ) );

		return $styles['declarations']['color'] ?? 'inherit';
	}

	/**
	 * Optional visible heading.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private static function heading( $config ) {
		$heading = trim( (string) $config['heading'] );

		if ( '' === $heading ) {
			return '';
		}

		$level = max( 2, min( 6, (int) $config['headingLevel'] ) );

		return sprintf( '<h%1$d class="salemint-ps__heading">%2$s</h%1$d>', $level, esc_html( $heading ) );
	}

	/**
	 * Build an escaped HTML attribute string.
	 *
	 * @param array $attributes Name => value.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private static function attributes_html( $attributes ) {
		$parts = array();

		foreach ( $attributes as $name => $value ) {
			$parts[] = sprintf( '%s="%s"', esc_attr( $name ), esc_attr( $value ) );
		}

		return implode( ' ', $parts );
	}

	/**
	 * Small inline stylesheet for sliders rendered after `wp_head` whose
	 * stylesheet has not printed yet (shortcodes in page builders, widgets).
	 * The full stylesheet then prints in the footer, so without this the
	 * cards would flash unstyled (spec 02 §5). Printed once per request.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private static function critical_css() {
		if ( self::$critical_printed || ! did_action( 'wp_head' ) || wp_style_is( Assets::STYLE, 'done' ) ) {
			return '';
		}

		self::$critical_printed = true;

		// Printed through WordPress's style queue, right before the slider:
		// enqueueing it would print it in the footer, too late to help.
		wp_add_inline_style( Assets::CRITICAL_STYLE, self::critical_css_rules() );

		ob_start();
		wp_print_styles( Assets::CRITICAL_STYLE );

		return (string) ob_get_clean();
	}

	/**
	 * The critical rules: track, slide and grid widths per breakpoint, the
	 * same as the full stylesheet. Kept under 1 KB.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function critical_css_rules() {
		$cells  = ':where(.salemint-ps__track,.salemint-ps__grid)';
		$widths = Breakpoints::get();
		// Short names and no fallbacks keep it small: the root always has
		// the column and gap properties.
		$vars = static fn( $suffix ) => $cells . "{--c:var(--salemint-ps-cols{$suffix});--g:var(--salemint-ps-gap{$suffix});--p:var(--salemint-ps-peek{$suffix},0)}";

		return ':where(.salemint-ps){container-type:inline-size}'
			. $vars( '' )
			. "@container (width<{$widths['tablet']}px){" . $vars( '-t' ) . '}'
			. "@container (width<{$widths['mobile']}px){" . $vars( '-m' ) . '}'
			. $cells . '{gap:var(--g)}'
			. ':where(.salemint-ps__track){display:flex;overflow-x:auto;scroll-snap-type:x mandatory}'
			. ':where(.salemint-ps__slide){flex:0 0 calc((100% - (var(--c) - 1 + min(1,var(--p)*100))*var(--g))/(var(--c) + var(--p)));scroll-snap-align:start}'
			. 'ul.salemint-ps__grid{display:grid;grid-template-columns:repeat(var(--c),minmax(0,1fr));margin:0;padding:0;list-style:none}'
			. ':where(.salemint-ps__image){width:100%;height:auto}';
	}

	/**
	 * Reset the per-request state: instance counter and print-once flags
	 * (tests and long-running processes).
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function reset() {
		self::$instances        = 0;
		self::$critical_printed = false;
		self::$template_logged  = false;
	}
}
