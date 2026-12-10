<?php
/**
 * Block registration.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the dynamic blocks, the bundled block patterns and the data the
 * block editor needs (spec 01).
 */
class Blocks {

	/**
	 * Product Slider block name.
	 *
	 * @since 1.0.0
	 */
	const PRODUCT_SLIDER = 'salemint/product-slider';

	/**
	 * Product Category Slider block name (spec 13).
	 *
	 * @since 1.0.0
	 */
	const CATEGORY_SLIDER = 'salemint/product-category-slider';

	/**
	 * Block pattern category.
	 *
	 * @since 1.0.0
	 */
	const PATTERN_CATEGORY = 'salemint-product-slider';

	/**
	 * Constructor. Runs on `init`.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->register_blocks();
		$this->register_patterns();

		add_action( 'enqueue_block_editor_assets', array( $this, 'editor_data' ) );
	}

	/**
	 * Register the blocks from their built block.json.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register_blocks() {
		foreach ( array( 'product-slider', 'product-category-slider' ) as $name ) {
			$dir = SALEMINT_PRODUCT_SLIDER_PATH . '/build/blocks/' . $name;

			if ( file_exists( $dir . '/block.json' ) ) {
				register_block_type( $dir );
			}
		}
	}

	/**
	 * Register the pattern category and the bundled patterns.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register_patterns() {
		register_block_pattern_category(
			self::PATTERN_CATEGORY,
			array( 'label' => __( 'Product Slider', 'salemint-product-slider-blocks-for-woocommerce' ) )
		);

		foreach ( self::patterns() as $name => $pattern ) {
			register_block_pattern( $name, $pattern );
		}
	}

	/**
	 * Bundled patterns, keyed by pattern name.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function patterns() {
		$patterns = array(
			'salemint-product-slider/best-sellers-carousel' => array(
				'title'      => __( 'Best sellers carousel', 'salemint-product-slider-blocks-for-woocommerce' ),
				'attributes' => array(
					'layout'  => 'carousel',
					'source'  => 'best-selling',
					'heading' => __( 'Best sellers', 'salemint-product-slider-blocks-for-woocommerce' ),
				),
			),
			'salemint-product-slider/new-arrivals-grid' => array(
				'title'      => __( 'New arrivals grid', 'salemint-product-slider-blocks-for-woocommerce' ),
				'attributes' => array(
					'layout'  => 'grid',
					'source'  => 'latest',
					'heading' => __( 'New arrivals', 'salemint-product-slider-blocks-for-woocommerce' ),
				),
			),
			'salemint-product-slider/on-sale-ticker'    => array(
				'title'      => __( 'On sale ticker', 'salemint-product-slider-blocks-for-woocommerce' ),
				'attributes' => array(
					'layout'  => 'ticker',
					'source'  => 'on-sale',
					'heading' => __( 'On sale', 'salemint-product-slider-blocks-for-woocommerce' ),
				),
			),
		);

		/**
		 * Filters the bundled block patterns. Each item has a `title` and
		 * either block `attributes` or raw `content`.
		 *
		 * @param array $patterns Patterns keyed by pattern name.
		 *
		 * @since 1.0.0
		 */
		$patterns = (array) apply_filters( 'salemint_product_slider_block_patterns', $patterns );

		$registered = array();
		foreach ( $patterns as $name => $pattern ) {
			if ( empty( $pattern['title'] ) ) {
				continue;
			}

			if ( empty( $pattern['content'] ) ) {
				$pattern['content'] = sprintf(
					'<!-- wp:%1$s %2$s /-->',
					self::PRODUCT_SLIDER,
					wp_json_encode( (object) ( $pattern['attributes'] ?? array() ) )
				);
			}

			$registered[ $name ] = array(
				'title'      => $pattern['title'],
				'content'    => $pattern['content'],
				'categories' => array( self::PATTERN_CATEGORY ),
				'blockTypes' => array( self::PRODUCT_SLIDER ),
			);
		}

		return $registered;
	}

	/**
	 * Data the editor needs: registry items (so it can detect ids that fall
	 * back, e.g. after Pro is deactivated), defaults, the query keys and the
	 * shortcode attribute names for "Copy shortcode" (spec 02).
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function editor_settings() {
		$layouts = array();
		foreach ( Registry::get( Registry::LAYOUTS ) as $id => $layout ) {
			$layouts[] = array(
				'id'       => $id,
				'label'    => $layout['label'] ?? $id,
				'isSlider' => ! empty( $layout['isSlider'] ),
				'supports' => array_values( (array) ( $layout['supports'] ?? array() ) ),
				'badge'    => (string) ( $layout['badge'] ?? '' ),
			);
		}

		$sources = array();
		foreach ( Registry::get( Registry::SOURCES ) as $id => $source ) {
			$sources[] = array(
				'id'          => $id,
				'label'       => $source['label'] ?? $id,
				'description' => $source['description'] ?? '',
				'termFilter'  => ! empty( $source['termFilter'] ),
				'fixedOrder'  => ! empty( $source['fixedOrder'] ),
				'contextual'  => ! empty( $source['contextual'] ),
				'badge'       => (string) ( $source['badge'] ?? '' ),
				'hidden'      => ! empty( $source['hidden'] ),
			);
		}

		$orderby = array();
		foreach ( Query_Controls::orderby_options() as $value => $label ) {
			$orderby[] = array(
				'value' => (string) $value,
				'label' => (string) $label,
			);
		}

		$templates = array();
		foreach ( Registry::get( Registry::CARD_TEMPLATES ) as $id => $template ) {
			$templates[] = array(
				'id'       => $id,
				'label'    => $template['label'] ?? $id,
				'elements' => array_values( (array) ( $template['elements'] ?? array() ) ),
				'required' => array_values( (array) ( $template['required'] ?? array() ) ),
				'badge'    => (string) ( $template['badge'] ?? '' ),
			);
		}

		$elements = array();
		foreach ( Registry::get( Registry::CARD_ELEMENTS ) as $id => $element ) {
			$elements[] = array(
				'id'    => $id,
				'label' => $element['label'] ?? $id,
				'zone'  => $element['zone'] ?? 'body',
			);
		}

		$pagination = array();
		foreach ( Registry::get( Registry::PAGINATION ) as $id => $type ) {
			$pagination[] = array(
				'id'    => $id,
				'label' => $type['label'] ?? $id,
			);
		}

		$effects = array();
		foreach ( Registry::get( Registry::EFFECTS ) as $id => $effect ) {
			$effects[] = array(
				'id'          => $id,
				'label'       => $effect['label'] ?? $id,
				'singleSlide' => ! empty( $effect['singleSlide'] ),
			);
		}

		$navigation = array();
		foreach ( Registry::get( Registry::NAVIGATION ) as $id => $type ) {
			$navigation[] = array(
				'id'    => $id,
				'label' => $type['label'] ?? $id,
			);
		}

		$arrow_positions = array();
		foreach ( Navigation::arrow_positions() as $value => $label ) {
			$arrow_positions[] = array(
				'value' => (string) $value,
				'label' => (string) $label,
			);
		}

		$category_templates = array();
		foreach ( Registry::get( Registry::CATEGORY_TEMPLATES ) as $id => $template ) {
			$category_templates[] = array(
				'id'    => $id,
				'label' => $template['label'] ?? $id,
			);
		}

		return array(
			'restNamespace'   => Api::REST_NAMESPACE,
			'proUrl'          => salemint_product_slider_pro_url(),
			'proLayoutsUrl'   => salemint_product_slider_pro_url( 'layouts' ),
			'isBlockTheme'    => wp_is_block_theme(),
			'paginationTypes' => $pagination,
			'layouts'         => $layouts,
			'effects'         => $effects,
			'navigationTypes' => $navigation,
			'arrowPositions'  => $arrow_positions,
			'sources'         => $sources,
			'orderByOptions'  => $orderby,
			'store'           => array(
				'reviewsEnabled'  => 'yes' === get_option( 'woocommerce_enable_reviews', 'yes' ),
				'hidesOutOfStock' => 'yes' === get_option( 'woocommerce_hide_out_of_stock_items', 'no' ),
				'redirectsToCart' => 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ),
			),
			'cardTemplates'   => $templates,
			'cardElements'    => $elements,
			'imageSizes'      => Config::image_sizes(),
			'quickView'       => array(
				'enabled'  => Quick_View::is_enabled(),
				'label'    => Quick_View::option( 'label' ),
				'position' => Quick_View::option( 'position' ),
			),
			'breakpointClass' => Breakpoints::is_custom() ? Breakpoints::CUSTOM_CLASS : '',
			'defaults'        => Config::defaults(),
			'queryKeys'       => Config::query_keys(),
			'fallbackIds'     => Registry::DEFAULTS,
			'layoutFallbacks' => Registry::LAYOUT_FALLBACKS,
			'shortcode'       => array(
				'tag'     => Frontend\Shortcode::TAG,
				'names'   => Config::shortcode_names(),
				'devices' => Config::device_groups(),
			),
			// What differs for the category slider block (spec 13).
			'category'        => array(
				'templates' => $category_templates,
				'defaults'  => Config::defaults( Config::CATEGORY ),
				'queryKeys' => Config::query_keys( Config::CATEGORY ),
				'shortcode' => array(
					'tag'     => Frontend\Category_Shortcode::TAG,
					'names'   => Config::shortcode_names( Config::CATEGORY ),
					'devices' => Config::device_groups( Config::CATEGORY ),
				),
			),
		);
	}

	/**
	 * Print the editor settings before each block's editor script.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function editor_data() {
		$data = '';

		foreach ( array( self::PRODUCT_SLIDER, self::CATEGORY_SLIDER ) as $name ) {
			$block = \WP_Block_Type_Registry::get_instance()->get_registered( $name );

			if ( ! $block || empty( $block->editor_script_handles ) ) {
				continue;
			}

			$handle = $block->editor_script_handles[0];
			$data   = $data ? $data : 'window.salemintProductSliderEditor = ' . wp_json_encode( self::editor_settings() ) . ';';

			wp_add_inline_script( $handle, $data, 'before' );
			wp_set_script_translations( $handle, 'salemint-product-slider-blocks-for-woocommerce' );
		}
	}
}
