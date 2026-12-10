<?php
/**
 * Pro pricing sidebar, shown beside WooCommerce > Settings > Product Slider
 * while Pro is not active.
 *
 * @package SaleMint\ProductSlider
 *
 * @var array[] $plans   Pro license plans (name, price, regular, note, url, featured).
 * @var string  $pro_url Pro page URL.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="salemint-ps-upsell-banner">
	<div class="salemint-ps-upsell-banner__top">
		<span class="salemint-ps-upsell-badge"><?php esc_html_e( 'Product Slider Pro', 'salemint-product-slider-blocks-for-woocommerce' ); ?></span>
		<span class="salemint-ps-upsell-banner__tag"><?php esc_html_e( 'One-time payment', 'salemint-product-slider-blocks-for-woocommerce' ); ?></span>
	</div>

	<h3><?php esc_html_e( 'Sliders that sell, not just scroll.', 'salemint-product-slider-blocks-for-woocommerce' ); ?></h3>
	<p class="salemint-ps-upsell-banner__subhead">
		<?php esc_html_e( 'Everything in Free, plus conversion cards, the Smart source and analytics.', 'salemint-product-slider-blocks-for-woocommerce' ); ?>
	</p>

	<ul class="salemint-ps-upsell-banner__features">
		<li><?php esc_html_e( '5 more layouts & 15 card templates', 'salemint-product-slider-blocks-for-woocommerce' ); ?></li>
		<li><?php esc_html_e( 'Smart source + 10 advanced sources', 'salemint-product-slider-blocks-for-woocommerce' ); ?></li>
		<li><?php esc_html_e( 'Swatches, countdown, stock bar, badges', 'salemint-product-slider-blocks-for-woocommerce' ); ?></li>
		<li><?php esc_html_e( 'Slider analytics with revenue', 'salemint-product-slider-blocks-for-woocommerce' ); ?></li>
		<li><?php esc_html_e( 'Auto placement & display rules', 'salemint-product-slider-blocks-for-woocommerce' ); ?></li>
		<li><?php esc_html_e( 'Effects, navigation, load more, filter bar', 'salemint-product-slider-blocks-for-woocommerce' ); ?></li>
		<li><?php esc_html_e( 'Elementor, wishlist/compare & presets', 'salemint-product-slider-blocks-for-woocommerce' ); ?></li>
	</ul>

	<div class="salemint-ps-upsell-plans">
		<?php foreach ( $plans as $salemint_ps_plan ) : ?>
			<a
				href="<?php echo esc_url( $salemint_ps_plan['url'] ); ?>"
				target="_blank"
				rel="noopener noreferrer"
				class="salemint-ps-upsell-plan<?php echo $salemint_ps_plan['featured'] ? ' is-featured' : ''; ?>"
			>
				<span class="salemint-ps-upsell-plan__name">
					<?php echo esc_html( $salemint_ps_plan['name'] ); ?>
					<small><?php echo esc_html( $salemint_ps_plan['note'] ); ?></small>
				</span>
				<span class="salemint-ps-upsell-plan__price">
					<?php if ( $salemint_ps_plan['regular'] ) : ?>
						<del><?php echo esc_html( $salemint_ps_plan['regular'] ); ?></del>
					<?php endif; ?>
					<strong><?php echo esc_html( $salemint_ps_plan['price'] ); ?></strong>
				</span>
				<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'salemint-product-slider-blocks-for-woocommerce' ); ?></span>
			</a>
		<?php endforeach; ?>
	</div>

	<p class="salemint-ps-upsell-banner__assurances">
		<?php esc_html_e( 'Lifetime license, updates & support · 14-day money-back guarantee', 'salemint-product-slider-blocks-for-woocommerce' ); ?>
	</p>
	<p class="salemint-ps-upsell-banner__more">
		<a href="<?php echo esc_url( $pro_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Compare Free and Pro', 'salemint-product-slider-blocks-for-woocommerce' ); ?></a>
	</p>
</div>
