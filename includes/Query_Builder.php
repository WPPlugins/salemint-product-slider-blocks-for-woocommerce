<?php
/**
 * Builds and runs product queries.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider;

defined( 'ABSPATH' ) || exit;

/**
 * Every product query goes through build() → wc_get_products(), so
 * WooCommerce's visibility, catalog and lookup-table rules apply. No raw
 * SQL and no WP_Query on products (spec 00, "Querying").
 */
class Query_Builder {

	/**
	 * Turn a normalized config into wc_get_products() args.
	 *
	 * After the source: count, then ordering (unless the source fixes
	 * it), then exclusions (spec 05 §4.1).
	 *
	 * @param array $config Normalized config.
	 * @param int   $page   1-based page.
	 * @param int   $seed   Seed that keeps a random order the same across
	 *                      pages (spec 05 §5); 0 for none.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function build( $config, $page = 1, $seed = 0 ) {
		$source = Registry::find( Registry::SOURCES, $config['source'] ?? '' );

		$args = array();
		if ( isset( $source['args_callback'] ) && is_callable( $source['args_callback'] ) ) {
			$args = (array) call_user_func( $source['args_callback'], $config );
		}

		/**
		 * Filters the args of one source.
		 *
		 * @param array $args   wc_get_products() args from the source.
		 * @param array $config Normalized config.
		 *
		 * @since 1.0.0
		 */
		$args = (array) apply_filters( 'salemint_product_slider_source_args_' . ( $source['id'] ?? '' ), $args, $config );

		// Optional category/tag narrowing, e.g. "best sellers in Hoodies".
		if ( ! empty( $source['termFilter'] ) ) {
			$args = Sources::narrow( $args, $config );
		}

		// Spec 05: count, ordering, exclusions.
		$args['limit'] = (int) ( $config['perPage'] ?? 8 );
		$args['page']  = max( 1, (int) $page );
		$args          = Query_Controls::order( $args, $config, $seed );
		$args          = Query_Controls::exclude( $args, $config );

		// Spec 12: the active filter tab narrows everything above.
		$args = Tabs::constrain( $args, $config );

		// Always applied; a source can't loosen these.
		$args['status']       = 'publish';
		$args['has_password'] = false;
		$args['paginate']     = true;
		$args['return']       = 'ids';

		// Catalog-hidden and search-only products only show when the
		// merchant picked them.
		if ( empty( $source['includeHidden'] ) ) {
			$args['visibility'] = 'catalog';
		}

		/**
		 * Filters the final wc_get_products() args.
		 *
		 * @param array $args   wc_get_products() args.
		 * @param array $config Normalized config.
		 *
		 * @since 1.0.0
		 */
		return (array) apply_filters( 'salemint_product_slider_query_args', $args, $config );
	}

	/**
	 * Run the query for a config, using the cache when allowed.
	 *
	 * @param array $config Normalized config.
	 * @param int   $page   1-based page.
	 * @param int   $seed   Random order seed, 0 for none.
	 *
	 * @since 1.0.0
	 *
	 * @return array `ids` (int[]), `total` (int), `pages` (int).
	 */
	public static function query( $config, $page = 1, $seed = 0 ) {
		return self::run( $config, self::build( $config, $page, $seed ) );
	}

	/**
	 * Whether a config finds any product: a one-product query, cached like
	 * the slider's own (spec 12, hiding empty tabs).
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function has_products( $config ) {
		// The order can't change the answer, and a random one isn't cached.
		$config['orderBy'] = 'default';

		// The limit is set after build(): sources such as `related` read
		// `perPage` to decide which products they offer.
		$args          = self::build( $config );
		$args['limit'] = 1;

		return (bool) self::run( $config, $args )['ids'];
	}

	/**
	 * Run built query args, using the cache when allowed.
	 *
	 * @param array $config Normalized config.
	 * @param array $args   wc_get_products() args.
	 *
	 * @since 1.0.0
	 *
	 * @return array `ids` (int[]), `total` (int), `pages` (int).
	 */
	private static function run( $config, $args ) {
		$cacheable = self::is_cacheable( $config, $args );

		if ( $cacheable ) {
			$cached = Cache::get( $args );
			if ( null !== $cached ) {
				return $cached;
			}
		}

		$result = Query_Controls::with_hooks( fn() => wc_get_products( $args ) );

		$value = array(
			'ids'   => array_map( 'intval', (array) ( $result->products ?? array() ) ),
			'total' => (int) ( $result->total ?? 0 ),
			'pages' => (int) ( $result->max_num_pages ?? 0 ),
		);

		if ( $cacheable ) {
			Cache::set( $args, $value );
		}

		return $value;
	}

	/**
	 * Products for a config, as WC_Product objects in query order.
	 *
	 * @param array $config Normalized config.
	 * @param int   $page   1-based page.
	 *
	 * @since 1.0.0
	 *
	 * @return \WC_Product[]
	 */
	public static function get_products( $config, $page = 1 ) {
		return self::products( self::query( $config, $page )['ids'] );
	}

	/**
	 * One page of a paginated layout (spec 03). The page count is capped
	 * by `maxPages`, and a page past the last one (a stale link) serves
	 * the last page.
	 *
	 * @param array $config Normalized config.
	 * @param int   $page   Requested 1-based page.
	 * @param int   $seed   Random order seed, 0 for none.
	 *
	 * @since 1.0.0
	 *
	 * @return array `ids` (int[]), `total` (int), `pages` (int), `page` (int, the page served).
	 */
	public static function paged( $config, $page = 1, $seed = 0 ) {
		$page   = max( 1, (int) $page );
		$result = self::query( $config, $page, $seed );
		$pages  = self::page_count( $result['pages'], $config );

		if ( $pages > 0 && $page > $pages ) {
			$page   = $pages;
			$result = self::query( $config, $page, $seed );
		}

		$result['pages'] = $pages;
		$result['page']  = $page;

		return $result;
	}

	/**
	 * Number of pages after the `maxPages` cap (0 = no cap).
	 *
	 * @param int   $pages  Pages the query found.
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return int
	 */
	public static function page_count( $pages, $config ) {
		$max = (int) ( $config['maxPages'] ?? 0 );

		return $max > 0 ? min( (int) $pages, $max ) : (int) $pages;
	}

	/**
	 * Load products by id, keeping the order. Only published products
	 * without a password are returned, whatever the query did: a product
	 * data store or an args filter could drop build()'s `status` and
	 * `has_password` args, and these products are served publicly.
	 *
	 * @param int[] $ids Product ids.
	 *
	 * @since 1.0.0
	 *
	 * @return \WC_Product[]
	 */
	public static function products( $ids ) {
		if ( ! $ids ) {
			return array();
		}

		// One query for all posts instead of one per card.
		if ( function_exists( '_prime_post_caches' ) ) {
			_prime_post_caches( $ids );
		}

		$products = array_values(
			array_filter(
				array_map( 'wc_get_product', $ids ),
				static fn( $product ) => $product
					&& 'publish' === $product->get_status()
					&& '' === (string) $product->get_post_password()
			)
		);

		self::prime_images( $products );

		return $products;
	}

	/**
	 * Load the card images' attachments together, instead of two queries per
	 * card (spec 14).
	 *
	 * @param \WC_Product[] $products Products.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	private static function prime_images( $products ) {
		$images = array();

		foreach ( $products as $product ) {
			$images[] = (int) $product->get_image_id();
		}

		$images = array_values( array_unique( array_filter( $images ) ) );

		if ( $images && function_exists( '_prime_post_caches' ) ) {
			_prime_post_caches( $images, false, true );
		}
	}

	/**
	 * Random order and contextual sources are never cached (spec 00).
	 *
	 * @param array $config Normalized config.
	 * @param array $args   Final query args.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	private static function is_cacheable( $config, $args ) {
		$source = Registry::find( Registry::SOURCES, $config['source'] ?? '' );

		if ( ! empty( $source['contextual'] ) ) {
			return false;
		}

		return ! ( isset( $args['orderby'] ) && 'rand' === $args['orderby'] );
	}
}
