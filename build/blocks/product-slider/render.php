<?php
/**
 * Server render for the Product Slider block. All markup comes from the
 * shared Renderer (spec 00, "One rendering path").
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (unused, dynamic block).
 * @var WP_Block $block      Block instance.
 *
 * @package SaleMint\ProductSlider
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\SaleMint\ProductSlider\Renderer' ) ) {
	return;
}

// Inside a single-product template or a product Query Loop, the block's
// post context is the current product for contextual sources (spec 04).
$salemint_ps_context_id = isset( $block->context['postId'], $block->context['postType'] ) && 'product' === $block->context['postType'] ? (int) $block->context['postId'] : 0;
$salemint_ps_context_cb = static fn( $id ) => $salemint_ps_context_id ? $salemint_ps_context_id : $id;

add_filter( 'salemint_product_slider_current_product_id', $salemint_ps_context_cb, 5 );
$salemint_ps_html = \SaleMint\ProductSlider\Renderer::render( \SaleMint\ProductSlider\Config::normalize( $attributes ) );
remove_filter( 'salemint_product_slider_current_product_id', $salemint_ps_context_cb, 5 );

// Zero products and no empty message: no wrapper, no layout gap.
if ( '' === $salemint_ps_html ) {
	return;
}

printf(
	'<div %1$s>%2$s</div>',
	get_block_wrapper_attributes( array( 'class' => 'salemint-ps-block' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes block wrapper attributes.
	$salemint_ps_html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escapes its own output.
);
