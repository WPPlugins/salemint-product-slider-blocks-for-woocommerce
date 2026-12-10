<?php
/**
 * Carousel navigation: one arrow button, or the dot list. Buttons stay
 * hidden until the view module is ready, so there are no dead controls
 * without JavaScript.
 *
 * Override by copying to yourtheme/salemint-product-slider/layouts/partials/navigation.php.
 * Keep the .salemint-ps__arrow and .salemint-ps__dots classes; the view
 * module finds the controls by them and fills the dot list.
 *
 * @var array  $config    Normalized slider config.
 * @var string $type      `arrow` or `dots`.
 * @var string $direction Arrows only: `prev` or `next`.
 * @var string $label     Arrows only: accessible name.
 * @var string $icon      Arrows only: icon markup.
 *
 * @package SaleMint\ProductSlider\Templates
 * @version 1.0.0
 */

defined( 'ABSPATH' ) || exit;
?>
<?php if ( 'arrow' === $type ) : ?>
	<button type="button" class="salemint-ps__arrow salemint-ps__nav salemint-ps__arrow--<?php echo esc_attr( $direction ); ?>" aria-label="<?php echo esc_attr( $label ); ?>" data-wp-on--click="actions.<?php echo esc_attr( $direction ); ?>" hidden>
		<?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Plugin SVG, or the salemint_product_slider_arrow_icon filter's own markup. ?>
	</button>
<?php elseif ( 'dots' === $type ) : ?>
	<div class="salemint-ps__dots salemint-ps__nav" role="group" aria-label="<?php esc_attr_e( 'Choose a page', 'salemint-product-slider-blocks-for-woocommerce' ); ?>"></div>
<?php endif; ?>
