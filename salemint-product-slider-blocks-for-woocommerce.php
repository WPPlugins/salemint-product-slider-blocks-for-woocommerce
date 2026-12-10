<?php
/**
 * Plugin Name: Product Slider Blocks for WooCommerce — SaleMint
 * Plugin URI: https://wordpress.org/plugins/salemint-product-slider-blocks-for-woocommerce/
 * Description: Product slider, carousel, grid and ticker blocks for WooCommerce.
 * Version: 1.0.0
 * Author: Istiaq Nirab
 * Author URI: https://nirab.me
 * Requires at least: 6.5
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * WC requires at least: 8.2
 * WC tested up to: 11.3
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: salemint-product-slider-blocks-for-woocommerce
 *
 * @package SaleMint\ProductSlider
 */

/**
 * Copyright (c) 2026 Istiaq Nirab (email: hello@salemint.io). All rights reserved.
 *
 * Released under the GPL license
 * http://www.opensource.org/licenses/gpl-license.php
 *
 * This is an add-on for WordPress
 * http://wordpress.org/
 *
 * **********************************************************************
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin St, Fifth Floor, Boston, MA  02110-1301  USA
 * **********************************************************************
 */

// Don't call the file directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Checked before anything loads: older PHP can't parse the rest. This file
// must stay valid PHP 7.
if ( version_compare( PHP_VERSION, '8.0', '<' ) ) {
	add_action(
		'admin_notices',
		static function () {
			if ( current_user_can( 'activate_plugins' ) ) {
				printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html__( 'SaleMint Product Slider needs PHP 8.0 or later.', 'salemint-product-slider-blocks-for-woocommerce' ) );
			}
		}
	);
	return;
}

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/includes/functions.php';

/**
 * SaleMint_Product_Slider class
 *
 * @class SaleMint_Product_Slider The class that holds the entire SaleMint_Product_Slider plugin
 */
final class SaleMint_Product_Slider {
	/**
	 * Plugin version
	 *
	 * @var string
	 *
	 * @since 1.0.0
	 */
	const VERSION = '1.0.0';

	/**
	 * Holds various class instances.
	 *
	 * @var array
	 *
	 * @since 1.0.0
	 */
	private $container = array();

	/**
	 * The unmet requirement, see Requirements::unmet(); null until checked.
	 *
	 * @var string|null
	 *
	 * @since 1.0.0
	 */
	private $unmet = null;

	/**
	 * Constructor for the SaleMint_Product_Slider class.
	 *
	 * Sets up all the appropriate hooks and actions
	 * within our plugin.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {
		$this->define_constants();

		register_activation_hook( __FILE__, array( $this, 'activate' ) );
		register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );

		add_action( 'before_woocommerce_init', array( $this, 'declare_wc_compatibility' ) );
		add_action( 'plugins_loaded', array( $this, 'init_plugin' ) );
	}

	/**
	 * Declare compatibility with WooCommerce's High-Performance Order
	 * Storage (HPOS), the Cart and Checkout blocks and the product block
	 * editor. The plugin only reads products, never orders.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function declare_wc_compatibility() {
		if ( ! class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			return;
		}

		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'product_block_editor', __FILE__, true );
	}

	/**
	 * Initializes the SaleMint_Product_Slider() class.
	 *
	 * Checks for an existing SaleMint_Product_Slider() instance
	 * and if it doesn't find one, creates it.
	 *
	 * @since 1.0.0
	 *
	 * @return SaleMint_Product_Slider|bool
	 */
	public static function init() {
		static $instance = false;

		if ( ! $instance ) {
			$instance = new SaleMint_Product_Slider();
		}

		return $instance;
	}

	/**
	 * Magic getter to bypass referencing plugin.
	 *
	 * @param string $prop Property name.
	 *
	 * @since 1.0.0
	 *
	 * @return mixed
	 */
	public function __get( $prop ) {
		if ( array_key_exists( $prop, $this->container ) ) {
			return $this->container[ $prop ];
		}

		return $this->{$prop};
	}

	/**
	 * Magic isset to bypass referencing plugin.
	 *
	 * @param string $prop Property name.
	 *
	 * @since 1.0.0
	 *
	 * @return mixed
	 */
	public function __isset( $prop ) {
		return isset( $this->{$prop} ) || isset( $this->container[ $prop ] );
	}

	/**
	 * Define the constants.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function define_constants() {
		define( 'SALEMINT_PRODUCT_SLIDER_VERSION', self::VERSION );
		define( 'SALEMINT_PRODUCT_SLIDER_FILE', __FILE__ );
		define( 'SALEMINT_PRODUCT_SLIDER_PATH', dirname( SALEMINT_PRODUCT_SLIDER_FILE ) );
		define( 'SALEMINT_PRODUCT_SLIDER_INCLUDES', SALEMINT_PRODUCT_SLIDER_PATH . '/includes' );
		define( 'SALEMINT_PRODUCT_SLIDER_URL', plugins_url( '', SALEMINT_PRODUCT_SLIDER_FILE ) );
		define( 'SALEMINT_PRODUCT_SLIDER_ASSETS', SALEMINT_PRODUCT_SLIDER_URL . '/assets' );
		define( 'SALEMINT_PRODUCT_SLIDER_TEMPLATE_PATH', SALEMINT_PRODUCT_SLIDER_PATH . '/templates/' );
	}

	/**
	 * Load the plugin after all plugins are loaded.
	 *
	 * Bails out with an admin notice instead of booting when WordPress or
	 * WooCommerce is too old or WooCommerce is not active.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function init_plugin() {
		$this->unmet = SaleMint\ProductSlider\Requirements::unmet(
			get_bloginfo( 'version' ),
			class_exists( 'WooCommerce' ) && defined( 'WC_VERSION' ) ? WC_VERSION : null
		);

		if ( '' !== $this->unmet ) {
			add_action( 'admin_notices', array( $this, 'requirement_notice' ) );

			// Keep shortcodes in content from printing as raw text (spec 02 §3).
			add_shortcode( SaleMint\ProductSlider\Frontend\Shortcode::TAG, array( SaleMint\ProductSlider\Frontend\Shortcode::class, 'unavailable' ) );
			add_shortcode( SaleMint\ProductSlider\Frontend\Category_Shortcode::TAG, array( SaleMint\ProductSlider\Frontend\Shortcode::class, 'unavailable' ) );
			return;
		}

		$this->includes();
		$this->init_hooks();
	}

	/**
	 * Show the one admin notice about an unmet requirement.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function requirement_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$notice = SaleMint\ProductSlider\Requirements::notice( (string) $this->unmet );

		printf(
			'<div class="notice notice-error"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html( $notice['message'] ),
			esc_url( $notice['url'] ),
			esc_html( $notice['action'] )
		);
	}

	/**
	 * Whether the requirements were met and the plugin loaded.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public function is_ready() {
		return '' === $this->unmet;
	}

	/**
	 * Run the installer on activation.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function activate() {
		$installer = new SaleMint\ProductSlider\Installer();
		$installer->run();
	}

	/**
	 * Placeholder for deactivation function.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function deactivate() {
	}

	/**
	 * Include the required files.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function includes() {
		if ( $this->is_request( 'admin' ) ) {
			$this->container['admin'] = new SaleMint\ProductSlider\Admin();
		}

		if ( $this->is_request( 'frontend' ) ) {
			$this->container['frontend'] = new SaleMint\ProductSlider\Frontend();
		}
	}

	/**
	 * Initialize the hooks.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function init_hooks() {
		add_action( 'init', array( $this, 'init_classes' ) );
	}

	/**
	 * Instantiate the required classes.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function init_classes() {
		$this->container['cache']  = new SaleMint\ProductSlider\Cache();
		$this->container['api']    = new SaleMint\ProductSlider\Api();
		$this->container['assets'] = new SaleMint\ProductSlider\Assets();
		$this->container['blocks'] = new SaleMint\ProductSlider\Blocks();

		// In every request type: page builders also render shortcodes in
		// admin requests, e.g. Elementor's editor (spec 15).
		new SaleMint\ProductSlider\Frontend\Shortcode();
		new SaleMint\ProductSlider\Frontend\Category_Shortcode();
	}

	/**
	 * What type of request is this?
	 *
	 * @param string $type admin, ajax, rest, cron or frontend.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	private function is_request( $type ) {
		switch ( $type ) {
			case 'admin':
				return is_admin();

			case 'ajax':
				return defined( 'DOING_AJAX' );

			case 'rest':
				return defined( 'REST_REQUEST' );

			case 'cron':
				return defined( 'DOING_CRON' );

			case 'frontend':
				return ( ! is_admin() || defined( 'DOING_AJAX' ) ) && ! defined( 'DOING_CRON' );
		}

		return false;
	}
} // SaleMint_Product_Slider

/**
 * Without arguments, return the main plugin instance. With an array of
 * args, render a slider and return its markup (spec 02): the args are the
 * shortcode's attributes, in snake_case or camelCase, e.g.
 * `echo salemint_product_slider( array( 'source' => 'on-sale', 'per_page' => 6 ) );`
 *
 * @param array|null $args Slider args, or null for the plugin instance.
 *
 * @since 1.0.0
 *
 * @return \SaleMint_Product_Slider|bool|string
 */
function salemint_product_slider( $args = null ) {
	if ( is_array( $args ) ) {
		if ( ! SaleMint_Product_Slider::init()->is_ready() ) {
			return SaleMint\ProductSlider\Frontend\Shortcode::unavailable();
		}

		return SaleMint\ProductSlider\Frontend\Shortcode::output( $args );
	}

	return SaleMint_Product_Slider::init();
}

/**
 * Kick-off the plugin.
 *
 * @since 1.0.0
 */
salemint_product_slider();
