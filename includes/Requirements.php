<?php
/**
 * What the plugin needs to run.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider;

defined( 'ABSPATH' ) || exit;

/**
 * WordPress and WooCommerce requirements (spec 15 §3). The PHP version is
 * checked in the main file, before anything else is loaded.
 */
class Requirements {

	/**
	 * Oldest supported WordPress.
	 *
	 * @since 1.0.0
	 */
	const WP = '6.5';

	/**
	 * Oldest supported WooCommerce.
	 *
	 * @since 1.0.0
	 */
	const WC = '8.2';

	/**
	 * The first requirement that isn't met.
	 *
	 * @param string      $wp_version WordPress version.
	 * @param string|null $wc_version WooCommerce version; null when inactive.
	 *
	 * @since 1.0.0
	 *
	 * @return string `wordpress`, `woocommerce-missing`, `woocommerce-old`,
	 *                or empty when everything is met.
	 */
	public static function unmet( $wp_version, $wc_version ) {
		// Betas and release candidates count as their release.
		$release = static fn( $version ) => preg_replace( '/-.*$/', '', (string) $version );

		if ( version_compare( $release( $wp_version ), self::WP, '<' ) ) {
			return 'WordPress';
		}

		if ( null === $wc_version ) {
			return 'woocommerce-missing';
		}

		return version_compare( $release( $wc_version ), self::WC, '<' ) ? 'woocommerce-old' : '';
	}

	/**
	 * Notice text and fix link of an unmet requirement.
	 *
	 * @param string $problem Result of unmet().
	 *
	 * @since 1.0.0
	 *
	 * @return array `message`, `url` and `action` (link text).
	 */
	public static function notice( $problem ) {
		if ( 'WordPress' === $problem ) {
			return array(
				/* translators: %s: version number. */
				'message' => sprintf( __( 'SaleMint Product Slider needs WordPress %s or later.', 'salemint-product-slider-blocks-for-woocommerce' ), self::WP ),
				'url'     => admin_url( 'update-core.php' ),
				'action'  => __( 'Update WordPress', 'salemint-product-slider-blocks-for-woocommerce' ),
			);
		}

		if ( 'woocommerce-old' === $problem ) {
			return array(
				/* translators: %s: version number. */
				'message' => sprintf( __( 'SaleMint Product Slider needs WooCommerce %s or later.', 'salemint-product-slider-blocks-for-woocommerce' ), self::WC ),
				'url'     => admin_url( 'plugins.php' ),
				'action'  => __( 'Update WooCommerce', 'salemint-product-slider-blocks-for-woocommerce' ),
			);
		}

		$file      = 'woocommerce/woocommerce.php';
		$installed = defined( 'WP_PLUGIN_DIR' ) && file_exists( WP_PLUGIN_DIR . '/' . $file );

		return array(
			'message' => __( 'SaleMint Product Slider needs WooCommerce.', 'salemint-product-slider-blocks-for-woocommerce' ),
			'url'     => $installed
				? wp_nonce_url( admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $file ) ), 'activate-plugin_' . $file )
				: admin_url( 'plugin-install.php?tab=search&type=term&s=woocommerce' ),
			'action'  => $installed
				? __( 'Activate WooCommerce', 'salemint-product-slider-blocks-for-woocommerce' )
				: __( 'Install WooCommerce', 'salemint-product-slider-blocks-for-woocommerce' ),
		);
	}
}
