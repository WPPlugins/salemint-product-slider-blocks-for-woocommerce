<?php
/**
 * Class Shortcode
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider\Frontend;

use SaleMint\ProductSlider\Config;
use SaleMint\ProductSlider\Navigation;
use SaleMint\ProductSlider\Renderer;

defined( 'ABSPATH' ) || exit;

/**
 * The [salemint_product_slider] shortcode (spec 02). Every block attribute
 * is accepted under its snake_case name (Config::shortcode_names()), and
 * the markup comes from the same Renderer as the block.
 */
class Shortcode {

	/**
	 * Shortcode tag.
	 *
	 * @since 1.0.0
	 */
	const TAG = 'salemint_product_slider';

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_shortcode( self::TAG, array( $this, 'render' ) );
	}

	/**
	 * Render the shortcode.
	 *
	 * @param array|string $atts    Shortcode attributes.
	 * @param string       $content Enclosed content (unused).
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function render( $atts, $content = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Core passes the enclosed content; the shortcode is self-closing.
		// Every pair defaults to null, so an attribute the shortcode omits
		// stays absent (and gets its schema default) after the core
		// shortcode_atts_salemint_product_slider filter runs.
		$names = array_merge( array_values( Config::shortcode_names() ), Navigation::DEFAULT_TYPES ); // `arrows` and `dots` are shorthands.
		$pairs = array_fill_keys( $names, null );
		$atts  = shortcode_atts( $pairs, is_array( $atts ) ? $atts : array(), self::TAG );

		return self::output( array_filter( $atts, fn( $value ) => null !== $value ) );
	}

	/**
	 * Render a slider from shortcode-style args. Shared by the shortcode
	 * and the `salemint_product_slider( $args )` PHP helper.
	 *
	 * @param array $args Shortcode attributes, snake_case or camelCase.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function output( array $args ) {
		$config = Config::normalize( Config::from_shortcode( $args ) );

		if ( '' === (string) $config['sliderId'] ) {
			$config['sliderId'] = self::derived_slider_id( $config );
		}

		return Renderer::render( $config );
	}

	/**
	 * Stable id for a shortcode without `slider_id`: `sc-` + the first 8
	 * characters of md5( post id + normalized config ) (spec 01 §5).
	 *
	 * @param array $config Normalized config with an empty sliderId.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function derived_slider_id( array $config ) {
		$config['sliderId'] = '';

		return 'sc-' . substr( md5( (int) get_the_ID() . wp_json_encode( $config ) ), 0, 8 );
	}

	/**
	 * Shortcode output when WooCommerce is not active: nothing, or an HTML
	 * comment when WP_DEBUG is on (spec 02 §3).
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function unavailable() {
		return defined( 'WP_DEBUG' ) && WP_DEBUG ? '<!-- salemint_product_slider: WooCommerce required -->' : '';
	}
}
