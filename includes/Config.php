<?php
/**
 * Slider configuration schema and normalization.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider;

defined( 'ABSPATH' ) || exit;

/**
 * Turns the input of every entry point (block attributes, shortcode, REST)
 * into the same normalized camelCase config (spec 00, "One rendering path").
 *
 * Each spec owns the attributes it introduces and adds them to schema().
 * Pro adds its own through the `salemint_product_slider_schema` filter.
 */
class Config {

	/**
	 * Config type of the category slider (spec 13). Product slider configs
	 * have no `type`.
	 *
	 * @since 1.0.0
	 */
	const CATEGORY = 'category';

	/**
	 * Attributes the category slider shares with the product slider: block
	 * options, layout, slider behavior, navigation and responsive settings
	 * (specs 03, 08, 09, 10).
	 *
	 * @since 1.0.0
	 */
	const SHARED = array( 'sliderId', 'heading', 'headingLevel', 'alignItems', 'pauseOnHover', 'pauseButton', 'autoplay', 'autoplayDelay', 'speed', 'loop', 'slidesToScroll', 'centerMode', 'centerPeek', 'freeMode', 'draggable', 'mouseWheel', 'adaptiveHeight', 'effect', 'navigation', 'arrowsPosition', 'arrowsStyle', 'arrowsSize', 'dotsStyle', 'arrowsColor', 'arrowsBackground', 'arrowsHoverColor', 'arrowsHoverBackground', 'dotsColor', 'dotsActiveColor', 'columns', 'columnsTablet', 'columnsMobile', 'gap', 'gapTablet', 'gapMobile', 'peek', 'peekMobile' );

	/**
	 * Attribute schema, keyed by camelCase attribute name.
	 *
	 * Each entry has a `type` (string, integer, number, boolean, array,
	 * object), an optional `default`, and optional rules: `enum` (allowed
	 * values),
	 * `registry` (a Registry type whose ids are allowed, with fallback to
	 * the registry default), `min` / `max` (clamped), `items` (`integer` or
	 * `string` for arrays), `values` (for objects: the rule each value is
	 * sanitized with; keys go through sanitize_key() and empty values are
	 * dropped), `format` (`color` or `length`, for strings that
	 * end up in CSS), `precision` (decimals of a number) and `inherits` (a
	 * per-device value that, when null or empty, takes the named attribute's
	 * value, clamped to its own range). A `default` that is callable is resolved at
	 * normalize time, for defaults that come from settings.
	 *
	 * Shortcode rules (spec 02): `shortcode` overrides the attribute's
	 * shortcode name (default: the snake_case name), `taxonomy` lets an
	 * integer list accept term slugs, and `devices` (on a desktop value)
	 * names the tablet and mobile attributes that a `4,2,1` shorthand
	 * fills.
	 *
	 * @param string $type `product` or `category`.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function schema( $type = 'product' ) {
		$schema = self::CATEGORY === $type ? self::category_schema() : self::product_schema();

		/**
		 * Filters the slider attribute schema. Pro and later features add
		 * their attributes here so normalize() keeps them.
		 *
		 * @param array  $schema Attribute schema keyed by camelCase name.
		 * @param string $type   `product` or `category`.
		 *
		 * @since 1.0.0
		 */
		return apply_filters( 'salemint_product_slider_schema', $schema, $type );
	}

	/**
	 * Category slider attributes (spec 13): the shared ones, with its own
	 * layouts and column defaults, plus the category ones.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	private static function category_schema() {
		$schema = array_intersect_key( self::product_schema(), array_flip( self::SHARED ) );

		$schema['columns']['default']       = 6;
		$schema['columnsTablet']['default'] = 3;
		$schema['columnsMobile']['default'] = 2;

		$bool = static fn( $default_value ) => array(
			'type'    => 'boolean',
			'default' => $default_value,
			'query'   => true,
		);

		return $schema + array(
			// Grid has no pagination and there is no ticker (spec 13 §9).
			'layout'             => array(
				'type'    => 'string',
				'default' => 'carousel',
				'enum'    => array( 'carousel', 'grid' ),
			),
			'categorySource'     => array(
				'type'    => 'string',
				'default' => 'top-level',
				'enum'    => array( 'top-level', 'children-of', 'hand-picked' ),
				'query'   => true,
			),
			'parentCategory'     => array(
				'translate' => 'product_cat',
				'type'      => 'integer',
				'default'   => 0,
				'min'       => 0,
				'query'     => true,
			),
			'useCurrentCategory' => $bool( false ),
			'categories'         => array(
				'translate' => 'product_cat',
				'type'      => 'array',
				'items'     => 'integer',
				'default'   => array(),
				'taxonomy'  => 'product_cat',
				'query'     => true,
			),
			'hideEmpty'          => $bool( true ),
			'hideNoImage'        => $bool( false ),
			'excludeDefault'     => $bool( true ),
			'orderBy'            => array(
				'type'    => 'string',
				'default' => 'menu_order',
				'enum'    => array( 'menu_order', 'name', 'count', 'id' ),
				'query'   => true,
			),
			'order'              => array(
				'type'    => 'string',
				'default' => 'asc',
				'enum'    => array( 'asc', 'desc' ),
				'query'   => true,
			),
			'limit'              => array(
				'type'    => 'integer',
				'default' => 12,
				'min'     => 1,
				'max'     => 50,
				'query'   => true,
			),
			'categoryTemplate'   => array(
				'type'     => 'string',
				'default'  => 'tile',
				'registry' => Registry::CATEGORY_TEMPLATES,
			),
			'showImage'          => array(
				'type'    => 'boolean',
				'default' => true,
			),
			'showName'           => array(
				'type'    => 'boolean',
				'default' => true,
			),
			'showCount'          => array(
				'type'    => 'boolean',
				'default' => true,
			),
			'showDescription'    => array(
				'type'    => 'boolean',
				'default' => false,
			),
			'countFormat'        => array(
				'type'    => 'string',
				'default' => 'text',
				'enum'    => array( 'text', 'brackets' ),
			),
			// The preview's image URLs come with the categories.
			'imageSize'          => array(
				'type'    => 'string',
				'default' => 'woocommerce_thumbnail',
				'enum'    => self::image_sizes(),
				'query'   => true,
			),
		);
	}

	/**
	 * Product slider attributes.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	private static function product_schema() {
		return array(
			// Spec 01: block-level attributes.
			'sliderId'              => array(
				'type'    => 'string',
				'default' => '',
			),
			'heading'               => array(
				'type'    => 'string',
				'default' => '',
			),
			'headingLevel'          => array(
				'type'    => 'integer',
				'default' => 2,
				'min'     => 2,
				'max'     => 6,
			),
			'emptyMessage'          => array(
				'type'    => 'string',
				'default' => '',
			),

			// Spec 03: layout.
			'layout'                => array(
				'type'     => 'string',
				'default'  => 'carousel',
				'registry' => Registry::LAYOUTS,
			),
			'pagination'            => array(
				'type'     => 'string',
				'default'  => 'none',
				'registry' => Registry::PAGINATION,
			),
			'maxPages'              => array(
				'type'    => 'integer',
				'default' => 0,
				'min'     => 0,
				'max'     => 50,
			),
			'tickerSpeed'           => array(
				'type'    => 'integer',
				'default' => 40,
				'min'     => 10,
				'max'     => 200,
			),
			'tickerDirection'       => array(
				'type'    => 'string',
				'default' => 'left',
				'enum'    => array( 'left', 'right' ),
			),
			// Block attribute `align` is taken by the core alignment support.
			'alignItems'            => array(
				'type'    => 'string',
				'default' => 'start',
				'enum'    => array( 'start', 'center' ),
			),

			// Spec 08: slider behavior. pauseOnHover and pauseButton are also
			// used by the spec 03 ticker.
			'pauseOnHover'          => array(
				'type'    => 'boolean',
				'default' => true,
			),
			'pauseButton'           => array(
				'type'    => 'boolean',
				'default' => true,
			),
			'autoplay'              => array(
				'type'    => 'boolean',
				'default' => false,
			),
			'autoplayDelay'         => array(
				'type'    => 'integer',
				'default' => 4000,
				'min'     => 1000,
				'max'     => 15000,
			),
			'speed'                 => array(
				'type'    => 'integer',
				'default' => 400,
				'min'     => 0,
				'max'     => 2000,
			),
			'loop'                  => array(
				'type'    => 'string',
				'default' => 'rewind',
				'enum'    => array( 'none', 'rewind', 'infinite' ),
			),
			'slidesToScroll'        => array(
				'type'    => 'integer',
				'default' => 0,
				'min'     => 0,
				'max'     => 10,
			),
			'centerMode'            => array(
				'type'    => 'boolean',
				'default' => false,
			),
			'centerPeek'            => array(
				'type'    => 'integer',
				'default' => 48,
				'min'     => 0,
				'max'     => 200,
			),
			'freeMode'              => array(
				'type'    => 'boolean',
				'default' => false,
			),
			'draggable'             => array(
				'type'    => 'boolean',
				'default' => true,
			),
			'mouseWheel'            => array(
				'type'    => 'boolean',
				'default' => false,
			),
			'adaptiveHeight'        => array(
				'type'    => 'boolean',
				'default' => false,
			),
			'effect'                => array(
				'type'     => 'string',
				'default'  => 'slide',
				'registry' => Registry::EFFECTS,
			),

			// Spec 09: arrows and dots.
			'navigation'            => array(
				'type'    => 'array',
				'items'   => 'string',
				'default' => Navigation::DEFAULT_TYPES,
			),
			'arrowsPosition'        => array(
				'type'    => 'string',
				'default' => 'sides-inside',
				'enum'    => array_map( 'strval', array_keys( Navigation::arrow_positions() ) ),
			),
			'arrowsStyle'           => array(
				'type'    => 'string',
				'default' => 'circle',
				'enum'    => array( 'circle', 'square', 'minimal', 'pill' ),
			),
			'arrowsSize'            => array(
				'type'    => 'integer',
				'default' => 40,
				'min'     => 24,
				'max'     => 64,
			),
			'dotsStyle'             => array(
				'type'    => 'string',
				'default' => 'dot',
				'enum'    => array( 'dot', 'line', 'square' ),
			),
			'arrowsColor'           => array(
				'type'    => 'string',
				'default' => '',
				'format'  => 'color',
			),
			'arrowsBackground'      => array(
				'type'    => 'string',
				'default' => '',
				'format'  => 'color',
			),
			'arrowsHoverColor'      => array(
				'type'    => 'string',
				'default' => '',
				'format'  => 'color',
			),
			'arrowsHoverBackground' => array(
				'type'    => 'string',
				'default' => '',
				'format'  => 'color',
			),
			'dotsColor'             => array(
				'type'    => 'string',
				'default' => '',
				'format'  => 'color',
			),
			'dotsActiveColor'       => array(
				'type'    => 'string',
				'default' => '',
				'format'  => 'color',
			),

			// Spec 04: product source.
			'source'                => array(
				'type'     => 'string',
				'default'  => 'latest',
				'registry' => Registry::SOURCES,
				'query'    => true,
			),
			'productIds'            => array(
				'translate' => 'product',
				'type'      => 'array',
				'items'     => 'integer',
				'default'   => array(),
				'shortcode' => 'ids',
				'query'     => true,
			),
			'categories'            => array(
				'translate' => 'product_cat',
				'type'      => 'array',
				'items'     => 'integer',
				'default'   => array(),
				'taxonomy'  => 'product_cat',
				'query'     => true,
			),
			'tags'                  => array(
				'translate' => 'product_tag',
				'type'      => 'array',
				'items'     => 'integer',
				'default'   => array(),
				'taxonomy'  => 'product_tag',
				'query'     => true,
			),
			'includeChildren'       => array(
				'type'    => 'boolean',
				'default' => true,
				'query'   => true,
			),
			'termsOperator'         => array(
				'type'    => 'string',
				'default' => 'any',
				'enum'    => array( 'any', 'all' ),
				'query'   => true,
			),
			'relatedTo'             => array(
				'translate' => 'product',
				'type'      => 'integer',
				'default'   => 0,
				'min'       => 0,
				'query'     => true,
			),
			'relatedFallback'       => array(
				'type'    => 'string',
				'default' => 'latest',
				'enum'    => array( 'latest', 'hide' ),
				'query'   => true,
			),

			// Spec 05: count, ordering, exclusions.
			'perPage'               => array(
				'type'    => 'integer',
				'default' => 8,
				'min'     => 1,
				'max'     => 50,
				'query'   => true,
			),
			'orderBy'               => array(
				'type'    => 'string',
				'default' => 'default',
				'enum'    => Query_Controls::orderby_values(),
				'query'   => true,
			),
			'order'                 => array(
				'type'    => 'string',
				'default' => 'desc',
				'enum'    => array( 'desc', 'asc' ),
				'query'   => true,
			),
			'hideOutOfStock'        => array(
				'type'    => 'string',
				'default' => 'inherit',
				'enum'    => array( 'inherit', 'yes', 'no' ),
				'query'   => true,
			),
			'hideFree'              => array(
				'type'    => 'boolean',
				'default' => false,
				'query'   => true,
			),
			'hideNoImage'           => array(
				'type'    => 'boolean',
				'default' => false,
				'query'   => true,
			),
			'excludeIds'            => array(
				'translate' => 'product',
				'type'      => 'array',
				'items'     => 'integer',
				'default'   => array(),
				'query'     => true,
			),
			'excludeCategories'     => array(
				'translate' => 'product_cat',
				'type'      => 'array',
				'items'     => 'integer',
				'default'   => array(),
				'taxonomy'  => 'product_cat',
				'query'     => true,
			),
			'excludeTags'           => array(
				'translate' => 'product_tag',
				'type'      => 'array',
				'items'     => 'integer',
				'default'   => array(),
				'taxonomy'  => 'product_tag',
				'query'     => true,
			),

			// Spec 06: card elements.
			'elements'              => array(
				'type'    => 'array',
				'items'   => 'string',
				'default' => array(),
			),
			'titleTag'              => array(
				'type'    => 'string',
				'default' => 'h3',
				'enum'    => array( 'h2', 'h3', 'h4', 'h5', 'h6', 'p' ),
			),
			'titleLines'            => array(
				'type'    => 'integer',
				'default' => 2,
				'min'     => 0,
				'max'     => 3,
			),
			// The preview's image URLs come with the products, so a new
			// size needs a new request.
			'imageSize'             => array(
				'type'    => 'string',
				'default' => array( __CLASS__, 'default_image_size' ),
				'enum'    => self::image_sizes(),
				'query'   => true,
			),
			'imageAspectRatio'      => array(
				'type'    => 'string',
				'default' => '1',
				'enum'    => array( 'auto', '1', '4/3', '3/4', '16/9' ),
			),
			'imageFit'              => array(
				'type'    => 'string',
				'default' => 'cover',
				'enum'    => array( 'cover', 'contain' ),
			),
			'saleBadgeFormat'       => array(
				'type'    => 'string',
				'default' => 'text',
				'enum'    => array( 'text', 'percent' ),
			),
			'addToCartText'         => array(
				'type'    => 'string',
				'default' => '',
			),
			'ajaxAddToCart'         => array(
				'type'    => 'boolean',
				'default' => true,
			),

			// Spec 07: card template and style. Empty = theme default.
			'cardTemplate'          => array(
				'type'     => 'string',
				'default'  => array( __CLASS__, 'default_card_template' ),
				'registry' => Registry::CARD_TEMPLATES,
			),
			'cardBackground'        => array(
				'type'    => 'string',
				'default' => '',
				'format'  => 'color',
			),
			'cardBorderWidth'       => array(
				'type'    => 'string',
				'default' => '',
				'format'  => 'length',
			),
			'cardBorderColor'       => array(
				'type'    => 'string',
				'default' => '',
				'format'  => 'color',
			),
			'cardBorderRadius'      => array(
				'type'    => 'string',
				'default' => '',
				'format'  => 'length',
			),
			'cardPadding'           => array(
				'type'    => 'string',
				'default' => '',
				'format'  => 'length',
			),
			'buttonBackground'      => array(
				'type'    => 'string',
				'default' => '',
				'format'  => 'color',
			),
			'buttonColor'           => array(
				'type'    => 'string',
				'default' => '',
				'format'  => 'color',
			),
			'priceColor'            => array(
				'type'    => 'string',
				'default' => '',
				'format'  => 'color',
			),
			'saleBadgeBackground'   => array(
				'type'    => 'string',
				'default' => '',
				'format'  => 'color',
			),
			'overlayTone'           => array(
				'type'    => 'string',
				'default' => 'dark',
				'enum'    => array( 'dark', 'light' ),
			),

			// Spec 12: category filter tabs. The preview's tab list comes with
			// the products, so the attributes that change it are query ones.
			'tabs'                  => array(
				'type'    => 'boolean',
				'default' => false,
				'query'   => true,
			),
			'tabsTerms'             => array(
				'translate' => 'product_cat',
				'type'      => 'array',
				'items'     => 'integer',
				'default'   => array(),
				'taxonomy'  => 'product_cat',
				'query'     => true,
			),
			'tabsAll'               => array(
				'type'    => 'boolean',
				'default' => true,
				'query'   => true,
			),
			'tabsAllLabel'          => array(
				'type'    => 'string',
				'default' => array( __CLASS__, 'default_tabs_all_label' ),
				'query'   => true,
			),
			'tabsStyle'             => array(
				'type'    => 'string',
				'default' => 'pills',
				'enum'    => array( 'pills', 'underline', 'buttons' ),
			),
			'tabsAlign'             => array(
				'type'    => 'string',
				'default' => 'center',
				'enum'    => array( 'left', 'center', 'right' ),
			),
			'tabsMobile'            => array(
				'type'    => 'string',
				'default' => 'scroll',
				'enum'    => array( 'scroll', 'select' ),
			),
			'tabsUrl'               => array(
				'type'    => 'boolean',
				'default' => true,
			),

			// Spec 11: Quick View. Follows the store setting unless set.
			'quickView'             => array(
				'type'    => 'boolean',
				'default' => array( Quick_View::class, 'is_enabled' ),
			),

			// Spec 10: responsive columns, gap and peek.
			'columns'               => array(
				'type'    => 'integer',
				'default' => array( __CLASS__, 'default_columns_desktop' ),
				'min'     => 1,
				'max'     => 8,
				'devices' => array( 'columnsTablet', 'columnsMobile' ),
			),
			'columnsTablet'         => array(
				'type'     => 'integer',
				'default'  => array( __CLASS__, 'default_columns_tablet' ),
				'min'      => 1,
				'max'      => 6,
				'inherits' => 'columns',
			),
			'columnsMobile'         => array(
				'type'     => 'integer',
				'default'  => array( __CLASS__, 'default_columns_mobile' ),
				'min'      => 1,
				'max'      => 4,
				'inherits' => 'columnsTablet',
			),
			'gap'                   => array(
				'type'    => 'integer',
				'default' => 24,
				'min'     => 0,
				'max'     => 80,
				'devices' => array( 'gapTablet', 'gapMobile' ),
			),
			'gapTablet'             => array(
				'type'     => 'integer',
				'default'  => 16,
				'min'      => 0,
				'max'      => 80,
				'inherits' => 'gap',
			),
			'gapMobile'             => array(
				'type'     => 'integer',
				'default'  => 12,
				'min'      => 0,
				'max'      => 80,
				'inherits' => 'gapTablet',
			),
			'peek'                  => array(
				'type'      => 'number',
				'default'   => 0.0,
				'min'       => 0.0,
				'max'       => 0.5,
				'precision' => 2,
			),
			'peekMobile'            => array(
				'type'      => 'number',
				'default'   => 0.15,
				'min'       => 0.0,
				'max'       => 0.5,
				'precision' => 2,
				'inherits'  => 'peek',
			),
		);
	}

	/**
	 * Shortcode attribute name of every schema attribute, keyed by the
	 * camelCase name (spec 02 §7): the snake_case version unless the rule
	 * sets `shortcode`.
	 *
	 * @param string $type `product` or `category`.
	 *
	 * @since 1.0.0
	 *
	 * @return array camelCase name => shortcode name.
	 */
	public static function shortcode_names( $type = 'product' ) {
		$names = array();

		foreach ( self::schema( $type ) as $name => $rule ) {
			$names[ $name ] = isset( $rule['shortcode'] ) ? (string) $rule['shortcode'] : strtolower( preg_replace( '/(?<!^)[A-Z]/', '_$0', $name ) );
		}

		return $names;
	}

	/**
	 * Per-device attribute groups: desktop name => tablet and mobile names
	 * (the schema's `devices` rules). The editor uses them to copy a
	 * `columns="4,2,1"` shorthand that keeps every device's value.
	 *
	 * @param string $type `product` or `category`.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function device_groups( $type = 'product' ) {
		$groups = array();

		foreach ( self::schema( $type ) as $name => $rule ) {
			if ( ! empty( $rule['devices'] ) ) {
				$groups[ $name ] = array_values( (array) $rule['devices'] );
			}
		}

		return $groups;
	}

	/**
	 * Convert shortcode attributes (or the PHP helper's args) to raw
	 * camelCase input for normalize() (spec 02 §4.3).
	 *
	 * Accepts snake_case shortcode names and camelCase attribute names.
	 * Lists are comma-separated (`ids="10,22"`); integer lists with a
	 * `taxonomy` also take term slugs; a per-device shorthand such as
	 * `columns="4,2,1"` fills desktop, tablet and mobile, and a single
	 * value applies to all three. An explicit `columns_tablet` wins over
	 * the shorthand. Unknown attributes are dropped. Values are not
	 * validated here; normalize() clamps and falls back.
	 *
	 * @param array  $atts Shortcode attributes. Null values count as absent.
	 * @param string $type `product` or `category`.
	 *
	 * @since 1.0.0
	 *
	 * @return array Raw camelCase input.
	 */
	public static function from_shortcode( $atts, $type = 'product' ) {
		$schema = self::schema( $type );
		$lookup = array_flip( self::shortcode_names( $type ) );
		$raw    = array();

		foreach ( (array) $atts as $key => $value ) {
			if ( null === $value ) {
				continue;
			}

			$key = (string) $key;

			if ( isset( $schema[ $key ] ) ) {
				$raw[ $key ] = $value;
			} elseif ( isset( $lookup[ strtolower( $key ) ] ) ) {
				$raw[ $lookup[ strtolower( $key ) ] ] = $value;
			}
		}

		$input = array();
		foreach ( $raw as $name => $value ) {
			$input[ $name ] = self::shortcode_value( $value, $schema[ $name ] );
		}

		foreach ( $raw as $name => $value ) {
			if ( empty( $schema[ $name ]['devices'] ) || ! is_scalar( $value ) ) {
				continue;
			}

			$parts = array_map( 'trim', explode( ',', (string) $value ) );

			$input[ $name ] = $parts[0];

			foreach ( array_values( (array) $schema[ $name ]['devices'] ) as $index => $device ) {
				if ( ! isset( $raw[ $device ] ) ) {
					$input[ $device ] = $parts[ $index + 1 ] ?? end( $parts );
				}
			}
		}

		$input = self::navigation_shorthand( $input, (array) $atts );

		if ( self::CATEGORY === $type ) {
			$input['type'] = self::CATEGORY;
		}

		/**
		 * Filters the shortcode config after conversion to camelCase and
		 * before Config::normalize() validates it.
		 *
		 * @param array $input Raw camelCase input.
		 * @param array $atts  Shortcode attributes as received.
		 *
		 * @since 1.0.0
		 */
		return (array) apply_filters( 'salemint_product_slider_shortcode_config', $input, $atts );
	}

	/**
	 * `arrows="no"` and `dots="no"` remove that type from `navigation`
	 * (spec 09 §7).
	 *
	 * @param array $input Raw camelCase input.
	 * @param array $atts  Shortcode attributes as received.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	private static function navigation_shorthand( $input, $atts ) {
		foreach ( Navigation::DEFAULT_TYPES as $type ) {
			if ( ! isset( $atts[ $type ] ) || self::to_bool( $atts[ $type ], true ) ) {
				continue;
			}

			$list                = $input['navigation'] ?? Navigation::DEFAULT_TYPES;
			$input['navigation'] = array_values( array_diff( (array) $list, array( $type ) ) );
		}

		return $input;
	}

	/**
	 * Convert one shortcode value to the type its schema rule expects.
	 *
	 * @param mixed $value Raw value.
	 * @param array $rule  Schema rule.
	 *
	 * @since 1.0.0
	 *
	 * @return mixed
	 */
	private static function shortcode_value( $value, $rule ) {
		if ( 'array' === $rule['type'] ) {
			$items = is_array( $value ) ? $value : ( is_scalar( $value ) ? explode( ',', (string) $value ) : array() );
			$items = array_values( array_filter( array_map( fn( $item ) => is_scalar( $item ) ? trim( (string) $item ) : '', $items ), 'strlen' ) );

			if ( ! empty( $rule['taxonomy'] ) ) {
				$items = self::term_ids( $items, (string) $rule['taxonomy'] );
			}

			return $items;
		}

		// Objects are copied from the block as JSON, with entities.
		if ( 'object' === $rule['type'] && is_string( $value ) ) {
			$object = json_decode( html_entity_decode( $value, ENT_QUOTES, 'UTF-8' ), true );

			return is_array( $object ) ? $object : trim( $value );
		}

		if ( 'string' === $rule['type'] && is_string( $value ) ) {
			// Editors store "&" and quotes in shortcode attributes as entities.
			return html_entity_decode( $value, ENT_QUOTES, 'UTF-8' );
		}

		return is_string( $value ) ? trim( $value ) : $value;
	}

	/**
	 * Resolve a list of term ids and slugs to term ids. Unknown slugs are
	 * dropped.
	 *
	 * @param string[] $items    Ids or slugs.
	 * @param string   $taxonomy Taxonomy.
	 *
	 * @since 1.0.0
	 *
	 * @return int[]
	 */
	private static function term_ids( $items, $taxonomy ) {
		$ids = array();

		foreach ( $items as $item ) {
			if ( is_numeric( $item ) ) {
				$ids[] = (int) $item;
				continue;
			}

			$term = get_term_by( 'slug', sanitize_title( $item ), $taxonomy );

			if ( $term && ! is_wp_error( $term ) ) {
				$ids[] = (int) $term->term_id;
			}
		}

		return $ids;
	}

	/**
	 * Attribute names whose change requires a new product query. The editor
	 * re-fetches the preview only when one of these changes (spec 01 §4.3).
	 *
	 * @param string $type `product` or `category`.
	 *
	 * @since 1.0.0
	 *
	 * @return string[]
	 */
	public static function query_keys( $type = 'product' ) {
		$keys = array();

		foreach ( self::schema( $type ) as $name => $rule ) {
			if ( ! empty( $rule['query'] ) ) {
				$keys[] = $name;
			}
		}

		return $keys;
	}

	/**
	 * Every attribute's default value.
	 *
	 * @param string $type `product` or `category`.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function defaults( $type = 'product' ) {
		$defaults = array();

		foreach ( self::schema( $type ) as $name => $rule ) {
			$defaults[ $name ] = self::resolve_default( $rule );
		}

		return $defaults;
	}

	/**
	 * Only the values that differ from their default, so a config sent
	 * back with page requests keeps the URL short. normalize() restores
	 * the rest.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function compact( $config ) {
		$defaults = self::defaults( $config['type'] ?? 'product' );

		return array_filter(
			(array) $config,
			fn( $value, $name ) => ! array_key_exists( $name, $defaults ) || $defaults[ $name ] !== $value,
			ARRAY_FILTER_USE_BOTH
		);
	}

	/**
	 * Apply defaults, validate enums and registry ids, clamp numbers and
	 * drop unknown keys. Never fails: an invalid value becomes the default.
	 *
	 * @param array $input Raw camelCase attributes. `type` => `category`
	 *                     gives a category slider config (spec 13).
	 *
	 * @since 1.0.0
	 *
	 * @return array Normalized config.
	 */
	public static function normalize( $input ) {
		$input  = is_array( $input ) ? $input : array();
		$type   = self::CATEGORY === ( $input['type'] ?? '' ) ? self::CATEGORY : 'product';
		$config = self::CATEGORY === $type ? array( 'type' => $type ) : array();

		foreach ( self::schema( $type ) as $name => $rule ) {
			$default = self::resolve_default( $rule );

			$present = array_key_exists( $name, $input );

			// An empty per-device value is a choice: inherit (spec 10).
			if ( $present && isset( $rule['inherits'] ) && ( null === $input[ $name ] || '' === $input[ $name ] ) ) {
				$config[ $name ] = null;
				continue;
			}

			if ( ! $present || null === $input[ $name ] ) {
				$config[ $name ] = $default;
				continue;
			}

			$config[ $name ] = self::sanitize_value( $input[ $name ], $rule, $default );
		}

		$config               = self::inherit_devices( $config, $type );
		$config['navigation'] = self::normalize_navigation( $config['navigation'] );

		if ( self::CATEGORY === $type ) {
			return self::apply_effect( $config );
		}

		$config['elements'] = self::normalize_elements( $config['elements'], $config['cardTemplate'] );

		// Switched off for the store, no slider shows it (spec 11).
		$config['quickView'] = $config['quickView'] && Quick_View::is_enabled();

		return self::apply_effect( $config );
	}

	/**
	 * Give empty per-device values the next larger device's value (spec 10
	 * §5), clamped to their own range so a layout never breaks. The schema
	 * lists tablet before mobile, so mobile inherits through tablet.
	 *
	 * @param array  $config Sanitized config; null means inherit.
	 * @param string $type   `product` or `category`.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	private static function inherit_devices( $config, $type ) {
		foreach ( self::schema( $type ) as $name => $rule ) {
			if ( isset( $rule['inherits'] ) && null === $config[ $name ] ) {
				$config[ $name ] = self::sanitize_value( $config[ $rule['inherits'] ], $rule, self::resolve_default( $rule ) );
			}
		}

		return $config;
	}

	/**
	 * Effects that stack the slides, such as fade, show one product at a
	 * time (spec 08 §4): force one column and no center or free mode. Only
	 * for layouts that use the carousel engine.
	 *
	 * @param array $config Sanitized config.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	private static function apply_effect( $config ) {
		$effect = Registry::find( Registry::EFFECTS, $config['effect'] );
		$layout = Registry::find( Registry::LAYOUTS, $config['layout'] );

		if ( empty( $effect['singleSlide'] ) || empty( $layout['isSlider'] ) || 'ticker' === $layout['id'] ) {
			return $config;
		}

		$config['columns']       = 1;
		$config['columnsTablet'] = 1;
		$config['columnsMobile'] = 1;
		$config['peek']          = 0.0;
		$config['peekMobile']    = 0.0;
		$config['centerMode']    = false;
		$config['freeMode']      = false;

		return $config;
	}

	/**
	 * Sanitize one value against its schema rule.
	 *
	 * @param mixed $value   Raw value.
	 * @param array $rule    Schema rule.
	 * @param mixed $default_value Resolved default.
	 *
	 * @since 1.0.0
	 *
	 * @return mixed
	 */
	private static function sanitize_value( $value, $rule, $default_value ) {
		switch ( $rule['type'] ) {
			case 'boolean':
				return self::to_bool( $value, $default_value );

			case 'integer':
			case 'number':
				if ( ! is_numeric( $value ) ) {
					return $default_value;
				}
				$value = 'integer' === $rule['type'] ? (int) round( (float) $value ) : (float) $value;
				if ( isset( $rule['min'] ) ) {
					$value = max( $rule['min'], $value );
				}
				if ( isset( $rule['max'] ) ) {
					$value = min( $rule['max'], $value );
				}
				if ( isset( $rule['precision'] ) ) {
					$value = round( $value, $rule['precision'] );
				}
				return $value;

			case 'array':
				if ( ! is_array( $value ) ) {
					return $default_value;
				}
				$items = array();
				foreach ( $value as $item ) {
					if ( isset( $rule['items'] ) && 'integer' === $rule['items'] ) {
						if ( is_numeric( $item ) && (int) $item > 0 ) {
							$items[] = (int) $item;
						}
					} elseif ( is_scalar( $item ) && '' !== (string) $item ) {
						$items[] = sanitize_key( (string) $item );
					}
				}
				return array_values( array_unique( $items ) );

			case 'object':
				return self::sanitize_object( $value, $rule, $default_value );

			case 'string':
			default:
				if ( ! is_scalar( $value ) ) {
					return $default_value;
				}
				$value = (string) $value;

				if ( isset( $rule['enum'] ) ) {
					return in_array( $value, $rule['enum'], true ) ? $value : $default_value;
				}

				if ( isset( $rule['registry'] ) ) {
					return Registry::fallback_id( $rule['registry'], $value );
				}

				if ( isset( $rule['format'] ) ) {
					return self::sanitize_css( trim( $value ), $rule['format'], $default_value );
				}

				return sanitize_text_field( $value );
		}
	}

	/**
	 * Sanitize an object: keys through sanitize_key(), values through the
	 * `values` rule. Values that end up empty are dropped. Without a
	 * `values` rule nothing is kept.
	 *
	 * @param mixed $value         Raw value.
	 * @param array $rule          Schema rule.
	 * @param array $default_value Resolved default.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	private static function sanitize_object( $value, $rule, $default_value ) {
		if ( is_object( $value ) ) {
			$value = get_object_vars( $value );
		}

		if ( ! is_array( $value ) ) {
			return $default_value;
		}

		$values = isset( $rule['values'] ) && is_array( $rule['values'] ) ? $rule['values'] : null;
		$object = array();

		foreach ( $value as $key => $item ) {
			$key = sanitize_key( (string) $key );

			if ( '' === $key || null === $values || null === $item ) {
				continue;
			}

			$item = self::sanitize_value( $item, $values, self::resolve_default( $values ) );

			if ( array() !== $item && '' !== $item ) {
				$object[ $key ] = $item;
			}
		}

		return $object;
	}

	/**
	 * Sanitize a string that is printed as a CSS value.
	 *
	 * Colors are hex (with optional alpha) or a theme palette color in the
	 * block editor's format, `var:preset|color|primary`. Lengths are a
	 * non-negative number with a unit; a plain number is in pixels.
	 *
	 * @param string $value         Trimmed raw value.
	 * @param string $format        `color` or `length`.
	 * @param string $default_value Value when invalid.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private static function sanitize_css( $value, $format, $default_value ) {
		if ( 'color' === $format ) {
			$valid = preg_match( '/^(#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})|var:preset\|color\|[\w-]+)$/iD', $value );

			return $valid ? $value : $default_value;
		}

		if ( ! preg_match( '/^(\d+|\d*\.\d+)(px|em|rem|%|vw|vh)?$/iD', $value, $matches ) ) {
			return $default_value;
		}

		return isset( $matches[2] ) ? $value : $value . 'px';
	}

	/**
	 * Keep only registered element ids, in the given order. Missing, empty
	 * or all-unknown lists fall back to the card template's defaults.
	 * Elements the template requires (`required`, e.g. Overlay's image) are
	 * always on: a list without one gets it first.
	 *
	 * @param string[] $elements      Ordered element ids.
	 * @param string   $card_template Card template id.
	 *
	 * @since 1.0.0
	 *
	 * @return string[]
	 */
	private static function normalize_elements( $elements, $card_template ) {
		$known    = Registry::get( Registry::CARD_ELEMENTS );
		$template = Registry::find( Registry::CARD_TEMPLATES, $card_template );
		$elements = array_values( array_filter( (array) $elements, fn( $id ) => isset( $known[ $id ] ) ) );

		if ( ! $elements ) {
			$elements = array_values( array_filter( (array) $template['elements'], fn( $id ) => isset( $known[ $id ] ) ) );
		}

		$missing = array_diff( (array) ( $template['required'] ?? array() ), $elements );

		return array_values( array_merge( array_filter( $missing, fn( $id ) => isset( $known[ $id ] ) ), $elements ) );
	}

	/**
	 * Keep only registered navigation types, in the given order. An empty
	 * list means no navigation; a list with only unknown ids (Pro types
	 * after Pro is deactivated) falls back to arrows and dots.
	 *
	 * @param string[] $types Ordered navigation type ids.
	 *
	 * @since 1.0.0
	 *
	 * @return string[]
	 */
	private static function normalize_navigation( $types ) {
		if ( ! $types ) {
			return array();
		}

		$registered = Registry::get( Registry::NAVIGATION );
		$known      = array_values( array_filter( $types, fn( $id ) => isset( $registered[ $id ] ) ) );

		return $known ? $known : Navigation::DEFAULT_TYPES;
	}

	/**
	 * Resolve a schema default, calling it when it is a callback.
	 *
	 * @param array $rule Schema rule.
	 *
	 * @since 1.0.0
	 *
	 * @return mixed
	 */
	private static function resolve_default( $rule ) {
		$default_value = $rule['default'] ?? null;

		return is_array( $default_value ) && is_callable( $default_value ) ? call_user_func( $default_value ) : $default_value;
	}

	/**
	 * Parse a boolean from the formats blocks and shortcodes use.
	 *
	 * @param mixed $value         Raw value.
	 * @param bool  $default_value Value when unparseable.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	private static function to_bool( $value, $default_value ) {
		if ( is_bool( $value ) ) {
			return $value;
		}

		$value = strtolower( trim( (string) $value ) );

		if ( in_array( $value, array( '1', 'true', 'yes', 'on' ), true ) ) {
			return true;
		}

		if ( in_array( $value, array( '0', 'false', 'no', 'off', '' ), true ) ) {
			return false;
		}

		return (bool) $default_value;
	}

	/**
	 * Default card template from WooCommerce > Settings > Product Slider.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function default_card_template() {
		$id = (string) get_option( 'salemint_product_slider_default_card_template', 'classic' );

		return Registry::has( Registry::CARD_TEMPLATES, $id ) ? $id : Registry::default_id( Registry::CARD_TEMPLATES );
	}

	/**
	 * Default label of the "All" filter tab.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function default_tabs_all_label() {
		return __( 'All', 'salemint-product-slider-blocks-for-woocommerce' );
	}

	/**
	 * Registered image sizes a card can use, plus `full`.
	 *
	 * @since 1.0.0
	 *
	 * @return string[]
	 */
	public static function image_sizes() {
		return array_values( array_unique( array_merge( get_intermediate_image_sizes(), array( 'woocommerce_thumbnail', 'full' ) ) ) );
	}

	/**
	 * Default image size from settings.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function default_image_size() {
		$size = (string) get_option( 'salemint_product_slider_image_size', 'woocommerce_thumbnail' );

		return in_array( $size, self::image_sizes(), true ) ? $size : 'woocommerce_thumbnail';
	}

	/**
	 * Whether card images load lazily (the "Lazy load images" setting).
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function lazy_load() {
		return ! in_array( get_option( 'salemint_product_slider_lazy_load', 'yes' ), array( 'no', false, 0, '0' ), true );
	}

	/**
	 * Default columns per device from settings (spec 10), clamped.
	 *
	 * @param string $device   desktop, tablet or mobile.
	 * @param int    $fallback Value when the option has none.
	 * @param int    $max      Upper bound for the device.
	 *
	 * @since 1.0.0
	 *
	 * @return int
	 */
	private static function default_columns( $device, $fallback, $max ) {
		$option = get_option( 'salemint_product_slider_default_columns', array() );
		$value  = is_array( $option ) && isset( $option[ $device ] ) && is_numeric( $option[ $device ] ) ? (int) $option[ $device ] : $fallback;

		return max( 1, min( $max, $value ) );
	}

	/**
	 * Default desktop columns.
	 *
	 * @since 1.0.0
	 *
	 * @return int
	 */
	public static function default_columns_desktop() {
		return self::default_columns( 'desktop', 4, 8 );
	}

	/**
	 * Default tablet columns.
	 *
	 * @since 1.0.0
	 *
	 * @return int
	 */
	public static function default_columns_tablet() {
		return self::default_columns( 'tablet', 2, 6 );
	}

	/**
	 * Default mobile columns.
	 *
	 * @since 1.0.0
	 *
	 * @return int
	 */
	public static function default_columns_mobile() {
		return self::default_columns( 'mobile', 1, 4 );
	}
}
