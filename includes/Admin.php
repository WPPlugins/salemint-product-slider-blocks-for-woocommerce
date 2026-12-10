<?php
/**
 * The admin class
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider;

defined( 'ABSPATH' ) || exit;

/**
 * The admin class
 */
class Admin {

	/**
	 * Initialize the class.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->dispatch_actions();

		add_filter( 'woocommerce_get_settings_pages', array( $this, 'register_settings_page' ) );
	}

	/**
	 * Instantiate admin-only classes.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function dispatch_actions() {
		new Admin\System_Status();
		new Admin\Cache_Tools();
		new Admin\Upsell();
	}

	/**
	 * Register the WooCommerce > Settings > Product Slider tab.
	 *
	 * @param array $pages WooCommerce settings pages.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function register_settings_page( $pages ) {
		$pages[] = new Admin\Settings();

		return $pages;
	}
}
