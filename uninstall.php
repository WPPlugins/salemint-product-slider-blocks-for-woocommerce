<?php
/**
 * Uninstall: remove the plugin's options and query cache (spec 15). Slider
 * blocks and shortcodes stay in content; they just stop rendering.
 *
 * @package SaleMint\ProductSlider
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Remove the current site's data. The Pro add-on's options share the
 * prefix and are left for Pro to remove.
 *
 * @since 1.0.0
 *
 * @return void
 */
function salemint_product_slider_uninstall_site() {
	global $wpdb;

	$names = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Core has no way to list options by prefix.
		$wpdb->prepare(
			"SELECT option_name FROM {$wpdb->options} WHERE ( option_name LIKE %s AND option_name NOT LIKE %s ) OR option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( 'salemint_product_slider_' ) . '%',
			$wpdb->esc_like( 'salemint_product_slider_pro_' ) . '%',
			$wpdb->esc_like( '_transient_salemint_ps_q_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_salemint_ps_q_' ) . '%'
		)
	);

	foreach ( $names as $name ) {
		delete_option( $name );
	}
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $salemint_ps_site_id ) {
		switch_to_blog( $salemint_ps_site_id );
		salemint_product_slider_uninstall_site();
		restore_current_blog();
	}
} else {
	salemint_product_slider_uninstall_site();
}
