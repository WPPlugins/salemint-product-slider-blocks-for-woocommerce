<?php
/**
 * Grid layout: a static CSS grid of cards, with the pagination markup
 * below it when the grid is paginated. Rendered inside the slider root,
 * after the heading.
 *
 * Override by copying to yourtheme/salemint-product-slider/layouts/grid.php.
 * Keep the .salemint-ps__grid list and print $pagination after it so AJAX
 * page changes keep working.
 *
 * @var array         $config     Normalized slider config.
 * @var array         $layout     Layout registry item.
 * @var string[]      $cards      Rendered card markup, in order.
 * @var WC_Product[]  $products   Products, in order.
 * @var string        $pagination Pagination markup; empty when not paginated.
 * @var int           $page       Current page.
 * @var int           $pages      Number of pages.
 *
 * @package SaleMint\ProductSlider\Templates
 * @version 1.0.0
 */

defined( 'ABSPATH' ) || exit;
?>
<ul class="salemint-ps__grid">
	<?php foreach ( $cards as $salemint_ps_card ) : ?>
		<li class="salemint-ps__item">
			<?php echo $salemint_ps_card; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Card templates escape their own output. ?>
		</li>
	<?php endforeach; ?>
</ul>
<?php if ( ! empty( $pagination ) ) : ?>
	<?php echo $pagination; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Pagination templates escape their own output. ?>
	<div class="salemint-ps__live" aria-live="polite" aria-atomic="true"></div>
<?php endif; ?>
