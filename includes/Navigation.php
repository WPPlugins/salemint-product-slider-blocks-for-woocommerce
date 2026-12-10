<?php
/**
 * Carousel navigation: arrows and dots.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider;

defined( 'ABSPATH' ) || exit;

/**
 * Markup of the navigation types in a config (spec 09). Each type is a
 * registry item whose callback returns markup per slot of the slider:
 * `before` and `after` the track (inside the viewport) or `below` it. The
 * view module registers the behavior with
 * `salemint.productSlider.registerNavigation()`.
 */
class Navigation {

	/**
	 * Slots a navigation type can fill.
	 *
	 * @since 1.0.0
	 */
	const SLOTS = array( 'before', 'after', 'below' );

	/**
	 * Navigation types a slider has unless it says otherwise.
	 *
	 * @since 1.0.0
	 */
	const DEFAULT_TYPES = array( 'arrows', 'dots' );

	/**
	 * Arrow positions, value => label.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function arrow_positions() {
		$positions = array(
			'sides-inside'  => __( 'Sides, over the products', 'salemint-product-slider-blocks-for-woocommerce' ),
			'sides-outside' => __( 'Sides, outside the products', 'salemint-product-slider-blocks-for-woocommerce' ),
			'top-right'     => __( 'Top right', 'salemint-product-slider-blocks-for-woocommerce' ),
			'bottom-center' => __( 'Bottom center', 'salemint-product-slider-blocks-for-woocommerce' ),
		);

		/**
		 * Filters the arrow positions. A new position gets the root class
		 * `salemint-ps--arrows-{value}`.
		 *
		 * @param array $positions Value => label.
		 *
		 * @since 1.0.0
		 */
		return (array) apply_filters( 'salemint_product_slider_arrow_positions', $positions );
	}

	/**
	 * Markup of every navigation type in the config, joined per slot in the
	 * order of `navigation`.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return array Slot => markup.
	 */
	public static function render( $config ) {
		$slots = array_fill_keys( self::SLOTS, '' );

		foreach ( (array) $config['navigation'] as $id ) {
			$type = Registry::get( Registry::NAVIGATION )[ $id ] ?? array();

			if ( empty( $type['render_callback'] ) || ! is_callable( $type['render_callback'] ) ) {
				continue;
			}

			$markup = (array) call_user_func( $type['render_callback'], $config );

			foreach ( self::SLOTS as $slot ) {
				$slots[ $slot ] .= (string) ( $markup[ $slot ] ?? '' );
			}
		}

		foreach ( $slots as $slot => $html ) {
			/**
			 * Filters the navigation markup of one slot of a slider.
			 *
			 * @param string $html   Markup; may be empty.
			 * @param string $slot   `before`, `after` or `below` the track.
			 * @param array  $config Normalized config.
			 *
			 * @since 1.0.0
			 */
			$slots[ $slot ] = (string) apply_filters( 'salemint_product_slider_navigation_html', $html, $slot, $config );
		}

		return $slots;
	}

	/**
	 * Previous and next buttons.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return array Slot => markup.
	 */
	public static function render_arrows( $config ) {
		$categories = Config::CATEGORY === ( $config['type'] ?? '' );
		$previous   = $categories ? __( 'Previous categories', 'salemint-product-slider-blocks-for-woocommerce' ) : __( 'Previous products', 'salemint-product-slider-blocks-for-woocommerce' );
		$next       = $categories ? __( 'Next categories', 'salemint-product-slider-blocks-for-woocommerce' ) : __( 'Next products', 'salemint-product-slider-blocks-for-woocommerce' );

		return array(
			'before' => self::arrow( $config, 'prev', $previous, 'M15 6l-6 6 6 6' ),
			'after'  => self::arrow( $config, 'next', $next, 'M9 6l6 6-6 6' ),
		);
	}

	/**
	 * The dot list. The view module adds one button per page, because the
	 * number of pages depends on the width of the slider.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return array Slot => markup.
	 */
	public static function render_dots( $config ) {
		return array(
			'below' => self::template( $config, array( 'type' => 'dots' ) ),
		);
	}

	/**
	 * One arrow button.
	 *
	 * @param array  $config    Normalized config.
	 * @param string $direction `prev` or `next`.
	 * @param string $label     Accessible name.
	 * @param string $path      Path of the default icon.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private static function arrow( $config, $direction, $label, $path ) {
		$svg = '<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="' . $path . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

		/**
		 * Filters an arrow's icon. The output is printed unescaped, so
		 * return trusted or sanitized markup. Right-to-left sliders mirror
		 * the icon with CSS.
		 *
		 * @param string $svg       Icon markup.
		 * @param string $direction `prev` or `next`.
		 * @param array  $config    Normalized config.
		 *
		 * @since 1.0.0
		 */
		$icon = (string) apply_filters( 'salemint_product_slider_arrow_icon', $svg, $direction, $config );

		return self::template(
			$config,
			array(
				'type'      => 'arrow',
				'direction' => $direction,
				'label'     => $label,
				'icon'      => $icon,
			)
		);
	}

	/**
	 * Render the navigation template.
	 *
	 * @param array $config Normalized config.
	 * @param array $args   Template variables.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private static function template( $config, $args ) {
		return salemint_product_slider_get_template_html( 'layouts/partials/navigation.php', array( 'config' => $config ) + $args );
	}
}
