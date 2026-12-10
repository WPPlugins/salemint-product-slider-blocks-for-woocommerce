<?php
/**
 * Category slider data and cards.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider;

defined( 'ABSPATH' ) || exit;

/**
 * The categories of a category slider and their cards (spec 13). Counts
 * come from WooCommerce's `product_count_product_cat` term meta, which
 * includes child categories and follows catalog visibility.
 */
class Categories {

	/**
	 * Product category taxonomy.
	 *
	 * @since 1.0.0
	 */
	const TAXONOMY = 'product_cat';

	/**
	 * Categories a config shows, in order. Hand-picked categories are the
	 * merchant's choice, so `hideEmpty` and `excludeDefault` don't apply to
	 * them and they keep the picked order.
	 *
	 * @param array $config Normalized category config.
	 *
	 * @since 1.0.0
	 *
	 * @return \WP_Term[]
	 */
	public static function query( $config ) {
		$args = self::terms_args( $config );

		// The key needs everything applied after get_terms() too.
		$key = array(
			'salemint_categories' => array_intersect_key( $config, array_flip( array( 'categorySource', 'hideEmpty', 'hideNoImage', 'orderBy', 'order', 'limit' ) ) ),
			'args'                => $args,
		);

		$cached = Cache::get( $key );

		if ( null !== $cached ) {
			// An empty `include` would return every category.
			return $cached['ids'] ? self::get_terms(
				array(
					'taxonomy'   => self::TAXONOMY,
					'include'    => $cached['ids'],
					'orderby'    => 'include',
					'hide_empty' => false,
				)
			) : array();
		}

		$terms = self::get_terms( $args );

		if ( $config['hideEmpty'] && 'hand-picked' !== $config['categorySource'] ) {
			$terms = array_filter( $terms, fn( $term ) => self::product_count( $term ) > 0 );
		}

		if ( $config['hideNoImage'] ) {
			$terms = array_filter( $terms, fn( $term ) => self::thumbnail_id( $term ) > 0 );
		}

		if ( 'count' === $config['orderBy'] && 'hand-picked' !== $config['categorySource'] ) {
			$direction = 'desc' === $config['order'] ? -1 : 1;
			// Stable: equal counts keep WooCommerce's term order.
			usort( $terms, fn( $a, $b ) => $direction * ( self::product_count( $a ) <=> self::product_count( $b ) ) );
		}

		$terms = array_slice( array_values( $terms ), 0, $config['limit'] );

		Cache::set(
			$key,
			array(
				'ids'   => array_map( fn( $term ) => (int) $term->term_id, $terms ),
				'total' => count( $terms ),
				'pages' => 1,
			)
		);

		return $terms;
	}

	/**
	 * The get_terms() args of a config.
	 *
	 * @param array $config Normalized category config.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	private static function terms_args( $config ) {
		$orderby = array(
			'menu_order' => 'menu_order',
			'name'       => 'name',
			'count'      => 'menu_order', // Sorted by the WooCommerce count afterwards.
			'id'         => 'term_id',
		);

		$args = array(
			'taxonomy'   => self::TAXONOMY,
			// Filtered afterwards, by the count that includes children.
			'hide_empty' => false,
			'orderby'    => $orderby[ $config['orderBy'] ],
			'order'      => strtoupper( $config['order'] ),
		);

		if ( 'hand-picked' === $config['categorySource'] ) {
			// `0` matches no term; an empty list would match all of them.
			$args['include'] = $config['categories'] ? $config['categories'] : array( 0 );
			$args['orderby'] = 'include';
			$args['order']   = 'ASC';
		} else {
			$args['parent'] = 'children-of' === $config['categorySource'] ? self::parent_id( $config ) : 0;

			$default_id = (int) get_option( 'default_product_cat', 0 );

			if ( $config['excludeDefault'] && $default_id ) {
				$args['exclude'] = array( $default_id ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- A get_terms() argument with one id, not a post query.
			}
		}

		/**
		 * Filters the get_terms() args of a category slider.
		 *
		 * @param array $args   get_terms() args.
		 * @param array $config Normalized category config.
		 *
		 * @since 1.0.0
		 */
		return (array) apply_filters( 'salemint_product_slider_category_terms_args', $args, $config );
	}

	/**
	 * Parent of a `children-of` slider: the category of the archive page
	 * with `useCurrentCategory`, else `parentCategory`. `0` means the
	 * top-level categories.
	 *
	 * @param array $config Normalized category config.
	 *
	 * @since 1.0.0
	 *
	 * @return int
	 */
	private static function parent_id( $config ) {
		if ( $config['useCurrentCategory'] && function_exists( 'is_product_category' ) && is_product_category() ) {
			return (int) get_queried_object_id();
		}

		return (int) $config['parentCategory'];
	}

	/**
	 * Run get_terms(), turning an error into no categories.
	 *
	 * @param array $args get_terms() args.
	 *
	 * @since 1.0.0
	 *
	 * @return \WP_Term[]
	 */
	private static function get_terms( $args ) {
		$terms = get_terms( $args );

		return is_array( $terms ) ? array_values( $terms ) : array();
	}

	/**
	 * Number of products in a category and its children.
	 *
	 * @param \WP_Term $term Category.
	 *
	 * @since 1.0.0
	 *
	 * @return int
	 */
	public static function product_count( $term ) {
		$count = get_term_meta( $term->term_id, 'product_count_' . self::TAXONOMY, true );

		return (int) ( '' === $count ? $term->count : $count );
	}

	/**
	 * Attachment id of the category image; 0 when none is set or the file
	 * is gone.
	 *
	 * @param \WP_Term $term Category.
	 *
	 * @since 1.0.0
	 *
	 * @return int
	 */
	public static function thumbnail_id( $term ) {
		$id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );

		return $id && wp_get_attachment_image_src( $id ) ? $id : 0;
	}

	/**
	 * The category's description as plain, shortened text.
	 *
	 * @param \WP_Term $term   Category.
	 * @param array    $config Normalized category config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function description( $term, $config ) {
		/**
		 * Filters the number of words in a category card's description.
		 *
		 * @param int      $words  Number of words.
		 * @param \WP_Term $term   Category.
		 * @param array    $config Normalized category config.
		 *
		 * @since 1.0.0
		 */
		$words = (int) apply_filters( 'salemint_product_slider_category_description_length', 20, $term, $config );

		return wp_trim_words( strip_shortcodes( (string) $term->description ), max( 1, $words ), '…' );
	}

	/**
	 * The product count as the card shows it.
	 *
	 * @param int    $count  Number of products.
	 * @param string $format `text` or `brackets`.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function count_text( $count, $format ) {
		if ( 'brackets' === $format ) {
			return '(' . number_format_i18n( $count ) . ')';
		}

		/* translators: %s: number of products. */
		return sprintf( _n( '%s product', '%s products', $count, 'salemint-product-slider-blocks-for-woocommerce' ), number_format_i18n( $count ) );
	}

	/**
	 * Markup of one category card, falling back to Tile when the template
	 * file is missing.
	 *
	 * @param \WP_Term $term   Category.
	 * @param array    $config Normalized category config, with `eagerImage`.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public static function card( $term, $config ) {
		$template = Registry::find( Registry::CATEGORY_TEMPLATES, $config['categoryTemplate'] );

		if ( ! file_exists( salemint_product_slider_locate_template( $template['template'], $template['default_path'] ?? '' ) ) ) {
			$template = Registry::find( Registry::CATEGORY_TEMPLATES, '' );
		}

		$link = get_term_link( $term, self::TAXONOMY );

		$html = salemint_product_slider_get_template_html(
			$template['template'],
			array(
				'term'        => $term,
				'config'      => $config,
				'classes'     => 'salemint-ps__card salemint-ps__term salemint-ps__term--' . $template['id'],
				'url'         => is_string( $link ) ? $link : '',
				'image'       => $config['showImage'] ? self::image( $term, $config ) : '',
				'name'        => $term->name,
				'count'       => $config['showCount'] ? self::count_text( self::product_count( $term ), $config['countFormat'] ) : '',
				'description' => $config['showDescription'] ? self::description( $term, $config ) : '',
			),
			$template['default_path'] ?? ''
		);

		/**
		 * Filters the markup of one category card.
		 *
		 * @param string   $html   Card markup.
		 * @param \WP_Term $term   Category.
		 * @param array    $config Normalized category config.
		 *
		 * @since 1.0.0
		 */
		return (string) apply_filters( 'salemint_product_slider_category_card_html', $html, $term, $config );
	}

	/**
	 * The category image, or WooCommerce's placeholder. The alt text is
	 * empty: the card's link is named by the category name.
	 *
	 * @param \WP_Term $term   Category.
	 * @param array    $config Normalized category config.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	private static function image( $term, $config ) {
		$attributes = array(
			'class' => 'salemint-ps__image',
			'alt'   => '',
			'sizes' => Card_Elements::image_sizes_attribute( $config ),
		) + Card_Elements::loading_attributes( $config );

		$id = self::thumbnail_id( $term );

		if ( $id ) {
			return wp_get_attachment_image( $id, $config['imageSize'], false, $attributes );
		}

		unset( $attributes['sizes'] );

		return wc_placeholder_img( $config['imageSize'], $attributes );
	}
}
