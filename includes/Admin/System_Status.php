<?php
/**
 * Template overrides on the WooCommerce > Status screen.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Lists the theme's copies of the plugin's templates and flags outdated
 * ones (spec 07 §5). WooCommerce's own Templates table only checks
 * WooCommerce's templates, so this adds a table of its own.
 */
class System_Status {

	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'woocommerce_system_status_report', array( $this, 'render' ) );
	}

	/**
	 * The plugin's templates that the theme overrides.
	 *
	 * @since 1.0.0
	 *
	 * @return array List of `file`, `version`, `core_version` and `outdated`.
	 */
	public static function overrides() {
		$overrides = array();

		foreach ( \WC_Admin_Status::scan_template_files( untrailingslashit( SALEMINT_PRODUCT_SLIDER_TEMPLATE_PATH ) ) as $file ) {
			$default = SALEMINT_PRODUCT_SLIDER_TEMPLATE_PATH . $file;
			$located = salemint_product_slider_locate_template( $file );

			if ( 'index.php' === basename( $file ) || $located === $default || ! file_exists( $located ) ) {
				continue;
			}

			$version      = \WC_Admin_Status::get_file_version( $located );
			$core_version = \WC_Admin_Status::get_file_version( $default );

			$overrides[] = array(
				'file'         => str_replace( ABSPATH, '', $located ),
				'version'      => $version,
				'core_version' => $core_version,
				'outdated'     => version_compare( $version, $core_version, '<' ),
			);
		}

		return $overrides;
	}

	/**
	 * Print the table; nothing when the theme has no overrides.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function render() {
		$overrides = self::overrides();

		if ( ! $overrides ) {
			return;
		}
		?>
		<table class="wc_status_table widefat" cellspacing="0">
			<thead>
				<tr>
					<th colspan="3" data-export-label="Product Slider Templates"><h2><?php esc_html_e( 'Product Slider templates', 'salemint-product-slider-blocks-for-woocommerce' ); ?></h2></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $overrides as $override ) : ?>
					<tr>
						<td data-export-label="Override"><?php esc_html_e( 'Override', 'salemint-product-slider-blocks-for-woocommerce' ); ?>:</td>
						<td class="help">&nbsp;</td>
						<td>
							<code><?php echo esc_html( $override['file'] ); ?></code>
							<?php if ( $override['outdated'] ) : ?>
								<br><mark class="error"><span class="dashicons dashicons-warning"></span>
								<?php
								echo esc_html(
									'' === $override['version']
										/* translators: %s: current template version. */
										? sprintf( __( 'Version header is missing. The current version is %s', 'salemint-product-slider-blocks-for-woocommerce' ), $override['core_version'] )
										/* translators: 1: version of the theme's copy, 2: current template version. */
										: sprintf( __( 'Version %1$s is out of date. The current version is %2$s', 'salemint-product-slider-blocks-for-woocommerce' ), $override['version'], $override['core_version'] )
								);
								?>
								</mark>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}
}
