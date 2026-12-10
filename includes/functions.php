<?php
/**
 * Procedural helpers.
 *
 * @package SaleMint\ProductSlider
 *
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Directory inside the active (child) theme where the plugin's templates
 * can be overridden, e.g. yourtheme/salemint-product-slider/cards/classic.php.
 *
 * @since 1.0.0
 *
 * @return string Theme-relative path with a trailing slash.
 */
function salemint_product_slider_theme_template_path() {
	/**
	 * Filters the theme-relative directory searched for template overrides.
	 *
	 * @param string $path Theme-relative path with a trailing slash.
	 *
	 * @since 1.0.0
	 */
	return trailingslashit( apply_filters( 'salemint_product_slider_theme_template_path', 'salemint-product-slider/' ) );
}

/**
 * Locate a plugin template, letting the theme override it.
 *
 * Uses WooCommerce's own lookup: yourtheme/salemint-product-slider/$name,
 * then the plugin's templates/ directory.
 *
 * @param string $template_name Template path relative to templates/, e.g. "cards/classic.php".
 * @param string $default_path  Directory holding the default template.
 *                              Defaults to the plugin's templates/.
 *
 * @since 1.0.0
 *
 * @return string Absolute path.
 */
function salemint_product_slider_locate_template( $template_name, $default_path = '' ) {
	return wc_locate_template( $template_name, salemint_product_slider_theme_template_path(), $default_path ? $default_path : SALEMINT_PRODUCT_SLIDER_TEMPLATE_PATH );
}

/**
 * Render a plugin template and return its markup.
 *
 * @param string $template_name Template path relative to templates/, e.g. "cards/classic.php".
 * @param array  $args          Variables made available to the template.
 * @param string $default_path  Directory holding the default template, for
 *                              registry items that ship their own (Pro).
 *                              Defaults to the plugin's templates/.
 *
 * @since 1.0.0
 *
 * @return string
 */
function salemint_product_slider_get_template_html( $template_name, $args = array(), $default_path = '' ) {
	return wc_get_template_html( $template_name, $args, salemint_product_slider_theme_template_path(), $default_path ? $default_path : SALEMINT_PRODUCT_SLIDER_TEMPLATE_PATH );
}

/**
 * Render card elements in the given order (spec 06).
 *
 * @param string[]    $ids     Ordered element ids.
 * @param \WC_Product $product Product.
 * @param array       $config  Normalized config.
 *
 * @since 1.0.0
 *
 * @return string
 */
function salemint_product_slider_card_elements( $ids, $product, $config ) {
	return \SaleMint\ProductSlider\Card_Elements::render( $ids, $product, $config );
}

/**
 * Output one zone (`media` or `body`) of a card template (spec 07).
 *
 * Theme overrides that keep these calls get element order changes, such
 * as Pro's drag reordering, without editing the template.
 *
 * @param string      $zone    Zone id.
 * @param \WC_Product $product Product.
 * @param array       $config  Normalized config.
 *
 * @since 1.0.0
 *
 * @return void
 */
function salemint_ps_render_zone( $zone, $product, $config ) {
	$ids = \SaleMint\ProductSlider\Card_Elements::zone_ids( $zone, $config );

	echo \SaleMint\ProductSlider\Quick_View::zone_html( $zone, $ids, $product, $config ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Elements and the button escape their own output.
}

/**
 * Pro's page, for the upsell links: the "Get Pro" link on the Plugins
 * screen, the pricing sidebar and locked preview on the settings tab, and
 * the locked Pro panel in the block editor go to its pricing section; the
 * "More layouts in Pro" link goes to its layouts section. Empty while Pro
 * is active, so every ad disappears.
 *
 * @param string $section Section of the page (its anchor): `pricing` or `layouts`.
 *
 * @since 1.0.0
 *
 * @return string URL, or empty.
 */
function salemint_product_slider_pro_url( $section = 'pricing' ) {
	if ( defined( 'SALEMINT_PRODUCT_SLIDER_PRO_VERSION' ) ) {
		return '';
	}

	/**
	 * Filters Pro's page URL. Empty hides every Pro link.
	 *
	 * @param string $url     Pro page URL.
	 * @param string $section Section of the page: `pricing` or `layouts`.
	 *
	 * @since 1.0.0
	 */
	$url = (string) apply_filters( 'salemint_product_slider_pro_url', 'https://salemint.io/plugins/product-slider-blocks-for-woocommerce#' . sanitize_key( $section ), $section );

	return $url ? esc_url_raw( $url ) : '';
}
