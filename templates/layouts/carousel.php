<?php
/**
 * Carousel layout: one scroll-snap row of slides with the navigation around
 * it, and a pause button when autoplay is on. Without the
 * .salemint-ps__toggle button autoplay stays off. Rendered inside the slider
 * root, after the heading.
 *
 * Override by copying to yourtheme/salemint-product-slider/layouts/carousel.php.
 *
 * @var array         $config          Normalized slider config.
 * @var array         $layout          Layout registry item.
 * @var string[]      $cards           Rendered card markup, in order.
 * @var WC_Product[]  $products        Products, in order.
 * @var bool          $show_navigation Whether some breakpoint needs navigation.
 * @var array         $navigation      Navigation markup: `before` and `after`
 *                                     the track, and `below` it (parts of
 *                                     layouts/partials/navigation.php).
 *
 * @package SaleMint\ProductSlider\Templates
 * @version 1.0.0
 */

defined( 'ABSPATH' ) || exit;

$salemint_ps_total = count( $cards );
?>
<div class="salemint-ps__viewport">
	<?php echo $navigation['before']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Navigation templates escape their own output. ?>
	<div class="salemint-ps__track">
		<?php
		foreach ( $cards as $salemint_ps_index => $salemint_ps_card ) :
			/* translators: 1: slide position, 2: number of slides. */
			$salemint_ps_label = sprintf( __( '%1$d of %2$d', 'salemint-product-slider-blocks-for-woocommerce' ), $salemint_ps_index + 1, $salemint_ps_total );
			?>
			<div class="salemint-ps__slide" role="group" aria-roledescription="<?php esc_attr_e( 'slide', 'salemint-product-slider-blocks-for-woocommerce' ); ?>" aria-label="<?php echo esc_attr( $salemint_ps_label ); ?>">
				<?php echo $salemint_ps_card; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card templates escape their own output. ?>
			</div>
		<?php endforeach; ?>
	</div>
	<?php echo $navigation['after']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Navigation templates escape their own output. ?>
</div>
<?php echo $navigation['below']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Navigation templates escape their own output. ?>
<?php if ( $show_navigation && $config['autoplay'] ) : ?>
	<button type="button" class="salemint-ps__toggle" aria-pressed="false" hidden>
		<svg class="salemint-ps__toggle-icon salemint-ps__toggle-icon--pause" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M7 5h3v14H7zM14 5h3v14h-3z" fill="currentColor"/></svg>
		<svg class="salemint-ps__toggle-icon salemint-ps__toggle-icon--play" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M8 5l11 7-11 7z" fill="currentColor"/></svg>
		<span class="salemint-ps__toggle-label"><?php esc_html_e( 'Pause', 'salemint-product-slider-blocks-for-woocommerce' ); ?></span>
	</button>
<?php endif; ?>
<div class="salemint-ps__live" aria-live="polite" aria-atomic="true"></div>
