<?php
/**
 * Circle category card: round image with the name below it.
 *
 * Override by copying to yourtheme/salemint-product-slider/categories/circle.php.
 * The whole card is one link, so keep other links out of it.
 *
 * @var WP_Term $term        Category.
 * @var array   $config      Normalized category slider config.
 * @var string  $classes     CSS classes of the card.
 * @var string  $url         Category archive URL.
 * @var string  $image       Image markup; empty when hidden.
 * @var string  $name        Category name.
 * @var string  $count       Product count text; empty when hidden.
 * @var string  $description Short description; empty when hidden.
 *
 * @package SaleMint\ProductSlider\Templates
 * @version 1.0.0
 */

defined( 'ABSPATH' ) || exit;
?>
<a class="<?php echo esc_attr( $classes ); ?>" href="<?php echo esc_url( $url ); ?>">
	<?php if ( '' !== $image ) : ?>
		<span class="salemint-ps__media">
			<?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress and WooCommerce image markup. ?>
		</span>
	<?php endif; ?>
	<span class="salemint-ps__body">
		<span class="salemint-ps__term-name<?php echo $config['showName'] ? '' : ' is-hidden'; ?>"><?php echo esc_html( $name ); ?></span>
		<?php if ( '' !== $count ) : ?>
			<span class="salemint-ps__term-count"><?php echo esc_html( $count ); ?></span>
		<?php endif; ?>
		<?php if ( '' !== $description ) : ?>
			<span class="salemint-ps__term-description"><?php echo esc_html( $description ); ?></span>
		<?php endif; ?>
	</span>
</a>
