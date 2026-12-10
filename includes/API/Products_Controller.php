<?php
/**
 * REST controller for GET /products.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider\API;

use SaleMint\ProductSlider\Api;
use SaleMint\ProductSlider\Card_Elements;
use SaleMint\ProductSlider\Config;
use SaleMint\ProductSlider\Multilingual;
use SaleMint\ProductSlider\Query_Builder;
use SaleMint\ProductSlider\Query_Controls;
use SaleMint\ProductSlider\Registry;
use SaleMint\ProductSlider\Renderer;
use SaleMint\ProductSlider\Tabs;
use WP_Error;
use WP_REST_Controller;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * Public, read-only product route (spec 00, "REST routes"). The config is
 * re-normalized server side, so a tampered config can only ask for what a
 * block could ask for anyway.
 *
 * - `context=view` (default, public): `{ html, total, pages }`.
 * - `context=edit` (needs `edit_posts`): `{ items, total, pages }` for the
 *   block editor's React preview.
 */
class Products_Controller extends WP_REST_Controller {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$this->namespace = Api::REST_NAMESPACE;
		$this->rest_base = 'products';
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
					'args'                => $this->get_collection_params(),
				),
			)
		);
	}

	/**
	 * Route parameters.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function get_collection_params() {
		$params = array(
			'config'  => array(
				'description' => __( 'Slider config (JSON object of block attributes).', 'salemint-product-slider-blocks-for-woocommerce' ),
				'type'        => array( 'string', 'object' ),
				'default'     => '{}',
			),
			'page'    => array(
				'description' => __( 'Page of results.', 'salemint-product-slider-blocks-for-woocommerce' ),
				'type'        => 'integer',
				'default'     => 1,
				'minimum'     => 1,
			),
			'tab'     => array(
				'description' => __( 'Filter tab: a category id from the config, or 0 for All.', 'salemint-product-slider-blocks-for-woocommerce' ),
				'type'        => 'integer',
				'minimum'     => 0,
			),
			'seed'    => array(
				'description' => __( 'Random order seed: the same seed keeps a random order the same across pages.', 'salemint-product-slider-blocks-for-woocommerce' ),
				'type'        => 'integer',
				'default'     => 0,
				'minimum'     => 0,
				'maximum'     => Query_Controls::MAX_SEED,
			),
			'context' => array(
				'description' => __( 'view for front-end HTML, edit for editor preview data.', 'salemint-product-slider-blocks-for-woocommerce' ),
				'type'        => 'string',
				'enum'        => array( 'view', 'edit' ),
				'default'     => 'view',
			),
		);

		/**
		 * Filters the route's parameters, so an extension can add its own.
		 * Read them in `salemint_product_slider_rest_products_config`.
		 *
		 * @param array $params Parameters, as register_rest_route() takes them.
		 *
		 * @since 1.0.0
		 */
		$added = (array) apply_filters( 'salemint_product_slider_rest_products_args', $params );

		// The route's own parameters can't be replaced.
		return array_merge( $added, $params );
	}

	/**
	 * Anyone may read rendered HTML; preview data needs `edit_posts`.
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @since 1.0.0
	 *
	 * @return true|WP_Error
	 */
	public function get_items_permissions_check( $request ) {
		if ( 'edit' === $request['context'] && ! current_user_can( 'edit_posts' ) ) {
			return new WP_Error(
				'rest_forbidden_context',
				__( 'Sorry, you are not allowed to preview product sliders.', 'salemint-product-slider-blocks-for-woocommerce' ),
				array( 'status' => rest_authorization_required_code() )
			);
		}

		return true;
	}

	/**
	 * Return products for a config.
	 *
	 * @param WP_REST_Request $request Request.
	 *
	 * @since 1.0.0
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_items( $request ) {
		$input = self::decode_config( $request['config'] );
		// This route serves products only; categories have their own.
		unset( $input['type'] );

		$config = Config::normalize( $input );
		$page   = max( 1, (int) $request['page'] );

		/**
		 * Filters the config of a REST products request.
		 *
		 * @param array           $config  Normalized config.
		 * @param WP_REST_Request $request Request.
		 *
		 * @since 1.0.0
		 */
		$config = (array) apply_filters( 'salemint_product_slider_rest_products_config', $config, $request );

		// The renderer maps the ids itself, so it gets the config as sent.
		$sent   = $config;
		$config = Multilingual::map_config( $config );
		$layout = Registry::find( Registry::LAYOUTS, $config['layout'] );
		$tab    = isset( $request['tab'] ) ? (int) $request['tab'] : null;

		// A tab outside the config would let a request pick any category.
		if ( null !== $tab && ! Tabs::is_valid( $config, $layout, $tab ) ) {
			return new WP_Error(
				'rest_invalid_tab',
				__( 'This slider has no such tab.', 'salemint-product-slider-blocks-for-woocommerce' ),
				array( 'status' => 400 )
			);
		}

		if ( 'edit' === $request['context'] ) {
			return rest_ensure_response( $this->preview( $config, $page, $tab ) );
		}

		// A random order without a seed gets one, so the totals and the
		// rendered page come from the same order.
		$seed = 0;
		if ( Query_Controls::is_random( $config ) ) {
			$seed = Query_Controls::sanitize_seed( $request['seed'] ?? 0 );
			$seed = $seed ? $seed : Query_Controls::new_seed();
		}

		// Without a tab, a tabbed slider shows its first one.
		if ( null === $tab ) {
			$tabs = Tabs::state( $config, $layout );
			$tab  = $tabs ? $tabs['active'] : null;
		}

		$result  = Query_Builder::paged( null === $tab ? $config : Tabs::query_config( $config, $tab ), $page, $seed );
		$context = array(
			'page' => $result['page'],
			'seed' => $seed,
		);

		if ( null !== $tab ) {
			$context['tab'] = $tab;
		}

		// Pages past the last one (stale links) serve the last page.
		$response = rest_ensure_response(
			array(
				'html'  => Renderer::render( $sent, $context ),
				'total' => $result['total'],
				'pages' => $result['pages'],
				'page'  => $result['page'],
			)
		);
		$response->header( 'Cache-Control', Api::cache_control() );

		return $response;
	}

	/**
	 * Editor preview data. The editor has no current product, so a
	 * `related` source without `relatedTo` previews the related products
	 * of the latest product and names it (`previewProduct`), instead of
	 * an empty preview (spec 04 §8).
	 *
	 * @param array    $config Normalized config.
	 * @param int      $page 1-based page.
	 * @param int|null $tab  Filter tab, null for the first one.
	 *
	 * @since 1.0.0
	 *
	 * @return array `items`, `total`, `pages`; `previewProduct` (`id`,
	 *               `name`) when a stand-in product was used; and `tabs`
	 *               (`id`, `label`), `tab` and `tabEmpty` for a tabbed
	 *               slider.
	 */
	private function preview( $config, $page, $tab = null ) {
		$stand_in = null;

		if ( 'related' === $config['source'] && empty( $config['relatedTo'] ) ) {
			$latest   = Query_Builder::query( Config::normalize( array( 'perPage' => 1 ) ) )['ids'];
			$stand_in = $latest ? wc_get_product( $latest[0] ) : null;

			if ( $stand_in ) {
				$config['relatedTo'] = $stand_in->get_id();
			}
		}

		$tabs   = Tabs::state( $config, Registry::find( Registry::LAYOUTS, $config['layout'] ), $tab );
		$result = Query_Builder::paged( $tabs ? Tabs::query_config( $config, $tabs['active'] ) : $config, $page );
		$items  = array();

		foreach ( Query_Builder::products( $result['ids'] ) as $product ) {
			$items[] = $this->prepare_product( $product, $config );
		}

		$data = array(
			'items' => $items,
			'total' => $result['total'],
			'pages' => $result['pages'],
		);

		if ( $tabs ) {
			$data['tabs']     = array_map(
				fn( $item ) => array(
					'id'    => (int) $item['id'],
					'label' => self::plain_text( $item['label'] ),
				),
				$tabs['items']
			);
			$data['tab']      = $tabs['active'];
			$data['tabEmpty'] = Tabs::empty_message( $config, $tabs['active'] );
		}

		if ( $stand_in ) {
			$data['previewProduct'] = array(
				'id'   => $stand_in->get_id(),
				'name' => self::plain_text( $stand_in->get_name() ),
			);
		}

		return $data;
	}

	/**
	 * Decode the `config` param from a JSON string or an object.
	 *
	 * @param mixed $raw Raw param.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function decode_config( $raw ) {
		if ( is_string( $raw ) ) {
			$raw = json_decode( $raw, true );
		}

		return is_array( $raw ) ? $raw : array();
	}

	/**
	 * Text for React to print as-is: no tags, entities decoded (React
	 * escapes on output).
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

	/**
	 * The product data the editor's card components mirror. HTML fields
	 * are WooCommerce's own markup, as the PHP templates print it.
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $config  Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function prepare_product( $product, $config ) {
		$button   = Card_Elements::button_text( $product );
		$size     = $config['imageSize'];
		$image_id = (int) $product->get_image_id();
		$image    = $image_id ? wp_get_attachment_image_src( $image_id, $size ) : false;

		$data = array(
			'id'             => $product->get_id(),
			'name'           => self::plain_text( $product->get_name() ),
			'permalink'      => $product->get_permalink(),
			'type'           => $product->get_type(),
			'image'          => array(
				'src'    => $image ? $image[0] : wc_placeholder_img_src( $size ),
				'alt'    => $image_id ? trim( wp_strip_all_tags( (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) ) ) : '',
				'srcset' => $image_id ? (string) wp_get_attachment_image_srcset( $image_id, $size ) : '',
			),
			'onSale'         => $product->is_on_sale(),
			'salePercent'    => Card_Elements::sale_percent_text( $product ),
			'category'       => self::plain_text( Card_Elements::category_name( $product ) ),
			'excerpt'        => self::plain_text( Card_Elements::excerpt_text( $product, $config ) ),
			'stock'          => Card_Elements::stock( $product ),
			'priceHtml'      => $product->get_price_html(),
			'averageRating'  => (float) $product->get_average_rating(),
			'ratingCount'    => (int) $product->get_rating_count(),
			'ratingHtml'     => $product->get_rating_count() ? wc_get_rating_html( $product->get_average_rating(), $product->get_rating_count() ) : '',
			'addsToCart'     => Card_Elements::adds_to_cart( $product ),
			'addToCartText'  => self::plain_text( $button['text'] ),
			'addToCartLabel' => self::plain_text( $button['label'] ),
			'addToCartUrl'   => $product->add_to_cart_url(),
			// Only visible products get a Quick View button (spec 11).
			'visible'        => $product->is_visible(),
		);

		/**
		 * Filters the data of one product in the editor preview, e.g. to
		 * add what the preview of an extension's card element needs.
		 *
		 * @param array       $data    Product data.
		 * @param \WC_Product $product Product.
		 * @param array       $config  Normalized config.
		 *
		 * @since 1.0.0
		 */
		return (array) apply_filters( 'salemint_product_slider_rest_preview_product', $data, $product, $config );
	}
}
