<?php
/**
 * The "Clear slider cache" button.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider\Admin;

use SaleMint\ProductSlider\Cache;

defined( 'ABSPATH' ) || exit;

/**
 * Button on WooCommerce > Settings > Product Slider > Performance that
 * clears the query cache (spec 14). WooCommerce has no button field, so
 * this prints its own.
 */
class Cache_Tools {

	/**
	 * Settings field type and id.
	 *
	 * @since 1.0.0
	 */
	const FIELD = 'salemint_product_slider_clear_cache';

	/**
	 * Admin-post action and nonce.
	 *
	 * @since 1.0.0
	 */
	const ACTION = 'salemint_product_slider_clear_cache';

	/**
	 * Query var that marks the page after clearing.
	 *
	 * @since 1.0.0
	 */
	const DONE_VAR = 'salemint_ps_cache_cleared';

	/**
	 * Hook the field and its action.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'woocommerce_admin_field_' . self::FIELD, array( $this, 'render_field' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
	}

	/**
	 * Print the button's table row. A link, because the settings page is
	 * already one form.
	 *
	 * @param array $field Settings field.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function render_field( $field ) {
		$url = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION ), self::ACTION );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only shows a message.
		$done = isset( $_GET[ self::DONE_VAR ] );

		printf(
			'<tr><th scope="row" class="titledesc">%1$s</th><td class="forminp"><a class="button" href="%2$s">%3$s</a>%4$s</td></tr>',
			esc_html( $field['title'] ),
			esc_url( $url ),
			esc_html__( 'Clear slider cache', 'salemint-product-slider-blocks-for-woocommerce' ),
			$done ? ' <span role="status">' . esc_html__( 'Slider cache cleared.', 'salemint-product-slider-blocks-for-woocommerce' ) . '</span>' : ''
		);
	}

	/**
	 * Clear the cache and go back to the settings.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function handle() {
		check_admin_referer( self::ACTION );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'salemint-product-slider-blocks-for-woocommerce' ), '', array( 'response' => 403 ) );
		}

		Cache::flush();

		wp_safe_redirect( admin_url( 'admin.php?page=wc-settings&tab=salemint_product_slider&section=performance&' . self::DONE_VAR . '=1' ) );
		exit;
	}
}
