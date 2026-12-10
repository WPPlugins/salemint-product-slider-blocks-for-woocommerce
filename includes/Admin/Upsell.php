<?php
/**
 * Pro upgrade ads in the admin, shown while Pro is not active.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Static, informational ads for Pro (spec 00, "Settings screen"): "Settings"
 * and "Get Pro" links on the Plugins screen, plus a pricing sidebar and a
 * locked preview of Pro's settings on WooCommerce > Settings > Product
 * Slider. None of it reads, saves or unlocks anything of Pro. While Pro is
 * active, or when the Pro URL is filtered to empty, the ads aren't shown, so
 * they disappear rather than turn into working fields. The block editor's
 * locked Pro panel follows the same rule through the editor's `proUrl`.
 */
class Upsell {

	/**
	 * Freemius checkout: Pro, 1 site (early-supporter coupon applied).
	 *
	 * @since 1.0.0
	 */
	const CHECKOUT_SINGLE_URL = 'https://checkout.freemius.com/plugin/48384/plan/85569/licenses/1/?coupon=earlysupporters';

	/**
	 * Freemius checkout: Pro, 3 sites.
	 *
	 * @since 1.0.0
	 */
	const CHECKOUT_THREE_URL = 'https://checkout.freemius.com/plugin/48384/plan/85569/licenses/3/';

	/**
	 * Freemius checkout: Pro, unlimited sites.
	 *
	 * @since 1.0.0
	 */
	const CHECKOUT_UNLIMITED_URL = 'https://checkout.freemius.com/plugin/48384/plan/85569/licenses/unlimited/';

	/**
	 * The plugin's WooCommerce settings tab id.
	 *
	 * @since 1.0.0
	 */
	const SETTINGS_TAB = 'salemint_product_slider';

	/**
	 * Handle of the ad stylesheet.
	 *
	 * @since 1.0.0
	 */
	const STYLE_HANDLE = 'salemint-product-slider-admin-upsell';

	/**
	 * Hook the ads.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_filter( 'plugin_action_links_' . plugin_basename( SALEMINT_PRODUCT_SLIDER_FILE ), array( $this, 'plugin_action_links' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_styles' ) );

		add_action( 'woocommerce_settings_' . self::SETTINGS_TAB, array( $this, 'open_settings_layout' ), 5 );
		add_action( 'woocommerce_settings_' . self::SETTINGS_TAB, array( $this, 'render_settings_preview' ), 15 );
		add_action( 'woocommerce_settings_' . self::SETTINGS_TAB, array( $this, 'close_settings_layout' ), 20 );
	}

	/**
	 * Whether the ads are shown: Pro isn't active and the Pro URL isn't
	 * filtered to empty.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public static function visible() {
		return '' !== salemint_product_slider_pro_url();
	}

	/**
	 * Put "Settings" first and, while the ads are shown, "Get Pro" last in
	 * the plugin's row on the Plugins screen.
	 *
	 * @param string[] $links Action links.
	 *
	 * @since 1.0.0
	 *
	 * @return string[]
	 */
	public function plugin_action_links( $links ) {
		$links = (array) $links;

		array_unshift(
			$links,
			sprintf(
				'<a href="%1$s">%2$s</a>',
				esc_url( admin_url( 'admin.php?page=wc-settings&tab=' . self::SETTINGS_TAB ) ),
				esc_html__( 'Settings', 'salemint-product-slider-blocks-for-woocommerce' )
			)
		);

		if ( self::visible() ) {
			$links['salemint_product_slider_get_pro'] = sprintf(
				'<a href="%1$s" target="_blank" rel="noopener noreferrer" style="color:#2563eb;font-weight:600;">%2$s<span class="screen-reader-text"> %3$s</span></a>',
				esc_url( salemint_product_slider_pro_url() ),
				esc_html__( 'Get Pro', 'salemint-product-slider-blocks-for-woocommerce' ),
				esc_html__( '(opens in a new tab)', 'salemint-product-slider-blocks-for-woocommerce' )
			);
		}

		return $links;
	}

	/**
	 * Enqueue the ad styles on the plugin's settings tab.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function enqueue_styles( $hook_suffix ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen detection.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';

		if ( 'woocommerce_page_wc-settings' === $hook_suffix && self::SETTINGS_TAB === $tab && self::visible() ) {
			wp_enqueue_style( self::STYLE_HANDLE );
		}
	}

	/**
	 * Open the two-column layout (settings and pricing sidebar) before the
	 * settings fields are printed.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function open_settings_layout() {
		if ( self::visible() ) {
			echo '<div class="salemint-ps-upsell-layout"><div class="salemint-ps-upsell-main">';
		}
	}

	/**
	 * Print the locked preview of Pro's settings below the section's own
	 * fields.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function render_settings_preview() {
		global $current_section;

		$preview = self::visible() ? $this->get_settings_preview( (string) $current_section ) : array();

		if ( ! $preview ) {
			return;
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The template escapes its output.
		echo salemint_product_slider_get_template_html(
			'admin/pro-settings-preview.php',
			array(
				'preview' => $preview,
				'pro_url' => salemint_product_slider_pro_url(),
			)
		);
	}

	/**
	 * Close the settings column and print the pricing sidebar.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function close_settings_layout() {
		if ( ! self::visible() ) {
			return;
		}

		echo '</div><aside class="salemint-ps-upsell-sidebar">';

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The template escapes its output.
		echo salemint_product_slider_get_template_html(
			'admin/pro-banner.php',
			array(
				'plans'   => $this->get_plans(),
				'pro_url' => salemint_product_slider_pro_url(),
			)
		);

		echo '</aside></div>';
	}

	/**
	 * The Pro license plans of the pricing sidebar. Prices are lifetime.
	 *
	 * @since 1.0.0
	 *
	 * @return array[] Each plan: name, price, regular (crossed-out price, may be empty), note, url, featured.
	 */
	public function get_plans() {
		return array(
			array(
				'name'     => __( '1 site', 'salemint-product-slider-blocks-for-woocommerce' ),
				'price'    => '$39',
				'regular'  => '$49',
				'note'     => __( 'Early-supporter price', 'salemint-product-slider-blocks-for-woocommerce' ),
				'url'      => self::CHECKOUT_SINGLE_URL,
				'featured' => true,
			),
			array(
				'name'     => __( '3 sites', 'salemint-product-slider-blocks-for-woocommerce' ),
				'price'    => '$69',
				'regular'  => '$147',
				'note'     => __( 'Best value', 'salemint-product-slider-blocks-for-woocommerce' ),
				'url'      => self::CHECKOUT_THREE_URL,
				'featured' => false,
			),
			array(
				'name'     => __( 'Unlimited sites', 'salemint-product-slider-blocks-for-woocommerce' ),
				'price'    => '$99',
				'regular'  => '',
				'note'     => __( 'For agencies and freelancers', 'salemint-product-slider-blocks-for-woocommerce' ),
				'url'      => self::CHECKOUT_UNLIMITED_URL,
				'featured' => false,
			),
		);
	}

	/**
	 * The locked preview of Pro's settings for a settings section: Pro's
	 * Auto placement, Analytics and Style presets sections (pro 12, 15, 16),
	 * on the General section only.
	 *
	 * @param string $section Current section ('' is General).
	 *
	 * @since 1.0.0
	 *
	 * @return array Empty when the section has no preview; otherwise title, text and fields.
	 */
	public function get_settings_preview( $section ) {
		if ( '' !== $section ) {
			return array();
		}

		return array(
			'title'  => __( 'Place, track and reuse sliders with Pro', 'salemint-product-slider-blocks-for-woocommerce' ),
			'text'   => __( 'Add sliders to the shop, product, cart and thank-you pages without editing templates, see the clicks, add-to-carts and revenue of each slider, and reuse slider styles across pages and sites.', 'salemint-product-slider-blocks-for-woocommerce' ),
			'fields' => array(
				array(
					'title' => __( 'Single product page', 'salemint-product-slider-blocks-for-woocommerce' ),
					'type'  => 'select',
					'value' => __( 'After the summary: Smart source', 'salemint-product-slider-blocks-for-woocommerce' ),
				),
				array(
					'title' => __( 'Cart page', 'salemint-product-slider-blocks-for-woocommerce' ),
					'type'  => 'select',
					'value' => __( 'Below the cart: Cross-sells', 'salemint-product-slider-blocks-for-woocommerce' ),
				),
				array(
					'title' => __( 'Thank-you page', 'salemint-product-slider-blocks-for-woocommerce' ),
					'type'  => 'select',
					'value' => __( 'Below the order: Recently viewed', 'salemint-product-slider-blocks-for-woocommerce' ),
				),
				array(
					'title'   => __( 'Slider analytics', 'salemint-product-slider-blocks-for-woocommerce' ),
					'type'    => 'checkbox',
					'label'   => __( 'Count impressions, clicks, add-to-carts and revenue of each slider', 'salemint-product-slider-blocks-for-woocommerce' ),
					'checked' => true,
				),
				array(
					'title' => __( 'Style presets', 'salemint-product-slider-blocks-for-woocommerce' ),
					'type'  => 'select',
					'value' => __( 'Homepage hero, Sale carousel, Related grid', 'salemint-product-slider-blocks-for-woocommerce' ),
				),
			),
		);
	}
}
