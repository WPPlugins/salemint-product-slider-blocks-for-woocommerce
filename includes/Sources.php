<?php
/**
 * The Free product sources.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider;

defined( 'ABSPATH' ) || exit;

/**
 * Args callbacks of the Free sources (spec 04). Each returns
 * wc_get_products() args for a normalized config; Query_Builder then adds
 * the always-on rules. Sources that set `termFilter` in the registry also
 * get the optional category/tag narrowing from terms_args().
 */
class Sources {

	/**
	 * Args that match no product. An empty `include` would mean "no
	 * restriction", so an empty list becomes this instead.
	 *
	 * @since 1.0.0
	 */
	const NONE = array( 0 );

	/**
	 * Latest products: all visible products, newest first.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function latest( $config ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Registry callback signature.
		return array(
			'orderby' => 'date',
			'order'   => 'DESC',
		);
	}

	/**
	 * Featured products, newest first.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function featured( $config ) {
		return array_merge( self::latest( $config ), array( 'featured' => true ) );
	}

	/**
	 * Products on sale, newest first. WooCommerce caches the sale ids and
	 * keeps scheduled sales current; variation ids it returns are dropped
	 * by the default product types, so parents show instead.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function on_sale( $config ) {
		$ids = array_values( array_filter( array_map( 'absint', (array) wc_get_product_ids_on_sale() ) ) );

		return array_merge( self::latest( $config ), array( 'include' => $ids ? $ids : self::NONE ) );
	}

	/**
	 * Best sellers by `total_sales`. Ties (all zero on a new store) fall
	 * back to newest first, so the slider is never empty for lack of sales.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function best_selling( $config ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Registry callback signature.
		return array(
			'meta_key' => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Indexed WooCommerce sort key.
			'orderby'  => array(
				'meta_value_num' => 'DESC',
				'date'           => 'DESC',
			),
		);
	}

	/**
	 * Top rated: only products with a rating, highest first.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function top_rated( $config ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- Registry callback signature.
		return array(
			'meta_key'     => '_wc_average_rating', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- WooCommerce rating sort key.
			'meta_value'   => '0', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Only rated products.
			'meta_compare' => '>',
			'meta_type'    => 'DECIMAL(3,2)',
			'orderby'      => array(
				'meta_value_num' => 'DESC',
				'date'           => 'DESC',
			),
		);
	}

	/**
	 * Hand-picked products in the picked order. Catalog-hidden products
	 * are allowed (the registry item sets `includeHidden`); deleted or
	 * unpublished ids drop out through the `publish` status rule.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function hand_picked( $config ) {
		$ids = array_values( array_filter( array_map( 'absint', (array) ( $config['productIds'] ?? array() ) ) ) );

		return array(
			'include' => $ids ? $ids : self::NONE,
			'orderby' => 'include',
		);
	}

	/**
	 * Products in the chosen categories and tags, newest first. No
	 * existing term (none picked, or all deleted) means no products, never
	 * the whole catalog.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function terms( $config ) {
		$tax_query = self::tax_query( $config );

		return array_merge(
			self::latest( $config ),
			null === $tax_query ? array( 'include' => self::NONE ) : array( 'tax_query' => $tax_query ) // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		);
	}

	/**
	 * Related products of the current product (or `relatedTo`), in
	 * WooCommerce's random related order. Without a product, falls back to
	 * `latest` or shows nothing (`relatedFallback`).
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function related( $config ) {
		$product_id = (int) ( $config['relatedTo'] ?? 0 );
		if ( $product_id <= 0 ) {
			$product_id = self::current_product_id( $config );
		}

		if ( $product_id <= 0 ) {
			return 'hide' === ( $config['relatedFallback'] ?? 'latest' ) ? array( 'include' => self::NONE ) : self::latest( $config );
		}

		$limit = max( 1, (int) ( $config['perPage'] ?? 8 ) );
		$ids   = array_values( array_diff( array_map( 'absint', (array) wc_get_related_products( $product_id, $limit ) ), array( $product_id ) ) );

		return array(
			'include' => $ids ? $ids : self::NONE,
			'orderby' => 'include',
		);
	}

	/**
	 * The product the page is about: the queried product on a single
	 * product page, else the global `$product` (single-product templates,
	 * product loops). The block passes its `postId` context through the
	 * filter.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return int 0 when there is none.
	 */
	public static function current_product_id( $config = array() ) {
		$id = 0;

		if ( function_exists( 'is_singular' ) && is_singular( 'product' ) ) {
			$id = (int) get_queried_object_id();
		}

		if ( ! $id && isset( $GLOBALS['product'] ) && $GLOBALS['product'] instanceof \WC_Product ) {
			$id = (int) $GLOBALS['product']->get_id();
		}

		/**
		 * Filters the current product id used by contextual sources such
		 * as `related`.
		 *
		 * @param int   $id     Product id, 0 when there is none.
		 * @param array $config Normalized config.
		 *
		 * @since 1.0.0
		 */
		return max( 0, (int) apply_filters( 'salemint_product_slider_current_product_id', $id, $config ) );
	}

	/**
	 * Category/tag narrowing for sources with `termFilter` (e.g. "best
	 * sellers in Hoodies"). Nothing to narrow by returns the args as they
	 * are; picked terms that were all deleted match no product.
	 *
	 * @param array $args   Source args.
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function narrow( $args, $config ) {
		if ( empty( $config['categories'] ) && empty( $config['tags'] ) ) {
			return $args;
		}

		$tax_query = self::tax_query( $config );

		if ( null === $tax_query ) {
			$args['include'] = self::NONE;
			return $args;
		}

		$args['tax_query'] = array_merge( (array) ( $args['tax_query'] ?? array() ), $tax_query ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query

		return $args;
	}

	/**
	 * A tax_query for `categories` and `tags`. `any` matches a product in
	 * any picked term; `all` needs every picked term, with one clause per
	 * category so "include children" still means "this category or one
	 * of its children" for each.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return array|null Null when no picked term exists.
	 */
	public static function tax_query( $config ) {
		$categories = self::existing_terms( $config['categories'] ?? array(), 'product_cat' );
		$tags       = self::existing_terms( $config['tags'] ?? array(), 'product_tag' );

		if ( ! $categories && ! $tags ) {
			return null;
		}

		$children = ! empty( $config['includeChildren'] );
		$all      = 'all' === ( $config['termsOperator'] ?? 'any' );
		$clauses  = array();

		foreach ( array(
			'product_cat' => $categories,
			'product_tag' => $tags,
		) as $taxonomy => $ids ) {
			if ( ! $ids ) {
				continue;
			}

			foreach ( $all ? array_chunk( $ids, 1 ) : array( $ids ) as $terms ) {
				$clauses[] = array(
					'taxonomy'         => $taxonomy,
					'field'            => 'term_id',
					'terms'            => $terms,
					'include_children' => 'product_cat' === $taxonomy && $children,
					'operator'         => 'IN',
				);
			}
		}

		$clauses['relation'] = $all ? 'AND' : 'OR';

		return array( $clauses );
	}

	/**
	 * The ids of a taxonomy that still exist, in the given order.
	 *
	 * @param int[]  $ids      Term ids.
	 * @param string $taxonomy Taxonomy.
	 *
	 * @since 1.0.0
	 *
	 * @return int[]
	 */
	public static function existing_terms( $ids, $taxonomy ) {
		$ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $ids ) ) ) );

		if ( ! $ids ) {
			return array();
		}

		$found = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'include'    => $ids,
				'fields'     => 'ids',
				'hide_empty' => false,
			)
		);

		if ( is_wp_error( $found ) ) {
			return array();
		}

		return array_values( array_intersect( $ids, array_map( 'intval', (array) $found ) ) );
	}
}
