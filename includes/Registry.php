<?php
/**
 * Filter-based registries for layouts, sources, card templates, card
 * elements, grid pagination types, slide effects and navigation types.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider;

defined( 'ABSPATH' ) || exit;

/**
 * Registries (spec 00, "Registries"). Free's own items go through the same
 * filter Pro hooks into, so Free and Pro items have the same shape.
 * Unknown ids, such as a Pro layout after Pro is deactivated, resolve to
 * the registry's Free default and never fatal.
 */
class Registry {

	/**
	 * Layouts: `id`, `label`, `template`, `isSlider`, `supports`, and
	 * optional `default_path` (directory of `template`, for items that ship
	 * their own), `badge` (short editor label such as "Pro") and
	 * `slides_callback( int $cards, array $config ): int` (number of slides
	 * a slider layout makes from that many cards, when it isn't one card
	 * per slide).
	 *
	 * @since 1.0.0
	 */
	const LAYOUTS = 'layouts';

	/**
	 * Product sources: `id`, `label`, `args_callback`, `contextual`, and
	 * optional `description`, `termFilter`, `includeHidden`, `fixedOrder`,
	 * `badge` (the editor's source select groups by it) and `hidden` (kept
	 * for saved content but not offered in the source select).
	 *
	 * @since 1.0.0
	 */
	const SOURCES = 'sources';

	/**
	 * Card templates: `id`, `label`, `template`, `elements`, and optional
	 * `default_path` and `badge` (as for layouts).
	 *
	 * @since 1.0.0
	 */
	const CARD_TEMPLATES = 'card_templates';

	/**
	 * Card elements: `id`, `label`, `render_callback`, `zone`.
	 *
	 * @since 1.0.0
	 */
	const CARD_ELEMENTS = 'card_elements';

	/**
	 * Grid pagination types: `id`, `label`, `render_callback( $config,
	 * $state ): string` (markup under the grid; omitted for `none`).
	 *
	 * @since 1.0.0
	 */
	const PAGINATION = 'pagination_types';

	/**
	 * Slide effects: `id`, `label`, optional `singleSlide` (one product at
	 * a time). The JS side registers its implementation with
	 * `salemint.productSlider.registerEffect()`.
	 *
	 * @since 1.0.0
	 */
	const EFFECTS = 'effects';

	/**
	 * Navigation types: `id`, `label`, `render_callback( $config ): array`
	 * with markup per slot (see Navigation). The JS side registers its
	 * behavior with `salemint.productSlider.registerNavigation()`.
	 *
	 * @since 1.0.0
	 */
	const NAVIGATION = 'navigation_types';

	/**
	 * Category card templates (spec 13): `id`, `label`, `template`,
	 * `elements`.
	 *
	 * @since 1.0.0
	 */
	const CATEGORY_TEMPLATES = 'category_templates';

	/**
	 * Free default id per registry (spec 00 fallback rule).
	 *
	 * @since 1.0.0
	 */
	const DEFAULTS = array(
		self::LAYOUTS            => 'carousel',
		self::SOURCES            => 'latest',
		self::CARD_TEMPLATES     => 'classic',
		self::PAGINATION         => 'numbers',
		self::EFFECTS            => 'slide',
		self::CATEGORY_TEMPLATES => 'tile',
	);

	/**
	 * Free layout that a known non-Free layout id falls back to when it
	 * isn't registered, e.g. a saved Pro layout after Pro is deactivated
	 * (pro 01 §5): static layouts become a grid, slider layouts a carousel.
	 * Ids missing here fall back to the registry default.
	 *
	 * @since 1.0.0
	 */
	const LAYOUT_FALLBACKS = array(
		'masonry'   => 'grid',
		'list'      => 'grid',
		'table'     => 'grid',
		'multi-row' => 'carousel',
		'hero'      => 'carousel',
	);

	/**
	 * Resolved registries for this request.
	 *
	 * @var array
	 *
	 * @since 1.0.0
	 */
	private static $cache = array();

	/**
	 * All items of a registry, keyed by id.
	 *
	 * @param string $type One of the class constants.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function get( $type ) {
		if ( isset( self::$cache[ $type ] ) ) {
			return self::$cache[ $type ];
		}

		switch ( $type ) {
			case self::LAYOUTS:
				$items = self::free_layouts();
				break;
			case self::SOURCES:
				$items = self::free_sources();
				break;
			case self::CARD_TEMPLATES:
				$items = self::free_card_templates();
				break;
			case self::CARD_ELEMENTS:
				$items = self::free_card_elements();
				break;
			case self::PAGINATION:
				$items = self::free_pagination_types();
				break;
			case self::EFFECTS:
				$items = self::free_effects();
				break;
			case self::NAVIGATION:
				$items = self::free_navigation_types();
				break;
			case self::CATEGORY_TEMPLATES:
				$items = self::free_category_templates();
				break;
			default:
				$items = array();
		}

		/**
		 * Filters a registry: salemint_product_slider_layouts,
		 * salemint_product_slider_sources,
		 * salemint_product_slider_card_templates,
		 * salemint_product_slider_card_elements,
		 * salemint_product_slider_pagination_types,
		 * salemint_product_slider_effects,
		 * salemint_product_slider_navigation_types or
		 * salemint_product_slider_category_templates.
		 *
		 * @param array $items Items keyed by id.
		 *
		 * @since 1.0.0
		 */
		$items = apply_filters( 'salemint_product_slider_' . $type, $items );

		$valid = array();
		foreach ( (array) $items as $id => $item ) {
			if ( is_array( $item ) ) {
				$item['id']   = isset( $item['id'] ) ? (string) $item['id'] : (string) $id;
				$valid[ $id ] = $item;
			}
		}

		self::$cache[ $type ] = $valid;

		return $valid;
	}

	/**
	 * Whether an id is registered.
	 *
	 * @param string $type Registry type.
	 * @param string $id   Item id.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function has( $type, $id ) {
		return is_string( $id ) && array_key_exists( $id, self::get( $type ) );
	}

	/**
	 * The Free default id of a registry.
	 *
	 * @param string $type Registry type.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function default_id( $type ) {
		return self::DEFAULTS[ $type ] ?? '';
	}

	/**
	 * The id an unknown id falls back to: the closest Free layout for a
	 * known layout id (LAYOUT_FALLBACKS), else the registry default. A
	 * registered id is returned as is.
	 *
	 * @param string $type Registry type.
	 * @param string $id   Item id.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function fallback_id( $type, $id ) {
		if ( self::has( $type, $id ) ) {
			return $id;
		}

		if ( self::LAYOUTS === $type && is_string( $id ) && isset( self::LAYOUT_FALLBACKS[ $id ] ) && self::has( $type, self::LAYOUT_FALLBACKS[ $id ] ) ) {
			return self::LAYOUT_FALLBACKS[ $id ];
		}

		return self::default_id( $type );
	}

	/**
	 * An item by id, falling back as fallback_id() does when unknown.
	 *
	 * @param string $type Registry type.
	 * @param string $id   Item id.
	 *
	 * @since 1.0.0
	 *
	 * @return array Empty array only when even the default is missing.
	 */
	public static function find( $type, $id ) {
		$items = self::get( $type );

		if ( is_string( $id ) && isset( $items[ $id ] ) ) {
			return $items[ $id ];
		}

		return $items[ self::fallback_id( $type, $id ) ] ?? array();
	}

	/**
	 * Forget the resolved registries, e.g. after adding a filter in tests.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function reset() {
		self::$cache = array();
	}

	/**
	 * Free layouts (spec 03). `supports` lists the Inspector panels that
	 * apply, plus `pagination` for layouts that page their products.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	private static function free_layouts() {
		return array(
			'carousel' => array(
				'label'    => __( 'Carousel', 'salemint-product-slider-blocks-for-woocommerce' ),
				'template' => 'layouts/carousel.php',
				'isSlider' => true,
				'supports' => array( 'products', 'layout', 'card', 'slider', 'navigation', 'responsive', 'filter-tabs', 'advanced' ),
			),
			'grid'     => array(
				'label'    => __( 'Grid', 'salemint-product-slider-blocks-for-woocommerce' ),
				'template' => 'layouts/grid.php',
				'isSlider' => false,
				'supports' => array( 'products', 'layout', 'card', 'responsive', 'filter-tabs', 'advanced', 'pagination' ),
			),
			'ticker'   => array(
				'label'    => __( 'Ticker', 'salemint-product-slider-blocks-for-woocommerce' ),
				'template' => 'layouts/ticker.php',
				'isSlider' => true,
				'supports' => array( 'products', 'layout', 'card', 'slider', 'responsive', 'advanced' ),
			),
		);
	}

	/**
	 * Free sources (spec 04). Besides the spec 00 keys, `description` is a
	 * short help text for the editor, `termFilter` lets the category/tag
	 * filter narrow the source, `includeHidden` allows catalog-hidden
	 * products (only for products the merchant picked), and `fixedOrder`
	 * keeps the source's order whatever `orderBy` says (spec 05).
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	private static function free_sources() {
		return array(
			'latest'       => array(
				'label'         => __( 'Latest products', 'salemint-product-slider-blocks-for-woocommerce' ),
				'description'   => __( 'Newest products first.', 'salemint-product-slider-blocks-for-woocommerce' ),
				'args_callback' => array( Sources::class, 'latest' ),
				'contextual'    => false,
				'termFilter'    => true,
			),
			'featured'     => array(
				'label'         => __( 'Featured products', 'salemint-product-slider-blocks-for-woocommerce' ),
				'description'   => __( 'Products marked as featured, newest first.', 'salemint-product-slider-blocks-for-woocommerce' ),
				'args_callback' => array( Sources::class, 'featured' ),
				'contextual'    => false,
				'termFilter'    => true,
			),
			'on-sale'      => array(
				'label'         => __( 'On sale', 'salemint-product-slider-blocks-for-woocommerce' ),
				'description'   => __( 'Products with a sale price right now, newest first.', 'salemint-product-slider-blocks-for-woocommerce' ),
				'args_callback' => array( Sources::class, 'on_sale' ),
				'contextual'    => false,
				'termFilter'    => true,
			),
			'best-selling' => array(
				'label'         => __( 'Best selling', 'salemint-product-slider-blocks-for-woocommerce' ),
				'description'   => __( 'Most sold first.', 'salemint-product-slider-blocks-for-woocommerce' ),
				'args_callback' => array( Sources::class, 'best_selling' ),
				'contextual'    => false,
				'termFilter'    => true,
			),
			'top-rated'    => array(
				'label'         => __( 'Top rated', 'salemint-product-slider-blocks-for-woocommerce' ),
				'description'   => __( 'Highest average rating first. Only products with ratings.', 'salemint-product-slider-blocks-for-woocommerce' ),
				'args_callback' => array( Sources::class, 'top_rated' ),
				'contextual'    => false,
				'termFilter'    => true,
			),
			'hand-picked'  => array(
				'label'         => __( 'Hand-picked', 'salemint-product-slider-blocks-for-woocommerce' ),
				'description'   => __( 'Products you choose, in your order.', 'salemint-product-slider-blocks-for-woocommerce' ),
				'args_callback' => array( Sources::class, 'hand_picked' ),
				'contextual'    => false,
				'includeHidden' => true,
				'fixedOrder'    => true,
			),
			'terms'        => array(
				'label'         => __( 'Categories & tags', 'salemint-product-slider-blocks-for-woocommerce' ),
				'description'   => __( 'Products in the categories and tags you choose.', 'salemint-product-slider-blocks-for-woocommerce' ),
				'args_callback' => array( Sources::class, 'terms' ),
				'contextual'    => false,
			),
			'related'      => array(
				'label'         => __( 'Related products', 'salemint-product-slider-blocks-for-woocommerce' ),
				'description'   => __( 'Products related to the product on the page, by category and tag.', 'salemint-product-slider-blocks-for-woocommerce' ),
				'args_callback' => array( Sources::class, 'related' ),
				'contextual'    => true,
				'fixedOrder'    => true,
			),
		);
	}

	/**
	 * Free card templates (spec 07).
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	private static function free_card_templates() {
		return array(
			'classic' => array(
				'label'    => __( 'Classic', 'salemint-product-slider-blocks-for-woocommerce' ),
				'template' => 'cards/classic.php',
				'elements' => array( 'image', 'sale-badge', 'title', 'rating', 'price', 'add-to-cart' ),
			),
			'minimal' => array(
				'label'    => __( 'Minimal', 'salemint-product-slider-blocks-for-woocommerce' ),
				'template' => 'cards/minimal.php',
				'elements' => array( 'image', 'sale-badge', 'title', 'price', 'add-to-cart' ),
			),
			'overlay' => array(
				'label'    => __( 'Overlay', 'salemint-product-slider-blocks-for-woocommerce' ),
				'template' => 'cards/overlay.php',
				'elements' => array( 'image', 'sale-badge', 'title', 'price', 'add-to-cart' ),
				// Text sits on the image, so the card can't do without it.
				'required' => array( 'image' ),
			),
		);
	}

	/**
	 * Free category card templates (spec 13).
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	private static function free_category_templates() {
		$elements = array( 'image', 'name', 'count' );

		return array(
			'tile'    => array(
				'label'    => __( 'Tile', 'salemint-product-slider-blocks-for-woocommerce' ),
				'template' => 'categories/tile.php',
				'elements' => $elements,
			),
			'overlay' => array(
				'label'    => __( 'Overlay', 'salemint-product-slider-blocks-for-woocommerce' ),
				'template' => 'categories/overlay.php',
				'elements' => $elements,
			),
			'circle'  => array(
				'label'    => __( 'Circle', 'salemint-product-slider-blocks-for-woocommerce' ),
				'template' => 'categories/circle.php',
				'elements' => $elements,
			),
		);
	}

	/**
	 * Free card elements (spec 06), in their default order.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	private static function free_card_elements() {
		return array(
			'image'        => array(
				'label'           => __( 'Image', 'salemint-product-slider-blocks-for-woocommerce' ),
				'render_callback' => array( Card_Elements::class, 'image' ),
				'zone'            => 'media',
			),
			'sale-badge'   => array(
				'label'           => __( 'Sale badge', 'salemint-product-slider-blocks-for-woocommerce' ),
				'render_callback' => array( Card_Elements::class, 'sale_badge' ),
				'zone'            => 'media',
			),
			'category'     => array(
				'label'           => __( 'Category', 'salemint-product-slider-blocks-for-woocommerce' ),
				'render_callback' => array( Card_Elements::class, 'category' ),
				'zone'            => 'body',
			),
			'title'        => array(
				'label'           => __( 'Title', 'salemint-product-slider-blocks-for-woocommerce' ),
				'render_callback' => array( Card_Elements::class, 'title' ),
				'zone'            => 'body',
			),
			'rating'       => array(
				'label'           => __( 'Rating', 'salemint-product-slider-blocks-for-woocommerce' ),
				'render_callback' => array( Card_Elements::class, 'rating' ),
				'zone'            => 'body',
			),
			'price'        => array(
				'label'           => __( 'Price', 'salemint-product-slider-blocks-for-woocommerce' ),
				'render_callback' => array( Card_Elements::class, 'price' ),
				'zone'            => 'body',
			),
			'excerpt'      => array(
				'label'           => __( 'Short description', 'salemint-product-slider-blocks-for-woocommerce' ),
				'render_callback' => array( Card_Elements::class, 'excerpt' ),
				'zone'            => 'body',
			),
			'stock-status' => array(
				'label'           => __( 'Stock status', 'salemint-product-slider-blocks-for-woocommerce' ),
				'render_callback' => array( Card_Elements::class, 'stock_status' ),
				'zone'            => 'body',
			),
			'add-to-cart'  => array(
				'label'           => __( 'Add to cart button', 'salemint-product-slider-blocks-for-woocommerce' ),
				'render_callback' => array( Card_Elements::class, 'add_to_cart' ),
				'zone'            => 'body',
			),
		);
	}

	/**
	 * Free grid pagination types (spec 03). Load more and infinite scroll
	 * are added by Pro.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	private static function free_pagination_types() {
		return array(
			'none'    => array(
				'label' => __( 'None', 'salemint-product-slider-blocks-for-woocommerce' ),
			),
			'numbers' => array(
				'label'           => __( 'Page numbers', 'salemint-product-slider-blocks-for-woocommerce' ),
				'render_callback' => array( Pagination::class, 'render_numbers' ),
			),
		);
	}

	/**
	 * Free slide effects (spec 08).
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	private static function free_effects() {
		return array(
			'slide' => array(
				'label' => __( 'Slide', 'salemint-product-slider-blocks-for-woocommerce' ),
			),
			'fade'  => array(
				'label'       => __( 'Fade', 'salemint-product-slider-blocks-for-woocommerce' ),
				'singleSlide' => true,
			),
		);
	}

	/**
	 * Free navigation types (spec 09). Progress bar, counter and thumbnails
	 * are added by Pro.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	private static function free_navigation_types() {
		return array(
			'arrows' => array(
				'label'           => __( 'Arrows', 'salemint-product-slider-blocks-for-woocommerce' ),
				'render_callback' => array( Navigation::class, 'render_arrows' ),
			),
			'dots'   => array(
				'label'           => __( 'Dots', 'salemint-product-slider-blocks-for-woocommerce' ),
				'render_callback' => array( Navigation::class, 'render_dots' ),
			),
		);
	}
}
