<?php
/**
 * Query controls: ordering and exclusions (spec 05).
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider;

defined( 'ABSPATH' ) || exit;

/**
 * Applies the merchant's order and exclusions on top of any source's
 * args (spec 05 §4).
 *
 * Some of it can't be said in wc_get_products() args alone: the data
 * store drops `meta_query` and has no price/popularity/rating order. Those
 * parts travel in the args under the QUERY_VAR key and are applied by
 * WooCommerce's own query hooks, added only around our own queries
 * (with_hooks()) and checked against that key, so no other product query
 * is touched.
 */
class Query_Controls {

	/**
	 * Args key of the parts the WooCommerce query hooks apply: `meta_query`
	 * (list of clauses), `orderby` and `order` (price, popularity,
	 * rating), `seed` (stable random order).
	 *
	 * @since 1.0.0
	 */
	const QUERY_VAR = 'salemint_product_slider';

	/**
	 * Name of the meta_query clause used to sort by sales or rating.
	 *
	 * @since 1.0.0
	 */
	const ORDER_CLAUSE = 'salemint_product_slider_order';

	/**
	 * Largest seed; fits MySQL's RAND() integer argument.
	 *
	 * @since 1.0.0
	 */
	const MAX_SEED = 2147483647;

	/**
	 * Order-by options for the editor, value => label (spec 05 §4.2).
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function orderby_options() {
		$options = array(
			'default'    => __( 'Source default', 'salemint-product-slider-blocks-for-woocommerce' ),
			'date'       => __( 'Date published', 'salemint-product-slider-blocks-for-woocommerce' ),
			'title'      => __( 'Name', 'salemint-product-slider-blocks-for-woocommerce' ),
			'price'      => __( 'Price', 'salemint-product-slider-blocks-for-woocommerce' ),
			'popularity' => __( 'Sales', 'salemint-product-slider-blocks-for-woocommerce' ),
			'rating'     => __( 'Average rating', 'salemint-product-slider-blocks-for-woocommerce' ),
			'menu_order' => __( 'Custom (product order)', 'salemint-product-slider-blocks-for-woocommerce' ),
			'rand'       => __( 'Random', 'salemint-product-slider-blocks-for-woocommerce' ),
		);

		/**
		 * Filters the order-by options. An added value is accepted by
		 * Config::normalize(); apply it through the
		 * `salemint_product_slider_query_args` filter.
		 *
		 * @param array $options Value => label.
		 *
		 * @since 1.0.0
		 */
		$options = (array) apply_filters( 'salemint_product_slider_orderby_options', $options );

		// `default` must stay: it is the fallback for unknown values.
		return array_merge( array( 'default' => $options['default'] ?? __( 'Source default', 'salemint-product-slider-blocks-for-woocommerce' ) ), $options );
	}

	/**
	 * Allowed `orderBy` values.
	 *
	 * @since 1.0.0
	 *
	 * @return string[]
	 */
	public static function orderby_values() {
		return array_map( 'strval', array_keys( self::orderby_options() ) );
	}

	/**
	 * Whether the source keeps its own order (hand-picked, related).
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function source_fixes_order( $config ) {
		$source = Registry::find( Registry::SOURCES, $config['source'] ?? '' );

		return ! empty( $source['fixedOrder'] );
	}

	/**
	 * Whether the products are in random order, so pages need a seed.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function is_random( $config ) {
		return 'rand' === ( $config['orderBy'] ?? 'default' ) && ! self::source_fixes_order( $config );
	}

	/**
	 * A new seed for a random paginated grid.
	 *
	 * @since 1.0.0
	 *
	 * @return int
	 */
	public static function new_seed() {
		return random_int( 1, self::MAX_SEED );
	}

	/**
	 * A seed from input, 0 when invalid.
	 *
	 * @param mixed $value Raw seed.
	 *
	 * @since 1.0.0
	 *
	 * @return int
	 */
	public static function sanitize_seed( $value ) {
		if ( ! is_scalar( $value ) || ! is_numeric( $value ) ) {
			return 0;
		}

		$seed = (int) $value;

		return $seed > 0 && $seed <= self::MAX_SEED ? $seed : 0;
	}

	/**
	 * Apply `orderBy` / `order`, unless the source fixes the order or
	 * `orderBy` is `default`.
	 *
	 * @param array $args   Source args.
	 * @param array $config Normalized config.
	 * @param int   $seed   Seed for random order, 0 for none.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function order( $args, $config, $seed = 0 ) {
		$orderby = (string) ( $config['orderBy'] ?? 'default' );

		if ( 'default' === $orderby || self::source_fixes_order( $config ) ) {
			return $args;
		}

		$order = 'asc' === ( $config['order'] ?? 'desc' ) ? 'ASC' : 'DESC';

		switch ( $orderby ) {
			case 'date':
			case 'title':
				$args['orderby'] = array(
					$orderby => $order,
					'ID'     => $order,
				);
				unset( $args['order'] );
				break;

			case 'menu_order':
				$args['orderby'] = array(
					'menu_order' => $order,
					'title'      => $order,
				);
				unset( $args['order'] );
				break;

			case 'rand':
				$args['orderby'] = 'rand';
				unset( $args['order'] );
				$seed = self::sanitize_seed( $seed );
				if ( $seed ) {
					$args[ self::QUERY_VAR ]['seed'] = $seed;
				}
				break;

			case 'price':
			case 'popularity':
			case 'rating':
				// Applied by the query hooks (WP_Query knows none of them).
				$args['orderby']                    = $orderby;
				$args['order']                      = $order;
				$args[ self::QUERY_VAR ]['orderby'] = $orderby;
				$args[ self::QUERY_VAR ]['order']   = $order;
				break;
		}

		return $args;
	}

	/**
	 * Apply the exclusions. They narrow the source and never backfill.
	 *
	 * @param array $args   Source args.
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function exclude( $args, $config ) {
		// WooCommerce gives a variable product the `outofstock` visibility
		// term only when every variation is out of stock.
		if ( self::hides_out_of_stock( $config ) ) {
			$args['tax_query'][] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				'taxonomy' => 'product_visibility',
				'field'    => 'slug',
				'terms'    => array( 'outofstock' ),
				'operator' => 'NOT IN',
			);
		}

		if ( ! empty( $config['hideFree'] ) ) {
			$args[ self::QUERY_VAR ]['meta_query'][] = array(
				'key'     => '_price',
				'value'   => 0,
				'compare' => '>',
				'type'    => 'DECIMAL(20,6)',
			);
		}

		if ( ! empty( $config['hideNoImage'] ) ) {
			$args[ self::QUERY_VAR ]['meta_query'][] = array(
				'key'     => '_thumbnail_id',
				'value'   => 0,
				'compare' => '>',
				'type'    => 'NUMERIC',
			);
		}

		$ids = array_values( array_filter( array_map( 'absint', (array) ( $config['excludeIds'] ?? array() ) ) ) );
		if ( $ids ) {
			if ( ! empty( $args['include'] ) && Sources::NONE !== array_values( (array) $args['include'] ) ) {
				// WP_Query ignores post__not_in next to post__in.
				$include         = array_values( array_diff( array_map( 'absint', (array) $args['include'] ), $ids ) );
				$args['include'] = $include ? $include : Sources::NONE;
			} else {
				$args['exclude'] = array_values( array_unique( array_merge( array_map( 'absint', (array) ( $args['exclude'] ?? array() ) ), $ids ) ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- The merchant's own short list; results are cached.
			}
		}

		foreach ( array(
			'product_cat' => $config['excludeCategories'] ?? array(),
			'product_tag' => $config['excludeTags'] ?? array(),
		) as $taxonomy => $term_ids ) {
			$term_ids = Sources::existing_terms( $term_ids, $taxonomy );
			if ( ! $term_ids ) {
				continue;
			}

			$args['tax_query'][] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				'taxonomy'         => $taxonomy,
				'field'            => 'term_id',
				'terms'            => $term_ids,
				'include_children' => 'product_cat' === $taxonomy,
				'operator'         => 'NOT IN',
			);
		}

		return $args;
	}

	/**
	 * Whether out-of-stock products are left out: `inherit` follows
	 * WooCommerce > Settings > Products > Inventory.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function hides_out_of_stock( $config ) {
		$value = (string) ( $config['hideOutOfStock'] ?? 'inherit' );

		if ( 'inherit' === $value ) {
			return 'yes' === get_option( 'woocommerce_hide_out_of_stock_items', 'no' );
		}

		return 'yes' === $value;
	}

	/**
	 * Run a callback with the query hooks added, and remove them after.
	 *
	 * @param callable $callback Runs the query.
	 *
	 * @since 1.0.0
	 *
	 * @return mixed The callback's result.
	 */
	public static function with_hooks( $callback ) {
		add_filter( 'woocommerce_product_data_store_cpt_get_products_query', array( __CLASS__, 'data_store_query' ), 10, 2 );
		add_filter( 'posts_clauses', array( __CLASS__, 'posts_clauses' ), 10, 2 );

		try {
			return call_user_func( $callback );
		} finally {
			remove_filter( 'woocommerce_product_data_store_cpt_get_products_query', array( __CLASS__, 'data_store_query' ), 10 );
			remove_filter( 'posts_clauses', array( __CLASS__, 'posts_clauses' ), 10 );
		}
	}

	/**
	 * Data store query filter: add our meta_query clauses, the seeded
	 * random order and the sales/rating order to the WP_Query args.
	 *
	 * @param array $wp_query_args WP_Query args.
	 * @param array $query_vars    wc_get_products() args.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function data_store_query( $wp_query_args, $query_vars ) {
		$ours = $query_vars[ self::QUERY_VAR ] ?? null;

		if ( ! is_array( $ours ) ) {
			return $wp_query_args;
		}

		$meta_query = array_values( array_filter( (array) ( $ours['meta_query'] ?? array() ), 'is_array' ) );

		if ( $meta_query ) {
			$wp_query_args['meta_query'] = array_merge( (array) ( $wp_query_args['meta_query'] ?? array() ), $meta_query ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}

		$seed = self::sanitize_seed( $ours['seed'] ?? 0 );
		if ( $seed ) {
			// WP_Query sorts by RAND(n): same seed, same order on every page.
			$wp_query_args['orderby'] = 'RAND(' . $seed . ')';
			unset( $wp_query_args['order'] );
		}

		$keys = array(
			'popularity' => array( 'total_sales', 'NUMERIC' ),
			'rating'     => array( '_wc_average_rating', 'DECIMAL(3,2)' ),
		);

		$orderby = (string) ( $ours['orderby'] ?? '' );
		if ( isset( $keys[ $orderby ] ) ) {
			$order = 'ASC' === ( $ours['order'] ?? 'DESC' ) ? 'ASC' : 'DESC';

			$wp_query_args['meta_query'][ self::ORDER_CLAUSE ] = array(
				'key'     => $keys[ $orderby ][0],
				'compare' => 'EXISTS',
				'type'    => $keys[ $orderby ][1],
			);
			// Ties (no sales yet, reviews off) fall back to newest first.
			$wp_query_args['orderby'] = array(
				self::ORDER_CLAUSE => $order,
				'date'             => 'DESC',
				'ID'               => 'DESC',
			);
			unset( $wp_query_args['order'] );
		}

		return $wp_query_args;
	}

	/**
	 * Price order through WooCommerce's own lookup-table clauses: lowest
	 * (min) price first for ascending, highest (max) price first for
	 * descending, as the shop's price sorting does.
	 *
	 * @param array     $clauses Query clauses.
	 * @param \WP_Query $query   Query.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function posts_clauses( $clauses, $query ) {
		$ours = is_object( $query ) && method_exists( $query, 'get' ) ? $query->get( self::QUERY_VAR ) : null;

		if ( ! is_array( $ours ) || 'price' !== ( $ours['orderby'] ?? '' ) || ! function_exists( 'WC' ) || ! isset( WC()->query ) ) {
			return $clauses;
		}

		return 'ASC' === ( $ours['order'] ?? 'DESC' )
			? WC()->query->order_by_price_asc_post_clauses( $clauses )
			: WC()->query->order_by_price_desc_post_clauses( $clauses );
	}
}
