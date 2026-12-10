<?php
/**
 * Overlay product card: the image fills the card, with the text on a gradient
 * at the bottom. The button slides up on hover and focus, and is always
 * visible on touch devices.
 *
 * Override by copying to yourtheme/salemint-product-slider/cards/overlay.php.
 * Keep the two salemint_ps_render_zone() calls so element settings apply.
 *
 * @var WC_Product $product  Product.
 * @var array      $config   Normalized slider config.
 * @var string[]   $elements Ordered visible element ids.
 * @var string     $classes  CSS classes of the card.
 *
 * @package SaleMint\ProductSlider\Templates
 * @version 1.0.0
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="<?php echo esc_attr( $classes ); ?>">
	<div class="salemint-ps__media">
		<?php salemint_ps_render_zone( 'media', $product, $config ); ?>
	</div>
	<div class="salemint-ps__body">
		<?php salemint_ps_render_zone( 'body', $product, $config ); ?>
	</div>
</div>
