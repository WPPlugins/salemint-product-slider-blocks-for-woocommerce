<?php
/**
 * Add to cart from the Quick View modal.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * `?wc-ajax=salemint_product_slider_add_to_cart` (spec 11). WooCommerce's own
 * `add_to_cart` endpoint takes no variation attributes and returns no error
 * notices, so the modal posts simple and variable products here. It runs the
 * same validation filter and added-to-cart action. Like WooCommerce's, it
 * needs no nonce, so it works on cached pages.
 */
class Quick_View_Cart {

	/**
	 * Endpoint name.
	 *
	 * @since 1.0.0
	 */
	const ENDPOINT = 'salemint_product_slider_add_to_cart';

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'wc_ajax_' . self::ENDPOINT, array( $this, 'handle' ) );
	}

	/**
	 * Answer the request: cart fragments, a redirect or the error notices.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function handle() {
		$product_id = $this->add( self::request() );

		if ( ! $product_id ) {
			wp_send_json(
				array(
					'error'   => true,
					'notices' => wc_print_notices( true ),
				)
			);
			return;
		}

		if ( 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ) ) {
			wp_send_json( array( 'redirect' => wc_get_cart_url() ) );
			return;
		}

		// Answers with the cart fragments and hash.
		\WC_AJAX::get_refreshed_fragments();
	}

	/**
	 * The posted fields add() reads, each sanitized as it is read. Other
	 * fields are dropped.
	 *
	 * @since 1.0.0
	 *
	 * @return array `product_id`, `quantity`, `variation_id` and `attribute_*`.
	 */
	public static function request() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Public add to cart, as WooCommerce's: no nonce, so it works on cached pages.
		$fields = array(
			'product_id'   => isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0,
			'quantity'     => isset( $_POST['quantity'] ) ? sanitize_text_field( wp_unslash( $_POST['quantity'] ) ) : '',
			'variation_id' => isset( $_POST['variation_id'] ) ? absint( wp_unslash( $_POST['variation_id'] ) ) : 0,
		);

		foreach ( array_keys( $_POST ) as $key ) {
			if ( 0 === strpos( (string) $key, 'attribute_' ) && isset( $_POST[ $key ] ) && is_scalar( $_POST[ $key ] ) ) {
				// As WooCommerce's form handler (wc_clean()).
				$fields[ sanitize_title( (string) $key ) ] = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		return $fields;
	}

	/**
	 * Add the posted product to the cart.
	 *
	 * @param array $post Request fields, as request() returns them:
	 *                    `product_id`, `quantity`, `variation_id` and
	 *                    `attribute_*`.
	 *
	 * @since 1.0.0
	 *
	 * @return int Product id when added, 0 when not.
	 */
	public function add( array $post ) {
		$product_id = absint( $post['product_id'] ?? 0 );
		$product_id = (int) apply_filters( 'woocommerce_add_to_cart_product_id', $product_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WooCommerce filter.
		$product    = $product_id ? wc_get_product( $product_id ) : false;

		if ( ! $product || 'publish' !== $product->get_status() || '' !== (string) $product->get_post_password() ) {
			wc_add_notice( __( 'This product can’t be added to your cart.', 'salemint-product-slider-blocks-for-woocommerce' ), 'error' );
			return 0;
		}

		$quantity     = empty( $post['quantity'] ) ? 1 : wc_stock_amount( $post['quantity'] );
		$variation_id = absint( $post['variation_id'] ?? 0 );
		$variation    = array();

		foreach ( $post as $key => $value ) {
			if ( 0 === strpos( (string) $key, 'attribute_' ) && is_scalar( $value ) ) {
				// Sanitized again here for callers other than handle(); the
				// cart then checks each value against the product's options.
				$variation[ sanitize_title( $key ) ] = sanitize_text_field( (string) $value );
			}
		}

		$passed = apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id, $variation ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WooCommerce filter.

		if ( ! $passed || false === WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variation ) ) {
			return 0;
		}

		do_action( 'woocommerce_ajax_added_to_cart', $product_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WooCommerce action.

		if ( 'yes' === get_option( 'woocommerce_cart_redirect_after_add' ) ) {
			wc_add_to_cart_message( array( $product_id => $quantity ), true );
		}

		return $product_id;
	}
}
