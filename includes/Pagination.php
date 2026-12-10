<?php
/**
 * Grid pagination helpers.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider;

defined( 'ABSPATH' ) || exit;

/**
 * Page state and markup for layouts that page their products (spec 03).
 *
 * Every slider reads its own query var, `salemint_ps_page_{sliderId}`, so
 * page links work without JavaScript and paging one grid never changes
 * another. With JavaScript the links fetch the page from the REST route
 * instead and swap the cards in place. A grid in random order also keeps
 * its seed in `salemint_ps_seed_{sliderId}`, so its pages never repeat a
 * product (spec 05).
 */
class Pagination {

	/**
	 * Prefix of the per-slider page query var.
	 *
	 * @since 1.0.0
	 */
	const QUERY_VAR_PREFIX = 'salemint_ps_page_';

	/**
	 * Prefix of the per-slider random order seed query var (spec 05).
	 *
	 * @since 1.0.0
	 */
	const SEED_VAR_PREFIX = 'salemint_ps_seed_';

	/**
	 * Default number of visible page numbers.
	 *
	 * @since 1.0.0
	 */
	const DEFAULT_RANGE = 7;

	/**
	 * Whether a config pages its products: the layout supports pagination
	 * and a pagination type other than `none` is set.
	 *
	 * @param array $config Normalized config.
	 * @param array $layout Layout registry item.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function is_active( $config, $layout ) {
		return in_array( 'pagination', (array) ( $layout['supports'] ?? array() ), true )
			&& 'none' !== ( $config['pagination'] ?? 'none' );
	}

	/**
	 * The query var holding this slider's page.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function query_var( $config ) {
		$id = sanitize_key( (string) ( $config['sliderId'] ?? '' ) );

		return '' !== $id ? self::QUERY_VAR_PREFIX . $id : rtrim( self::QUERY_VAR_PREFIX, '_' );
	}

	/**
	 * The query var holding this slider's random order seed.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function seed_var( $config ) {
		$id = sanitize_key( (string) ( $config['sliderId'] ?? '' ) );

		return '' !== $id ? self::SEED_VAR_PREFIX . $id : rtrim( self::SEED_VAR_PREFIX, '_' );
	}

	/**
	 * Seed in the URL for this slider, 0 when absent or invalid.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return int
	 */
	public static function requested_seed( $config ) {
		$var = self::seed_var( $config );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only page navigation.
		return isset( $_GET[ $var ] ) ? Query_Controls::sanitize_seed( sanitize_text_field( wp_unslash( $_GET[ $var ] ) ) ) : 0;
	}

	/**
	 * Page requested in the URL for this slider, 1 when absent.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return int
	 */
	public static function requested_page( $config ) {
		$var = self::query_var( $config );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only page navigation.
		$page = isset( $_GET[ $var ] ) && is_scalar( $_GET[ $var ] ) ? absint( wp_unslash( $_GET[ $var ] ) ) : 1;

		return max( 1, $page );
	}

	/**
	 * URL of a page of this slider, keeping every other query arg (so the
	 * page state of other sliders on the page is kept).
	 *
	 * @param array $config Normalized config.
	 * @param int   $page   1-based page.
	 * @param int   $seed   Random order seed to keep, 0 for none.
	 *
	 * @since 1.0.0
	 *
	 * @return string Unescaped URL.
	 */
	public static function url( $config, $page, $seed = 0 ) {
		$var = self::query_var( $config );
		$url = $page > 1 ? add_query_arg( $var, (int) $page ) : remove_query_arg( $var );

		return $seed > 0 ? add_query_arg( self::seed_var( $config ), (int) $seed, $url ) : $url;
	}

	/**
	 * Page numbers to show, with null for a gap ("…"). At most `$range`
	 * numbers: the first, the last and a window around the current page.
	 *
	 * @param int $page  Current page.
	 * @param int $pages Number of pages.
	 * @param int $range Maximum visible numbers (at least 5).
	 *
	 * @since 1.0.0
	 *
	 * @return array List of int|null.
	 */
	public static function numbers( $page, $pages, $range = self::DEFAULT_RANGE ) {
		$pages = max( 0, (int) $pages );
		$range = max( 5, (int) $range );

		if ( $pages <= $range ) {
			return $pages ? range( 1, $pages ) : array();
		}

		$window = $range - 2;
		$start  = max( 2, (int) $page - intdiv( $window - 1, 2 ) );
		$end    = $start + $window - 1;

		if ( $end > $pages - 1 ) {
			$end   = $pages - 1;
			$start = $end - $window + 1;
		}

		$numbers = array( 1 );

		if ( $start > 2 ) {
			$numbers[] = null;
		}

		$numbers = array_merge( $numbers, range( $start, $end ) );

		if ( $end < $pages - 1 ) {
			$numbers[] = null;
		}

		$numbers[] = $pages;

		return $numbers;
	}

	/**
	 * Markup of the config's pagination type, from its registry callback.
	 *
	 * @param array $config Normalized config.
	 * @param array $state  `page`, `pages`, `total`, optional `seed`.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function render( $config, $state ) {
		$type = Registry::find( Registry::PAGINATION, $config['pagination'] ?? '' );

		if ( empty( $type['render_callback'] ) || ! is_callable( $type['render_callback'] ) ) {
			return '';
		}

		return (string) call_user_func( $type['render_callback'], $config, $state );
	}

	/**
	 * Numbered pagination: `‹ 1 2 3 … 9 ›` (spec 03). Nothing for a single
	 * page.
	 *
	 * @param array $config Normalized config.
	 * @param array $state  `page`, `pages`, `total`, and `seed` for a
	 *                      random order.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function render_numbers( $config, $state ) {
		$page  = (int) $state['page'];
		$pages = (int) $state['pages'];
		$seed  = (int) ( $state['seed'] ?? 0 );

		if ( $pages < 2 ) {
			return '';
		}

		/**
		 * Filters how many page numbers numbered pagination shows.
		 *
		 * @param int   $range  Visible numbers, at least 5.
		 * @param array $config Normalized config.
		 *
		 * @since 1.0.0
		 */
		$range = (int) apply_filters( 'salemint_product_slider_pagination_range', self::DEFAULT_RANGE, $config );

		$items = array();
		foreach ( self::numbers( $page, $pages, $range ) as $number ) {
			$items[] = null === $number ? null : array(
				'number'  => $number,
				'url'     => self::url( $config, $number, $seed ),
				'current' => $number === $page,
			);
		}

		return salemint_product_slider_get_template_html(
			'parts/pagination-numbers.php',
			array(
				'config' => $config,
				'page'   => $page,
				'pages'  => $pages,
				'items'  => $items,
				'prev'   => $page > 1 ? self::url( $config, $page - 1, $seed ) : '',
				'next'   => $page < $pages ? self::url( $config, $page + 1, $seed ) : '',
			)
		);
	}
}
