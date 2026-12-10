<?php
/**
 * Numbered grid pagination: ‹ 1 2 3 … 9 ›. Links are real URLs, so pages
 * load without JavaScript; with JavaScript they swap the cards in place.
 * Keep `data-page` on the links for that.
 *
 * Override by copying to yourtheme/salemint-product-slider/parts/pagination-numbers.php.
 *
 * @var array  $config Normalized slider config.
 * @var int    $page   Current page.
 * @var int    $pages  Number of pages.
 * @var array  $items  Page numbers in order: `number`, `url`, `current`;
 *                     null for a gap.
 * @var string $prev   Previous page URL; empty on the first page.
 * @var string $next   Next page URL; empty on the last page.
 *
 * @package SaleMint\ProductSlider\Templates
 * @version 1.0.0
 */

defined( 'ABSPATH' ) || exit;
?>
<nav class="salemint-ps__pagination salemint-ps__pagination--numbers" aria-label="<?php esc_attr_e( 'Product pages', 'salemint-product-slider-blocks-for-woocommerce' ); ?>">
	<?php if ( $prev ) : ?>
		<a class="salemint-ps__page salemint-ps__page--prev" href="<?php echo esc_url( $prev ); ?>" data-page="<?php echo esc_attr( $page - 1 ); ?>" aria-label="<?php esc_attr_e( 'Previous page', 'salemint-product-slider-blocks-for-woocommerce' ); ?>">&lsaquo;</a>
	<?php else : ?>
		<a class="salemint-ps__page salemint-ps__page--prev" role="link" aria-disabled="true" aria-label="<?php esc_attr_e( 'Previous page', 'salemint-product-slider-blocks-for-woocommerce' ); ?>">&lsaquo;</a>
	<?php endif; ?>
	<?php foreach ( $items as $salemint_ps_item ) : ?>
		<?php if ( null === $salemint_ps_item ) : ?>
			<span class="salemint-ps__page salemint-ps__page--gap" aria-hidden="true">&hellip;</span>
		<?php else : ?>
			<?php
			/* translators: %d: page number. */
			$salemint_ps_label = sprintf( __( 'Page %d', 'salemint-product-slider-blocks-for-woocommerce' ), $salemint_ps_item['number'] );
			?>
			<a class="salemint-ps__page<?php echo $salemint_ps_item['current'] ? ' is-current' : ''; ?>" href="<?php echo esc_url( $salemint_ps_item['url'] ); ?>" data-page="<?php echo esc_attr( $salemint_ps_item['number'] ); ?>" aria-label="<?php echo esc_attr( $salemint_ps_label ); ?>"<?php echo $salemint_ps_item['current'] ? ' aria-current="page"' : ''; ?>><?php echo esc_html( number_format_i18n( $salemint_ps_item['number'] ) ); ?></a>
		<?php endif; ?>
	<?php endforeach; ?>
	<?php if ( $next ) : ?>
		<a class="salemint-ps__page salemint-ps__page--next" href="<?php echo esc_url( $next ); ?>" data-page="<?php echo esc_attr( $page + 1 ); ?>" aria-label="<?php esc_attr_e( 'Next page', 'salemint-product-slider-blocks-for-woocommerce' ); ?>">&rsaquo;</a>
	<?php else : ?>
		<a class="salemint-ps__page salemint-ps__page--next" role="link" aria-disabled="true" aria-label="<?php esc_attr_e( 'Next page', 'salemint-product-slider-blocks-for-woocommerce' ); ?>">&rsaquo;</a>
	<?php endif; ?>
</nav>
