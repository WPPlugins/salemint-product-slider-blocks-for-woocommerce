<?php
/**
 * Server render for the Product Category Slider block. All markup comes from
 * the shared Renderer (spec 00, "One rendering path").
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

$salemint_ps_html = \SaleMint\ProductSlider\Renderer::render(
	\SaleMint\ProductSlider\Config::normalize( array( 'type' => 'category' ) + $attributes )
);

// No categories: no wrapper, no layout gap.
if ( '' === $salemint_ps_html ) {
	return;
}

printf(
	'<div %1$s>%2$s</div>',
	get_block_wrapper_attributes( array( 'class' => 'salemint-ps-block' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core escapes block wrapper attributes.
	$salemint_ps_html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escapes its own output.
);
