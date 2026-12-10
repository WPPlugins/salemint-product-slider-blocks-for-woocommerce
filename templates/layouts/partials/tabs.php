<?php
/**
 * Category filter tabs above the slider. The tabs are links, so filtering
 * works with a page load without JavaScript; with JavaScript they swap the
 * products in place. The dropdown replaces them on narrow sliders when
 * "Tabs on mobile" is set to a dropdown.
 *
 * Override by copying to yourtheme/salemint-product-slider/layouts/partials/tabs.php.
 * Keep the .salemint-ps__tabs list, `data-tab` and `data-slug`; the view
 * module finds the tabs by them.
 *
 * @var array  $config   Normalized slider config.
 * @var array  $tabs     Tabs in order: `id`, `slug`, `label`, `url`,
 *                       `dom_id`, `selected`.
 * @var string $panel_id Id of the tab panel.
 *
 * @package SaleMint\ProductSlider\Templates
 * @version 1.0.0
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="salemint-ps__filters salemint-ps__filters--<?php echo esc_attr( $config['tabsStyle'] ); ?> salemint-ps__filters--<?php echo esc_attr( $config['tabsAlign'] ); ?>">
	<div class="salemint-ps__tabs" role="tablist" aria-label="<?php esc_attr_e( 'Product categories', 'salemint-product-slider-blocks-for-woocommerce' ); ?>">
		<?php foreach ( $tabs as $salemint_ps_tab ) : ?>
			<a class="salemint-ps__tab" role="tab" id="<?php echo esc_attr( $salemint_ps_tab['dom_id'] ); ?>" href="<?php echo esc_url( $salemint_ps_tab['url'] ); ?>" rel="nofollow" aria-selected="<?php echo $salemint_ps_tab['selected'] ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr( $panel_id ); ?>" data-tab="<?php echo esc_attr( $salemint_ps_tab['id'] ); ?>" data-slug="<?php echo esc_attr( $salemint_ps_tab['slug'] ); ?>"><?php echo esc_html( $salemint_ps_tab['label'] ); ?></a>
		<?php endforeach; ?>
	</div>
	<?php if ( 'select' === $config['tabsMobile'] ) : ?>
		<select class="salemint-ps__tabs-select" aria-label="<?php esc_attr_e( 'Product categories', 'salemint-product-slider-blocks-for-woocommerce' ); ?>" aria-controls="<?php echo esc_attr( $panel_id ); ?>">
			<?php foreach ( $tabs as $salemint_ps_tab ) : ?>
				<option value="<?php echo esc_attr( $salemint_ps_tab['id'] ); ?>"<?php echo $salemint_ps_tab['selected'] ? ' selected' : ''; ?>><?php echo esc_html( $salemint_ps_tab['label'] ); ?></option>
			<?php endforeach; ?>
		</select>
	<?php endif; ?>
</div>
