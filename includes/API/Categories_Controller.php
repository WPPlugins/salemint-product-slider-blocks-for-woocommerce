<?php
/**
 * REST controller for GET /categories.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider\API;

use SaleMint\ProductSlider\Api;
use SaleMint\ProductSlider\Categories;
use SaleMint\ProductSlider\Config;
use SaleMint\ProductSlider\Multilingual;
use WP_Error;
use WP_REST_Controller;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * Preview data of the category slider block (spec 13), for users who can
 * edit posts. It runs the same query as the front end, which core's
 * wp/v2/product_cat can't (counts with children, images, term order).
 */
class Categories_Controller extends WP_REST_Controller {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->namespace = Api::REST_NAMESPACE;
		$this->rest_base = 'categories';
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
			'/' . $this->rest_base,
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_items' ),
					'permission_callback' => array( $this, 'get_items_permissions_check' ),
					'args'                => array(
						'config' => array(
							'description' => __( 'Slider config (JSON object of block attributes).', 'salemint-product-slider-blocks-for-woocommerce' ),
							'type'        => array( 'string', 'object' ),
							'default'     => '{}',
						),
					),
				),
			)
		);
	}

	/**
	 * Only the block editor needs this data.
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @since 1.0.0
	 *
	 * @return true|WP_Error
	 */
	public function get_items_permissions_check( $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Core signature.
		if ( ! current_user_can( 'edit_posts' ) ) {
			return new WP_Error(
				'rest_forbidden',
				__( 'Sorry, you are not allowed to preview category sliders.', 'salemint-product-slider-blocks-for-woocommerce' ),
				array( 'status' => rest_authorization_required_code() )
			);
		}

		return true;
	}

	/**
	 * Return the categories of a config.
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @since 1.0.0
	 *
	 * @return WP_REST_Response
	 */
	public function get_items( $request ) {
		$config = Multilingual::map_config( Config::normalize( array( 'type' => Config::CATEGORY ) + Products_Controller::decode_config( $request['config'] ) ) );
		$items  = array();

		foreach ( Categories::query( $config ) as $term ) {
			$image_id = Categories::thumbnail_id( $term );
			$image    = $image_id ? wp_get_attachment_image_src( $image_id, $config['imageSize'] ) : false;

			$items[] = array(
				'id'          => (int) $term->term_id,
				'name'        => self::plain_text( $term->name ),
				'count'       => Categories::product_count( $term ),
				'description' => self::plain_text( Categories::description( $term, $config ) ),
				'image'       => $image ? $image[0] : wc_placeholder_img_src( $config['imageSize'] ),
			);
		}

		return rest_ensure_response( array( 'items' => $items ) );
	}

	/**
	 * Text for React to print as-is: no tags, entities decoded.
	 *
	 * @param string $text HTML text.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private static function plain_text( $text ) {
		return html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}
}
