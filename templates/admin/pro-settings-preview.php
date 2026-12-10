<?php
/**
 * Locked preview of Pro's settings, shown below the fields of
 * WooCommerce > Settings > Product Slider while Pro is not active.
 *
 * Static markup only: the fields have no name, are not saved and do nothing.
 *
 * @package SaleMint\ProductSlider
 *
 * @var array  $preview Preview: title, text and fields.
 * @var string $pro_url Pro page URL.
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="salemint-ps-pro-preview">
	<div class="salemint-ps-pro-preview__header">
		<span class="salemint-ps-upsell-badge"><?php esc_html_e( 'Pro', 'salemint-product-slider-blocks-for-woocommerce' ); ?></span>
		<h3><?php echo esc_html( $preview['title'] ); ?></h3>
	</div>

	<div class="salemint-ps-pro-preview__body">
		<table class="form-table salemint-ps-pro-preview__fields" aria-hidden="true" inert>
			<tbody>
			<?php foreach ( $preview['fields'] as $salemint_ps_field ) : ?>
				<tr>
					<th scope="row"><?php echo esc_html( $salemint_ps_field['title'] ); ?></th>
					<td>
						<?php if ( 'checkbox' === $salemint_ps_field['type'] ) : ?>
							<label>
								<input type="checkbox" tabindex="-1" disabled <?php checked( ! empty( $salemint_ps_field['checked'] ) ); ?> />
								<?php echo esc_html( $salemint_ps_field['label'] ); ?>
							</label>
						<?php elseif ( 'select' === $salemint_ps_field['type'] ) : ?>
							<select tabindex="-1" disabled>
								<option><?php echo esc_html( $salemint_ps_field['value'] ); ?></option>
							</select>
						<?php else : ?>
							<input type="text" tabindex="-1" disabled value="<?php echo esc_attr( $salemint_ps_field['value'] ); ?>" />
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<div class="salemint-ps-pro-preview__overlay">
			<span class="dashicons dashicons-lock" aria-hidden="true"></span>
			<p><?php echo esc_html( $preview['text'] ); ?></p>
			<a href="<?php echo esc_url( $pro_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary">
				<?php esc_html_e( 'Upgrade to Pro', 'salemint-product-slider-blocks-for-woocommerce' ); ?>
				<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'salemint-product-slider-blocks-for-woocommerce' ); ?></span>
			</a>
		</div>
	</div>
</div>
