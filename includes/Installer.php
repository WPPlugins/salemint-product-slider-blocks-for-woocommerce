<?php
/**
 * The Installer class.
 *
 * @package SaleMint\ProductSlider
 */

namespace SaleMint\ProductSlider;

defined( 'ABSPATH' ) || exit;

/**
 * Activation-time setup.
 */
class Installer {

	/**
	 * Option holding the first-install timestamp.
	 *
	 * @since 1.0.0
	 */
	const INSTALLED_OPTION = 'salemint_product_slider_installed';

	/**
	 * Option holding the installed plugin version.
	 *
	 * @since 1.0.0
	 */
	const VERSION_OPTION = 'salemint_product_slider_version';

	/**
	 * Run the installer.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function run() {
		$this->add_version();
	}

	/**
	 * Record the first-install time and the current version.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function add_version() {
		if ( ! get_option( self::INSTALLED_OPTION ) ) {
			update_option( self::INSTALLED_OPTION, time() );
		}

		update_option( self::VERSION_OPTION, SALEMINT_PRODUCT_SLIDER_VERSION );
	}
}
