<?php
/**
 * Class Category_Shortcode
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider\Frontend;

use SaleMint\ProductSlider\Config;
use SaleMint\ProductSlider\Navigation;
use SaleMint\ProductSlider\Renderer;

defined( 'ABSPATH' ) || exit;

/**
 * The [salemint_product_category_slider] shortcode (spec 13), normalized
 * like the product slider shortcode (spec 02).
 */
class Category_Shortcode {

	/**
	 * Shortcode tag.
	 *
	 * @since 1.0.0
	 */
	const TAG = 'salemint_product_category_slider';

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
		$names = array_merge( array_values( Config::shortcode_names( Config::CATEGORY ) ), Navigation::DEFAULT_TYPES ); // `arrows` and `dots` are shorthands.
		$atts  = shortcode_atts( array_fill_keys( $names, null ), is_array( $atts ) ? $atts : array(), self::TAG );
		$atts  = array_filter( $atts, fn( $value ) => null !== $value );

		$config = Config::normalize( Config::from_shortcode( $atts, Config::CATEGORY ) );

		if ( '' === (string) $config['sliderId'] ) {
			$config['sliderId'] = Shortcode::derived_slider_id( $config );
		}

		return Renderer::render( $config );
	}
}
