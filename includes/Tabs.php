<?php
/**
 * Category filter tabs.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider;

defined( 'ABSPATH' ) || exit;

/**
 * A row of product category tabs above a carousel or grid (spec 12). Each
 * tab shows the block's own query with one more `product_cat` constraint.
 *
 * The active tab travels in the config as `activeTab`. It is not a schema
 * attribute, so no entry point can set it directly: the Renderer and the
 * REST route add it after choosing or validating the tab. Tab id 0 is
 * "All" and adds no constraint.
 *
 * The page URL keeps the tab of every slider in one query var,
 * `salemint_ps_tab={sliderId}:{termSlug}`, with a comma between sliders.
 * No entry means the slider's first tab.
 */
class Tabs {

	/**
	 * Default query var holding the active tabs.
	 *
	 * @since 1.0.0
	 */
	const QUERY_VAR = 'salemint_ps_tab';

	/**
	 * Whether a config shows tabs: they are on, the layout supports them
	 * and there are at least two to choose from.
	 *
	 * @param array $config Normalized config.
	 * @param array $layout Layout registry item.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function is_active( $config, $layout ) {
		if ( empty( $config['tabs'] ) || empty( $config['tabsTerms'] ) ) {
			return false;
		}

		return in_array( 'filter-tabs', (array) ( $layout['supports'] ?? array() ), true )
			&& count( $config['tabsTerms'] ) + (int) ! empty( $config['tabsAll'] ) > 1;
	}

	/**
	 * Whether the config has a tab with this id.
	 *
	 * @param array $config Normalized config.
	 * @param array $layout Layout registry item.
	 * @param int   $tab    Term id, 0 for All.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function is_valid( $config, $layout, $tab ) {
		if ( ! self::is_active( $config, $layout ) ) {
			return false;
		}

		return 0 === (int) $tab ? ! empty( $config['tabsAll'] ) : in_array( (int) $tab, $config['tabsTerms'], true );
	}

	/**
	 * The tabs of a slider and the active one.
	 *
	 * @param array    $config Normalized config.
	 * @param array    $layout Layout registry item.
	 * @param int|null $tab    Tab a REST request asked for; null reads the URL.
	 *
	 * @since 1.0.0
	 *
	 * @return array|null `items` and `active`; null when no tabs are shown.
	 */
	public static function state( $config, $layout, $tab = null ) {
		if ( ! self::is_active( $config, $layout ) ) {
			return null;
		}

		$items     = self::items( $config );
		$requested = null !== $tab && self::is_valid( $config, $layout, $tab );

		// Without a category left to choose there is nothing to filter. A
		// requested tab still renders, so it can say that it is empty.
		if ( ! $requested && ! array_filter( array_column( $items, 'id' ) ) ) {
			return null;
		}

		if ( $requested ) {
			$active = (int) $tab;
		} else {
			$active = (int) $items[0]['id'];
			$slug   = self::requested_slug( $config );

			foreach ( $items as $item ) {
				if ( '' !== $slug && '' !== $item['slug'] && urldecode( $item['slug'] ) === $slug ) {
					$active = (int) $item['id'];
					break;
				}
			}
		}

		return array(
			'items'  => $items,
			'active' => $active,
		);
	}

	/**
	 * The tabs to show: "All" when on, then every chosen category that
	 * still exists and has products, in the chosen order.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return array List of `id` (int), `slug` (empty for All), `label`.
	 */
	public static function items( $config ) {
		$found = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'include'    => $config['tabsTerms'],
				'hide_empty' => false,
			)
		);
		$terms = array();

		foreach ( is_wp_error( $found ) ? array() : (array) $found as $term ) {
			$terms[ (int) $term->term_id ] = $term;
		}

		$items = array();

		if ( ! empty( $config['tabsAll'] ) ) {
			$label   = trim( (string) $config['tabsAllLabel'] );
			$items[] = array(
				'id'    => 0,
				'slug'  => '',
				'label' => '' !== $label ? $label : Config::default_tabs_all_label(),
			);
		}

		foreach ( $config['tabsTerms'] as $id ) {
			if ( ! isset( $terms[ $id ] ) || ! Query_Builder::has_products( self::query_config( $config, $id ) ) ) {
				continue;
			}

			$items[] = array(
				'id'    => $id,
				'slug'  => (string) $terms[ $id ]->slug,
				'label' => (string) $terms[ $id ]->name,
			);
		}

		/**
		 * Filters the tabs of a slider, to change labels or order. REST
		 * requests only accept ids from `tabsTerms` (and 0 for All).
		 *
		 * @param array $items  List of `id`, `slug`, `label`.
		 * @param array $config Normalized config.
		 *
		 * @since 1.0.0
		 */
		$items = (array) apply_filters( 'salemint_product_slider_tabs', $items, $config );
		$valid = array();

		foreach ( $items as $item ) {
			if ( isset( $item['id'], $item['label'] ) ) {
				$valid[] = $item + array( 'slug' => '' );
			}
		}

		return $valid;
	}

	/**
	 * The config that queries one tab.
	 *
	 * @param array $config Normalized config.
	 * @param int   $tab    Term id, 0 for All.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function query_config( $config, $tab ) {
		$config['activeTab'] = (int) $tab;

		return $config;
	}

	/**
	 * Add the active tab's category to query args. It narrows whatever the
	 * source already asks for.
	 *
	 * @param array $args   wc_get_products() args.
	 * @param array $config Config, with `activeTab`.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public static function constrain( $args, $config ) {
		$term_id = (int) ( $config['activeTab'] ?? 0 );

		if ( $term_id <= 0 ) {
			return $args;
		}

		$args['tax_query'][] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			'taxonomy'         => 'product_cat',
			'field'            => 'term_id',
			'terms'            => array( $term_id ),
			'include_children' => ! empty( $config['includeChildren'] ),
			'operator'         => 'IN',
		);

		/**
		 * Filters the query args of one tab.
		 *
		 * @param array $args    wc_get_products() args with the tab's
		 *                       category constraint.
		 * @param int   $term_id Category of the tab.
		 * @param array $config  Normalized config.
		 *
		 * @since 1.0.0
		 */
		return (array) apply_filters( 'salemint_product_slider_tab_query_args', $args, $term_id, $config );
	}

	/**
	 * Message of a tab with no products.
	 *
	 * @param array $config Normalized config.
	 * @param int   $tab    Term id, 0 for All.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function empty_message( $config, $tab ) {
		/**
		 * Filters the message of a tab with no products.
		 *
		 * @param string $message Plain text.
		 * @param int    $tab     Term id, 0 for All.
		 * @param array  $config  Normalized config.
		 *
		 * @since 1.0.0
		 */
		return (string) apply_filters( 'salemint_product_slider_tab_empty_message', __( 'No products found.', 'salemint-product-slider-blocks-for-woocommerce' ), (int) $tab, $config );
	}

	/**
	 * The query var holding the active tabs.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function query_var() {
		/**
		 * Filters the query var of the active filter tabs.
		 *
		 * @param string $query_var Query var name.
		 *
		 * @since 1.0.0
		 */
		$var = sanitize_key( (string) apply_filters( 'salemint_product_slider_tab_query_var', self::QUERY_VAR ) );

		return '' !== $var ? $var : self::QUERY_VAR;
	}

	/**
	 * This slider's name inside the query var.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function key( $config ) {
		$key = sanitize_key( (string) ( $config['sliderId'] ?? '' ) );

		return '' !== $key ? $key : 'tabs';
	}

	/**
	 * Category slug the URL asks this slider for, empty when none.
	 *
	 * @param array $config Normalized config.
	 *
	 * @since 1.0.0
	 *
	 * @return string Decoded slug.
	 */
	public static function requested_slug( $config ) {
		return self::requested()[ self::key( $config ) ] ?? '';
	}

	/**
	 * URL that shows a tab without JavaScript. Other sliders keep their
	 * tabs; this slider starts again on its first page.
	 *
	 * @param array  $config Normalized config.
	 * @param string $slug   Category slug, empty for the first tab.
	 *
	 * @since 1.0.0
	 *
	 * @return string Unescaped URL.
	 */
	public static function url( $config, $slug ) {
		$entries = self::requested();
		$key     = self::key( $config );

		if ( '' === $slug ) {
			unset( $entries[ $key ] );
		} else {
			$entries[ $key ] = urldecode( $slug );
		}

		$pairs = array();
		foreach ( $entries as $name => $value ) {
			$pairs[] = $name . ':' . rawurlencode( $value );
		}

		$url = $pairs ? add_query_arg( self::query_var(), implode( ',', $pairs ) ) : remove_query_arg( self::query_var() );
		$url = remove_query_arg( Pagination::query_var( $config ), $url );

		return remove_query_arg( Pagination::seed_var( $config ), $url );
	}

	/**
	 * Every slider's tab in the URL.
	 *
	 * @since 1.0.0
	 *
	 * @return array Slider key => decoded category slug.
	 */
	private static function requested() {
		$var = self::query_var();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only filtering.
		$value   = isset( $_GET[ $var ] ) && is_string( $_GET[ $var ] ) ? sanitize_text_field( wp_unslash( $_GET[ $var ] ) ) : '';
		$entries = array();

		foreach ( explode( ',', $value ) as $pair ) {
			$parts = explode( ':', $pair, 2 );
			$key   = sanitize_key( $parts[0] );

			if ( '' !== $key && ! empty( $parts[1] ) ) {
				$entries[ $key ] = $parts[1];
			}
		}

		return $entries;
	}
}
