<?php
/**
 * WooCommerce > Settings > Product Slider tab.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider\Admin;

use SaleMint\ProductSlider\Cache;
use SaleMint\ProductSlider\Config;
use SaleMint\ProductSlider\Quick_View;
use SaleMint\ProductSlider\Registry;

defined( 'ABSPATH' ) || exit;

/**
 * Settings tab (spec 00, "Settings screen"). Each spec adds its own fields
 * or sections; Pro adds sections through
 * `woocommerce_get_sections_salemint_product_slider`.
 */
class Settings extends \WC_Settings_Page {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->id    = 'salemint_product_slider';
		$this->label = __( 'Product Slider', 'salemint-product-slider-blocks-for-woocommerce' );

		parent::__construct();
	}

	/**
	 * Fields of the General section.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	protected function get_settings_for_default_section() {
		return array(
			array(
				'title' => __( 'Product slider defaults', 'salemint-product-slider-blocks-for-woocommerce' ),
				'type'  => 'title',
				'desc'  => __( 'Used by sliders that don’t set their own value.', 'salemint-product-slider-blocks-for-woocommerce' ),
				'id'    => 'salemint_product_slider_general',
			),
			array(
				'title'   => __( 'Default card template', 'salemint-product-slider-blocks-for-woocommerce' ),
				'id'      => 'salemint_product_slider_default_card_template',
				'type'    => 'select',
				'class'   => 'wc-enhanced-select',
				'default' => Registry::default_id( Registry::CARD_TEMPLATES ),
				'options' => wp_list_pluck( Registry::get( Registry::CARD_TEMPLATES ), 'label', 'id' ),
			),
			array(
				'title'    => __( 'Image size', 'salemint-product-slider-blocks-for-woocommerce' ),
				'id'       => 'salemint_product_slider_image_size',
				'type'     => 'select',
				'class'    => 'wc-enhanced-select',
				'default'  => 'woocommerce_thumbnail',
				'options'  => array_combine( Config::image_sizes(), Config::image_sizes() ),
				'desc_tip' => __( 'Image size of product cards.', 'salemint-product-slider-blocks-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Lazy load images', 'salemint-product-slider-blocks-for-woocommerce' ),
				'desc'    => __( 'Load card images as they come into view. Images of a slider at the top of a page always load at once.', 'salemint-product-slider-blocks-for-woocommerce' ),
				'id'      => 'salemint_product_slider_lazy_load',
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			// Spec 10: one array option, saved by WooCommerce key by key.
			$this->columns_field( 'desktop', __( 'Default columns (desktop)', 'salemint-product-slider-blocks-for-woocommerce' ), 4, 8 ),
			$this->columns_field( 'tablet', __( 'Default columns (tablet)', 'salemint-product-slider-blocks-for-woocommerce' ), 2, 6 ),
			$this->columns_field( 'mobile', __( 'Default columns (mobile)', 'salemint-product-slider-blocks-for-woocommerce' ), 1, 4 ),
			array(
				'type' => 'sectionend',
				'id'   => 'salemint_product_slider_general',
			),
		);
	}

	/**
	 * The tab's sections.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	protected function get_own_sections() {
		return array(
			''            => __( 'General', 'salemint-product-slider-blocks-for-woocommerce' ),
			'quick_view'  => __( 'Quick View', 'salemint-product-slider-blocks-for-woocommerce' ),
			'performance' => __( 'Performance', 'salemint-product-slider-blocks-for-woocommerce' ),
		);
	}

	/**
	 * Fields of the Quick View section (spec 11).
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	protected function get_settings_for_quick_view_section() {
		$defaults = Quick_View::defaults();
		$checkbox = static fn( $name, $title, $desc ) => array(
			'title'   => $title,
			'desc'    => $desc,
			'id'      => Quick_View::OPTION_PREFIX . $name,
			'type'    => 'checkbox',
			'default' => $defaults[ $name ] ? 'yes' : 'no',
		);

		return array(
			array(
				'title' => __( 'Quick View', 'salemint-product-slider-blocks-for-woocommerce' ),
				'type'  => 'title',
				'desc'  => __( 'Shoppers open a product’s details from a slider card and add it to the cart without leaving the page.', 'salemint-product-slider-blocks-for-woocommerce' ),
				'id'    => 'salemint_product_slider_quick_view',
			),
			$checkbox( 'enabled', __( 'Enable Quick View', 'salemint-product-slider-blocks-for-woocommerce' ), __( 'Show a Quick View button on product slider cards', 'salemint-product-slider-blocks-for-woocommerce' ) ),
			array(
				'title'   => __( 'Button label', 'salemint-product-slider-blocks-for-woocommerce' ),
				'id'      => Quick_View::OPTION_PREFIX . 'label',
				'type'    => 'text',
				'default' => $defaults['label'],
			),
			array(
				'title'   => __( 'Button position', 'salemint-product-slider-blocks-for-woocommerce' ),
				'id'      => Quick_View::OPTION_PREFIX . 'position',
				'type'    => 'select',
				'class'   => 'wc-enhanced-select',
				'default' => $defaults['position'],
				'options' => Quick_View::positions(),
			),
			$checkbox( 'show_gallery', __( 'Show in the modal', 'salemint-product-slider-blocks-for-woocommerce' ), __( 'Gallery thumbnails', 'salemint-product-slider-blocks-for-woocommerce' ) ) + array( 'checkboxgroup' => 'start' ),
			$checkbox( 'show_description', '', __( 'Short description', 'salemint-product-slider-blocks-for-woocommerce' ) ) + array( 'checkboxgroup' => '' ),
			$checkbox( 'show_sku', '', __( 'SKU', 'salemint-product-slider-blocks-for-woocommerce' ) ) + array( 'checkboxgroup' => '' ),
			$checkbox( 'show_categories', '', __( 'Categories', 'salemint-product-slider-blocks-for-woocommerce' ) ) + array( 'checkboxgroup' => '' ),
			$checkbox( 'show_meta_link', '', __( '“View full details” link', 'salemint-product-slider-blocks-for-woocommerce' ) ) + array( 'checkboxgroup' => 'end' ),
			array(
				'type' => 'sectionend',
				'id'   => 'salemint_product_slider_quick_view',
			),
		);
	}

	/**
	 * Fields of the Performance section (spec 14).
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	protected function get_settings_for_performance_section() {
		return array(
			array(
				'title' => __( 'Performance', 'salemint-product-slider-blocks-for-woocommerce' ),
				'type'  => 'title',
				'desc'  => __( 'Slider product queries are cached, and the cache is cleared when products or their categories and tags change.', 'salemint-product-slider-blocks-for-woocommerce' ),
				'id'    => 'salemint_product_slider_performance',
			),
			array(
				'title'             => __( 'Query cache lifetime', 'salemint-product-slider-blocks-for-woocommerce' ),
				'desc'              => __( 'Seconds. 0 turns the cache off.', 'salemint-product-slider-blocks-for-woocommerce' ),
				'id'                => Cache::TTL_OPTION,
				'type'              => 'number',
				'default'           => (string) HOUR_IN_SECONDS,
				'css'               => 'width:100px;',
				'custom_attributes' => array(
					'min'  => 0,
					'step' => 1,
				),
			),
			array(
				'title' => __( 'Slider cache', 'salemint-product-slider-blocks-for-woocommerce' ),
				'type'  => Cache_Tools::FIELD,
				'id'    => Cache_Tools::FIELD,
			),
			array(
				'type' => 'sectionend',
				'id'   => 'salemint_product_slider_performance',
			),
		);
	}

	/**
	 * Number field for one device of the default columns option.
	 *
	 * @param string $device   desktop, tablet or mobile.
	 * @param string $title    Field label.
	 * @param int    $fallback Default value.
	 * @param int    $max      Largest value for the device.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	private function columns_field( $device, $title, $fallback, $max ) {
		return array(
			'title'             => $title,
			'id'                => 'salemint_product_slider_default_columns[' . $device . ']',
			'type'              => 'number',
			'default'           => (string) $fallback,
			'css'               => 'width:80px;',
			'custom_attributes' => array(
				'min'  => 1,
				'max'  => $max,
				'step' => 1,
			),
		);
	}
}
