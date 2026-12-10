<?php
/**
 * Quick View modal content.
 *
 * Override by copying to yourtheme/salemint-product-slider/quick-view.php.
 * Keep the title's id (the dialog is labelled by it), and for variation
 * images keep the .product wrapper and the .images structure that
 * WooCommerce's variation script updates.
 *
 * @var WC_Product $product Product.
 * @var int[]      $images  Attachment ids, main image first.
 * @var bool       $inline  Whether to show the add-to-cart form.
 * @var array|null $link    Link shown instead of the form: `url`, `text`, `external`.
 * @var array      $show    What the settings show: `gallery`, `description`,
 *                          `sku`, `categories`, `meta_link`.
 *
 * @package SaleMint\ProductSlider\Templates
 * @version 1.0.0
 */

defined( 'ABSPATH' ) || exit;

// WooCommerce prints the stock status inside these forms itself.
$salemint_ps_wc_stock = $inline && $product->is_type( array( 'simple', 'subscription' ) ) && $product->is_purchasable() && '' !== wc_get_stock_html( $product );
$salemint_ps_stock    = \SaleMint\ProductSlider\Card_Elements::stock( $product );
?>
<div class="salemint-ps-qv__product product" data-product-id="<?php echo absint( $product->get_id() ); ?>">
	<div class="salemint-ps-qv__gallery images">
		<div class="salemint-ps-qv__main woocommerce-product-gallery__image">
			<?php
			if ( $images ) {
				echo wp_get_attachment_image( $images[0], 'woocommerce_single', false, array( 'class' => 'wp-post-image' ) );
			} else {
				echo wc_placeholder_img( 'woocommerce_single', array( 'class' => 'wp-post-image' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce escapes it.
			}
			?>
		</div>
		<?php if ( $show['gallery'] && count( $images ) > 1 ) : ?>
			<div class="salemint-ps-qv__thumbs">
				<?php foreach ( $images as $salemint_ps_index => $salemint_ps_image ) : ?>
					<?php
					$salemint_ps_full = wp_get_attachment_image_src( $salemint_ps_image, 'woocommerce_single' );

					/* translators: 1: image number, 2: number of images. */
					$salemint_ps_label = sprintf( __( 'Show image %1$d of %2$d', 'salemint-product-slider-blocks-for-woocommerce' ), $salemint_ps_index + 1, count( $images ) );
					?>
					<button type="button" class="salemint-ps-qv__thumb" data-src="<?php echo esc_url( $salemint_ps_full ? $salemint_ps_full[0] : '' ); ?>" data-srcset="<?php echo esc_attr( (string) wp_get_attachment_image_srcset( $salemint_ps_image, 'woocommerce_single' ) ); ?>" aria-label="<?php echo esc_attr( $salemint_ps_label ); ?>" aria-pressed="<?php echo 0 === $salemint_ps_index ? 'true' : 'false'; ?>">
						<?php echo wp_get_attachment_image( $salemint_ps_image, 'woocommerce_gallery_thumbnail' ); ?>
					</button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>

	<div class="salemint-ps-qv__summary summary">
		<h2 id="salemint-ps-qv-title" class="salemint-ps-qv__title"><?php echo esc_html( $product->get_name() ); ?></h2>

		<?php
		if ( $product->get_rating_count() ) {
			echo wc_get_rating_html( $product->get_average_rating(), $product->get_rating_count() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce escapes it.
		}
		?>

		<?php if ( $product->get_price_html() ) : ?>
			<p class="salemint-ps-qv__price price"><?php echo wp_kses_post( $product->get_price_html() ); ?></p>
		<?php endif; ?>

		<?php if ( $show['description'] && $product->get_short_description() ) : ?>
			<div class="salemint-ps-qv__description">
				<?php echo wp_kses_post( apply_filters( 'woocommerce_short_description', $product->get_short_description() ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WooCommerce filter. ?>
			</div>
		<?php endif; ?>

		<?php if ( ! $salemint_ps_wc_stock ) : ?>
			<p class="salemint-ps-qv__stock salemint-ps__stock salemint-ps__stock--<?php echo esc_attr( $salemint_ps_stock['status'] ); ?>"><?php echo esc_html( $salemint_ps_stock['text'] ); ?></p>
		<?php endif; ?>

		<div class="salemint-ps-qv__cart">
			<?php if ( $inline ) : ?>
				<?php
				woocommerce_template_single_add_to_cart();

				if ( $product->is_type( array( 'variable', 'variable-subscription' ) ) ) {
					// The JavaScript templates of the chosen variation.
					wc_get_template( 'single-product/add-to-cart/variation.php' );
				}
				?>
			<?php else : ?>
				<a class="salemint-ps-qv__link button wp-element-button" href="<?php echo esc_url( $link['url'] ); ?>"<?php echo $link['external'] ? ' rel="nofollow noopener"' : ''; ?>><?php echo esc_html( $link['text'] ); ?></a>
			<?php endif; ?>
		</div>

		<div class="salemint-ps-qv__notices" role="alert"></div>
		<div class="salemint-ps-qv__status" role="status"></div>

		<?php if ( $show['sku'] && $product->get_sku() ) : ?>
			<p class="salemint-ps-qv__sku">
				<?php
				/* translators: %s: product SKU. */
				echo esc_html( sprintf( __( 'SKU: %s', 'salemint-product-slider-blocks-for-woocommerce' ), $product->get_sku() ) );
				?>
			</p>
		<?php endif; ?>

		<?php if ( $show['categories'] ) : ?>
			<?php $salemint_ps_categories = wc_get_product_category_list( $product->get_id() ); ?>
			<?php if ( $salemint_ps_categories ) : ?>
				<p class="salemint-ps-qv__categories">
					<?php esc_html_e( 'Categories:', 'salemint-product-slider-blocks-for-woocommerce' ); ?>
					<?php echo wp_kses_post( $salemint_ps_categories ); ?>
				</p>
			<?php endif; ?>
		<?php endif; ?>

		<?php
		/**
		 * Fires after the Quick View summary.
		 *
		 * @param WC_Product $product Product.
		 *
		 * @since 1.0.0
		 */
		do_action( 'salemint_product_slider_quick_view_after_summary', $product );
		?>

		<?php if ( $show['meta_link'] ) : ?>
			<p class="salemint-ps-qv__details"><a href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php esc_html_e( 'View full details', 'salemint-product-slider-blocks-for-woocommerce' ); ?></a></p>
		<?php endif; ?>
	</div>
</div>
