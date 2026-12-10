<?php
/**
 * Generation-keyed query cache.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider;

defined( 'ABSPATH' ) || exit;

/**
 * Query results live in transients whose key includes a global
 * "generation" number. Bumping the generation on product or term changes
 * invalidates every cached query at once, without deleting transients one
 * by one (spec 00, "Querying"). Stale transients simply expire.
 */
class Cache {

	/**
	 * Option holding the current cache generation.
	 *
	 * @since 1.0.0
	 */
	const GENERATION_OPTION = 'salemint_product_slider_cache_generation';

	/**
	 * Option holding the cache lifetime in seconds (0 disables the cache).
	 *
	 * @since 1.0.0
	 */
	const TTL_OPTION = 'salemint_product_slider_cache_ttl';

	/**
	 * Transient key prefix.
	 *
	 * @since 1.0.0
	 */
	const PREFIX = 'salemint_ps_q_';

	/**
	 * Hook the invalidation triggers.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		$product_hooks = array(
			'woocommerce_new_product',
			'woocommerce_update_product',
			'woocommerce_delete_product',
			'woocommerce_trash_product',
			'woocommerce_product_set_stock_status',
		);

		foreach ( $product_hooks as $hook ) {
			add_action( $hook, array( __CLASS__, 'flush' ) );
		}

		foreach ( array( 'product_cat', 'product_tag' ) as $taxonomy ) {
			add_action( "created_{$taxonomy}", array( __CLASS__, 'flush' ) );
			add_action( "edited_{$taxonomy}", array( __CLASS__, 'flush' ) );
			add_action( "delete_{$taxonomy}", array( __CLASS__, 'flush' ) );
		}

		// Dragging categories into a new order edits no term (spec 13).
		add_action( 'woocommerce_after_set_term_order', array( __CLASS__, 'flush' ) );
	}

	/**
	 * Invalidate every cached query by bumping the generation.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function flush() {
		update_option( self::GENERATION_OPTION, self::generation() + 1, true );

		/**
		 * Fires after the slider query cache was invalidated.
		 *
		 * @since 1.0.0
		 */
		do_action( 'salemint_product_slider_cache_flushed' );
	}

	/**
	 * Current cache generation.
	 *
	 * @since 1.0.0
	 *
	 * @return int
	 */
	public static function generation() {
		return absint( get_option( self::GENERATION_OPTION, 0 ) );
	}

	/**
	 * Cache lifetime in seconds; 0 means caching is off.
	 *
	 * @since 1.0.0
	 *
	 * @return int
	 */
	public static function ttl() {
		$ttl = get_option( self::TTL_OPTION, HOUR_IN_SECONDS );

		/**
		 * Filters the slider query cache lifetime in seconds. 0 disables it.
		 *
		 * @param int $ttl Seconds.
		 *
		 * @since 1.0.0
		 */
		return absint( apply_filters( 'salemint_product_slider_cache_ttl', is_numeric( $ttl ) ? (int) $ttl : HOUR_IN_SECONDS ) );
	}

	/**
	 * Transient key for a set of query args in the current generation.
	 *
	 * @param array $args wc_get_products() args.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function key( $args ) {
		// WPML and Polylang filter queries by language without changing args.
		return self::PREFIX . md5( wp_json_encode( $args ) . '|' . self::generation() . '|' . Multilingual::current_language() );
	}

	/**
	 * Read a cached result. A missing or corrupt entry is a miss.
	 *
	 * @param array $args wc_get_products() args.
	 *
	 * @since 1.0.0
	 *
	 * @return array|null
	 */
	public static function get( $args ) {
		if ( ! self::ttl() ) {
			return null;
		}

		$value = get_transient( self::key( $args ) );

		return is_array( $value ) && isset( $value['ids'], $value['total'], $value['pages'] ) && is_array( $value['ids'] ) ? $value : null;
	}

	/**
	 * Store a result.
	 *
	 * @param array $args  wc_get_products() args.
	 * @param array $value Result with `ids`, `total`, `pages`.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function set( $args, $value ) {
		$ttl = self::ttl();

		if ( $ttl ) {
			set_transient( self::key( $args ), $value, $ttl );
		}
	}
}
