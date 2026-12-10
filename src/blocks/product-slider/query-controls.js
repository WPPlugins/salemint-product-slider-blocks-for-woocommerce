/**
 * Products panel query controls (spec 05): order by / order, then the
 * Exclude sub-group. Order-by labels come translated from PHP
 * (`salemint_product_slider_orderby_options`).
 */
import { SelectControl, ToggleControl } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import ProductPicker from './product-picker';
import { settings } from './settings';
import TermSelect from './term-select';

/**
 * Note shown instead of the order controls for sources that keep their
 * own order.
 *
 * @param {string} source Source id.
 * @return {string} Note.
 */
function fixedOrderNote( source ) {
	if ( source === 'hand-picked' ) {
		return __(
			'Uses the order you picked.',
			'salemint-product-slider-blocks-for-woocommerce'
		);
	}
	if ( source === 'related' ) {
		return __(
			'Uses WooCommerce’s related products order.',
			'salemint-product-slider-blocks-for-woocommerce'
		);
	}
	return __(
		'This source sets its own order.',
		'salemint-product-slider-blocks-for-woocommerce'
	);
}

/**
 * Help text of the order-by select for the chosen value.
 *
 * @param {string} orderBy Order-by value.
 * @return {string|undefined} Help.
 */
function orderByHelp( orderBy ) {
	if ( orderBy === 'rand' ) {
		return __(
			'Random order changes on every page load; with a page cache it changes only when the cache refreshes.',
			'salemint-product-slider-blocks-for-woocommerce'
		);
	}
	if ( orderBy === 'rating' && ! settings.store.reviewsEnabled ) {
		return __(
			'Product reviews are turned off in WooCommerce, so every rating is 0 and products are ordered by date.',
			'salemint-product-slider-blocks-for-woocommerce'
		);
	}
	if ( orderBy === 'menu_order' ) {
		return __(
			'The order you set by dragging products in Products > Sorting.',
			'salemint-product-slider-blocks-for-woocommerce'
		);
	}
	return undefined;
}

/**
 * Order by and order.
 *
 * @param {Object}                  props               Props.
 * @param {Object}                  props.config        Effective config.
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 * @return {Element} Controls.
 */
export function OrderControls( { config, setAttributes } ) {
	const source = settings.sources.find(
		( item ) => item.id === config.source
	);
	const fixed = !! source?.fixedOrder;
	const options = settings.orderByOptions;
	const orderBy = options.some( ( item ) => item.value === config.orderBy )
		? config.orderBy
		: 'default';

	return (
		<>
			<SelectControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __(
					'Order by',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
				value={ orderBy }
				options={ options }
				disabled={ fixed }
				help={
					fixed
						? fixedOrderNote( config.source )
						: orderByHelp( orderBy )
				}
				onChange={ ( value ) => setAttributes( { orderBy: value } ) }
			/>
			{ ! fixed && orderBy !== 'default' && orderBy !== 'rand' && (
				<SelectControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					label={ __(
						'Order',
						'salemint-product-slider-blocks-for-woocommerce'
					) }
					value={ config.order }
					options={ [
						{
							value: 'desc',
							label: __(
								'Descending',
								'salemint-product-slider-blocks-for-woocommerce'
							),
						},
						{
							value: 'asc',
							label: __(
								'Ascending',
								'salemint-product-slider-blocks-for-woocommerce'
							),
						},
					] }
					onChange={ ( order ) => setAttributes( { order } ) }
				/>
			) }
		</>
	);
}

/**
 * Number of exclusion settings in use, for the "Exclude (n)" badge.
 *
 * @param {Object} config Effective config.
 * @return {number} Count.
 */
export function exclusionCount( config ) {
	return [
		config.hideOutOfStock && config.hideOutOfStock !== 'inherit',
		config.hideFree,
		config.hideNoImage,
		( config.excludeIds || [] ).length > 0,
		( config.excludeCategories || [] ).length > 0,
		( config.excludeTags || [] ).length > 0,
	].filter( Boolean ).length;
}

/**
 * Exclude sub-group, collapsed until opened, with a count badge.
 *
 * @param {Object}                  props               Props.
 * @param {Object}                  props.config        Effective config.
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 * @return {Element} Controls.
 */
export function ExcludeControls( { config, setAttributes } ) {
	const [ open, setOpen ] = useState( false );
	const count = exclusionCount( config );

	return (
		<details
			className="salemint-ps-exclude"
			open={ open }
			onToggle={ ( event ) => setOpen( event.currentTarget.open ) }
		>
			<summary>
				{ count > 0
					? sprintf(
							/* translators: %d: number of exclusions in use. */
							__(
								'Exclude (%d)',
								'salemint-product-slider-blocks-for-woocommerce'
							),
							count
						)
					: __(
							'Exclude',
							'salemint-product-slider-blocks-for-woocommerce'
						) }
			</summary>
			<SelectControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __(
					'Out-of-stock products',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
				value={ config.hideOutOfStock }
				options={ [
					{
						value: 'inherit',
						label: settings.store.hidesOutOfStock
							? __(
									'Store setting (hide)',
									'salemint-product-slider-blocks-for-woocommerce'
								)
							: __(
									'Store setting (show)',
									'salemint-product-slider-blocks-for-woocommerce'
								),
					},
					{
						value: 'yes',
						label: __(
							'Hide',
							'salemint-product-slider-blocks-for-woocommerce'
						),
					},
					{
						value: 'no',
						label: __(
							'Show',
							'salemint-product-slider-blocks-for-woocommerce'
						),
					},
				] }
				onChange={ ( hideOutOfStock ) =>
					setAttributes( { hideOutOfStock } )
				}
			/>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __(
					'Hide free products',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
				checked={ !! config.hideFree }
				onChange={ ( hideFree ) => setAttributes( { hideFree } ) }
			/>
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __(
					'Hide products without an image',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
				checked={ !! config.hideNoImage }
				onChange={ ( hideNoImage ) => setAttributes( { hideNoImage } ) }
			/>
			<ProductPicker
				sortable={ false }
				label={ __(
					'Exclude products',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
				empty={ __(
					'No products excluded.',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
				value={ config.excludeIds || [] }
				onChange={ ( excludeIds ) => setAttributes( { excludeIds } ) }
			/>
			<TermSelect
				taxonomy="product_cat"
				label={ __(
					'Exclude categories',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
				value={ config.excludeCategories || [] }
				onChange={ ( excludeCategories ) =>
					setAttributes( { excludeCategories } )
				}
			/>
			<TermSelect
				taxonomy="product_tag"
				label={ __(
					'Exclude tags',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
				value={ config.excludeTags || [] }
				onChange={ ( excludeTags ) => setAttributes( { excludeTags } ) }
			/>
		</details>
	);
}
