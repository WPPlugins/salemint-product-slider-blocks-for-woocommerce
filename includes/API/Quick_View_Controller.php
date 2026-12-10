<?php
/**
 * REST controller for GET /quick-view/{id}.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider\API;

use SaleMint\ProductSlider\Api;
use SaleMint\ProductSlider\Quick_View;
use WP_Error;
use WP_REST_Controller;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * Public, cacheable modal markup (spec 11). The response holds nothing about
 * the visitor or their cart.
 */
class Quick_View_Controller extends WP_REST_Controller {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->namespace = Api::REST_NAMESPACE;
		$this->rest_base = 'quick-view';
	}

	/**
	 * Register the route.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_item' ),
					// Only published, visible products, which anyone can see.
					'permission_callback' => '__return_true',
					'args'                => array(
						'id' => array(
							'description' => __( 'Product id.', 'salemint-product-slider-blocks-for-woocommerce' ),
							'type'        => 'integer',
							'required'    => true,
						),
					),
				),
			)
		);
	}

	/**
	 * Return the modal markup of one product.
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @since 1.0.0
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_item( $request ) {
		$product = Quick_View::is_enabled() ? wc_get_product( absint( $request['id'] ) ) : false;

		// The status and password checks matter for logged-in users, for whom
		// is_visible() also passes private products.
		if (
			! $product
			|| $product->is_type( 'variation' )
			|| 'publish' !== $product->get_status()
			|| '' !== (string) $product->get_post_password()
			|| ! $product->is_visible()
		) {
			return new WP_Error(
				'salemint_product_slider_not_found',
				__( 'Product not found.', 'salemint-product-slider-blocks-for-woocommerce' ),
				array( 'status' => 404 )
			);
		}

		$response = rest_ensure_response( array( 'html' => Quick_View::render( $product ) ) );
		$response->header( 'Cache-Control', Api::cache_control() );

		return $response;
	}
}
