<?php
/**
 * Scripts and Styles Class.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider;

defined( 'ABSPATH' ) || exit;

/**
 * Registers every script, script module and style in one place. Feature
 * classes only enqueue registered handles.
 */
class Assets {

	/**
	 * Front-end stylesheet handle (slider, layouts and cards).
	 *
	 * @since 1.0.0
	 */
	const STYLE = 'salemint-product-slider';

	/**
	 * Inline-only style for the critical CSS of sliders rendered after
	 * `wp_head` (see Renderer). It has no file: the rules are added with
	 * wp_add_inline_style() when a late slider needs them.
	 *
	 * @since 1.0.0
	 */
	const CRITICAL_STYLE = 'salemint-product-slider-critical';

	/**
	 * Front-end view script module id. Pro modules import it by this id.
	 *
	 * @since 1.0.0
	 */
	const VIEW_MODULE = '@salemint/product-slider';

	/**
	 * Assets constructor. Runs on `init`, so handles exist before blocks
	 * are registered and before any enqueue hook.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->register();

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_for_queried_post' ) );

		// A slider added in Elementor's editor is rendered by AJAX, which
		// can't add assets to the preview that is already open (spec 15).
		add_action( 'elementor/preview/enqueue_styles', array( __CLASS__, 'enqueue_frontend' ) );
	}

	/**
	 * Register our app scripts, script modules and styles.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register() {
		$this->register_scripts( $this->get_scripts() );
		$this->register_script_modules( $this->get_script_modules() );
		$this->register_styles( $this->get_styles() );

		// Container query widths changed by the breakpoints filter (spec 10).
		$breakpoints = Breakpoints::css();
		if ( $breakpoints ) {
			wp_add_inline_style( self::STYLE, $breakpoints );
		}
	}

	/**
	 * Enqueue the front-end style and view module. Safe to call many times;
	 * WordPress prints each handle once.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function enqueue_frontend() {
		wp_enqueue_style( self::STYLE );
		wp_enqueue_script_module( self::VIEW_MODULE );
	}

	/**
	 * In classic themes post content renders after wp_head, so a style
	 * enqueued at render time would print in the footer. Enqueue early when
	 * the queried post contains a slider block or shortcode, to style it on
	 * first paint. Sliders found later (widgets, page builders) get the
	 * Renderer's inline critical CSS instead.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function enqueue_for_queried_post() {
		if ( ! is_singular() ) {
			return;
		}

		$post = get_post( get_queried_object_id() );

		if ( ! $post ) {
			return;
		}

		$content = (string) $post->post_content;

		if (
			has_block( Blocks::PRODUCT_SLIDER, $post )
			|| has_block( Blocks::CATEGORY_SLIDER, $post )
			|| has_shortcode( $content, Frontend\Shortcode::TAG )
			|| has_shortcode( $content, Frontend\Category_Shortcode::TAG )
		) {
			self::enqueue_frontend();
		}
	}

	/**
	 * Register scripts
	 *
	 * @param array $scripts Scripts keyed by handle.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function register_scripts( $scripts ) {
		foreach ( $scripts as $handle => $script ) {
			$deps      = isset( $script['deps'] ) ? $script['deps'] : array();
			$in_footer = isset( $script['in_footer'] ) ? $script['in_footer'] : true;
			$version   = isset( $script['version'] ) ? $script['version'] : SALEMINT_PRODUCT_SLIDER_VERSION;

			wp_register_script( $handle, $script['src'], $deps, $version, $in_footer );
		}
	}

	/**
	 * Register script modules
	 *
	 * @param array $modules Modules keyed by id.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function register_script_modules( $modules ) {
		foreach ( $modules as $id => $module ) {
			$deps    = isset( $module['deps'] ) ? $module['deps'] : array();
			$version = isset( $module['version'] ) ? $module['version'] : SALEMINT_PRODUCT_SLIDER_VERSION;

			wp_register_script_module( $id, $module['src'], $deps, $version );
		}
	}

	/**
	 * Register styles
	 *
	 * @param array $styles Styles keyed by handle.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private function register_styles( $styles ) {
		foreach ( $styles as $handle => $style ) {
			$deps    = isset( $style['deps'] ) ? $style['deps'] : array();
			$version = isset( $style['version'] ) ? $style['version'] : SALEMINT_PRODUCT_SLIDER_VERSION;

			wp_register_style( $handle, $style['src'], $deps, $version );

			if ( ! empty( $style['rtl'] ) ) {
				wp_style_add_data( $handle, 'rtl', 'replace' );
			}
		}
	}

	/**
	 * Read a wp-scripts `*.asset.php` file from build/.
	 *
	 * @param string $path Path relative to build/, without `.asset.php`.
	 *
	 * @since 1.0.0
	 *
	 * @return array `dependencies` and `version`.
	 */
	private function build_asset( $path ) {
		$file  = SALEMINT_PRODUCT_SLIDER_PATH . '/build/' . $path . '.asset.php';
		$asset = file_exists( $file ) ? require $file : array();

		return array(
			'dependencies' => isset( $asset['dependencies'] ) ? (array) $asset['dependencies'] : array(),
			'version'      => isset( $asset['version'] ) ? (string) $asset['version'] : SALEMINT_PRODUCT_SLIDER_VERSION,
		);
	}

	/**
	 * Get all registered scripts. Block editor scripts are registered from
	 * block.json.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function get_scripts() {
		return array();
	}

	/**
	 * Get all registered script modules.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function get_script_modules() {
		$view = $this->build_asset( 'view/index' );

		return array(
			self::VIEW_MODULE => array(
				'src'     => SALEMINT_PRODUCT_SLIDER_URL . '/build/view/index.js',
				'deps'    => $view['dependencies'],
				'version' => $view['version'],
			),
		);
	}

	/**
	 * Get registered styles
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function get_styles() {
		$block = $this->build_asset( 'blocks/product-slider/index' );

		return array(
			self::STYLE                => array(
				'src'     => SALEMINT_PRODUCT_SLIDER_URL . '/build/blocks/product-slider/style-index.css',
				'version' => $block['version'],
				'rtl'     => true,
			),
			self::CRITICAL_STYLE       => array(
				'src' => false,
			),
			Admin\Upsell::STYLE_HANDLE => array(
				'src' => SALEMINT_PRODUCT_SLIDER_URL . '/assets/css/admin-upsell.css',
			),
		);
	}
}
