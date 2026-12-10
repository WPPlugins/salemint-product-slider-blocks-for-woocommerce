<?php
/**
 * REST API bootstrap.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider;

defined( 'ABSPATH' ) || exit;

/**
 * Class Api
 */
class Api {

	/**
	 * REST namespace shared by Free and Pro routes.
	 *
	 * @since 1.0.0
	 */
	const REST_NAMESPACE = 'salemint-product-slider/v1';

	/**
	 * Initialize the class.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_api' ) );
	}

	/**
	 * Register the REST routes. Controllers live in includes/API/.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register_api() {
		( new API\Products_Controller() )->register_routes();
		( new API\Quick_View_Controller() )->register_routes();
		( new API\Categories_Controller() )->register_routes();
	}

	/**
	 * `Cache-Control` of the public GET routes.
	 *
	 * Currency switchers price by session or cookie, so with one active the
	 * responses must not be shared between visitors (spec 15).
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function cache_control() {
		// WOOCS, CURCY and WPML multi-currency.
		$switcher = class_exists( 'WOOCS', false )
			|| defined( 'WOOMULTI_CURRENCY_F_VERSION' )
			|| ( function_exists( 'wcml_is_multi_currency_on' ) && wcml_is_multi_currency_on() );

		/**
		 * Filters whether the public REST responses may be cached and shared.
		 *
		 * @param bool $cacheable False when a known currency switcher is active.
		 *
		 * @since 1.0.0
		 */
		return apply_filters( 'salemint_product_slider_rest_cacheable', ! $switcher )
			? 'public, max-age=300'
			: 'private, no-store';
	}
}
