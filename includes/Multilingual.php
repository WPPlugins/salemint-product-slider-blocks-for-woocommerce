<?php
/**
 * WPML and Polylang support.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider;

defined( 'ABSPATH' ) || exit;

/**
 * Maps the product and category ids saved in a slider to the current
 * language (spec 15). Schema rules with `translate` (`product`,
 * `product_cat` or `product_tag`) name the attributes that hold ids.
 * Both plugins filter product queries by language themselves.
 */
class Multilingual {

	/**
	 * Current language code: Polylang's, else WPML's.
	 *
	 * @since 1.0.0
	 *
	 * @return string Empty without a multilingual plugin; `all` when the
	 *                admin shows every language.
	 */
	public static function current_language() {
		$language = function_exists( 'pll_current_language' )
			? pll_current_language()
			: apply_filters( 'wpml_current_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's hook.

		return is_string( $language ) ? $language : '';
	}

	/**
	 * The language REST requests of this page should ask for.
	 *
	 * @since 1.0.0
	 *
	 * @return string Empty when there is none to ask for.
	 */
	public static function request_language() {
		$language = self::current_language();

		return 'all' === $language ? '' : $language;
	}

	/**
	 * A config with its saved ids in the current language. A list with no
	 * translated id left holds `0`, which matches nothing: an empty list
	 * would lift the restriction. A single id without a translation stays.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function map_config( array $config ) {
		foreach ( Config::schema( $config['type'] ?? 'product' ) as $name => $rule ) {
			if ( empty( $rule['translate'] ) || empty( $config[ $name ] ) ) {
				continue;
			}

			$mapped = self::map_ids( (array) $config[ $name ], (string) $rule['translate'] );

			if ( is_array( $config[ $name ] ) ) {
				$config[ $name ] = $mapped ? $mapped : array( 0 );
			} elseif ( ! empty( $mapped[0] ) ) {
				$config[ $name ] = $mapped[0];
			}
		}

		return $config;
	}

	/**
	 * Product or term ids in the current language, in the same order. Ids
	 * without a translation are dropped, unless WPML displays the original
	 * ("display as translated").
	 *
	 * @param int[]  $ids  Ids.
	 * @param string $type `product`, `product_cat` or `product_tag`.
	 *
	 * @since 1.0.0
	 *
	 * @return int[]
	 */
	public static function map_ids( array $ids, $type ) {
		$ids = array_values( array_map( 'absint', $ids ) );

		if ( '' !== self::request_language() ) {
			$ids = self::translate( $ids, $type );
		}

		/**
		 * Filters the ids a slider queries, after WPML and Polylang mapping.
		 *
		 * @param int[]  $ids  Ids.
		 * @param string $type `product`, `product_cat` or `product_tag`.
		 *
		 * @since 1.0.0
		 */
		return array_values( array_map( 'absint', (array) apply_filters( 'salemint_product_slider_map_ids', $ids, $type ) ) );
	}

	/**
	 * Look up the translations.
	 *
	 * @param int[]  $ids  Ids.
	 * @param string $type `product`, `product_cat` or `product_tag`.
	 *
	 * @since 1.0.0
	 *
	 * @return int[]
	 */
	private static function translate( array $ids, $type ) {
		$is_post = 'product' === $type;

		if ( function_exists( 'pll_get_post' ) ) {
			// Types Polylang doesn't translate have one id for every language.
			if ( ! ( $is_post ? pll_is_translated_post_type( $type ) : pll_is_translated_taxonomy( $type ) ) ) {
				return $ids;
			}

			$mapped = array_map( $is_post ? 'pll_get_post' : 'pll_get_term', $ids );
		} elseif ( has_filter( 'wpml_object_id' ) ) {
			// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's hooks.
			$keep   = (bool) apply_filters( $is_post ? 'wpml_is_display_as_translated_post_type' : 'wpml_is_display_as_translated_taxonomy', false, $type ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- WPML's hooks.
			$mapped = array_map( fn( $id ) => apply_filters( 'wpml_object_id', $id, $type, $keep ), $ids );
			// phpcs:enable
		} else {
			return $ids;
		}

		return array_values( array_unique( array_filter( array_map( 'absint', $mapped ) ) ) );
	}
}
