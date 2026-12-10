/**
 * Categories panel (spec 13): which categories show, and in what order.
 * Term names come from the core REST API.
 */
import {
	ComboboxControl,
	RangeControl,
	SelectControl,
	ToggleControl,
} from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';

import SortableList from '../product-slider/sortable-list';
import { termLabel, useTerms } from '../product-slider/term-select';

/**
 * @param {Object}                  props               Props.
 * @param {Object}                  props.config        Effective config.
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 */
export default function CategoryControls( { config, setAttributes } ) {
	const terms = useTerms( 'product_cat' );
	const list = terms || [];
	const options = list.map( ( term ) => ( {
		value: term.id,
		label: termLabel( term, list ),
	} ) );
	const titleOf = ( id ) =>
		options.find( ( option ) => option.value === id )?.label ||
		sprintf(
			/* translators: %d: category id. */
			__(
				'Category #%d',
				'salemint-product-slider-blocks-for-woocommerce'
			),
			id
		);
	const handPicked = config.categorySource === 'hand-picked';

	const select = ( key, label, choices ) => (
		<SelectControl
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			label={ label }
			value={ config[ key ] }
			options={ choices }
			onChange={ ( value ) => setAttributes( { [ key ]: value } ) }
		/>
	);

	const toggle = ( key, label ) => (
		<ToggleControl
			__nextHasNoMarginBottom
			label={ label }
			checked={ !! config[ key ] }
			onChange={ ( value ) => setAttributes( { [ key ]: value } ) }
		/>
	);

	return (
		<>
			{ select(
				'categorySource',
				__(
					'Categories to show',
					'salemint-product-slider-blocks-for-woocommerce'
				),
				[
					{
						value: 'top-level',
						label: __(
							'Top-level categories',
							'salemint-product-slider-blocks-for-woocommerce'
						),
					},
					{
						value: 'children-of',
						label: __(
							'Subcategories of a category',
							'salemint-product-slider-blocks-for-woocommerce'
						),
					},
					{
						value: 'hand-picked',
						label: __(
							'Hand-picked',
							'salemint-product-slider-blocks-for-woocommerce'
						),
					},
				]
			) }
			{ config.categorySource === 'children-of' && (
				<>
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Parent category',
							'salemint-product-slider-blocks-for-woocommerce'
						) }
						value={ String( config.parentCategory ) }
						options={ [
							{
								value: '0',
								label: __(
									'None (top-level categories)',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
							...options.map( ( option ) => ( {
								value: String( option.value ),
								label: option.label,
							} ) ),
						] }
						onChange={ ( value ) =>
							setAttributes( { parentCategory: Number( value ) } )
						}
					/>
					{ toggle(
						'useCurrentCategory',
						__(
							'Use the current category on category pages',
							'salemint-product-slider-blocks-for-woocommerce'
						)
					) }
				</>
			) }
			{ handPicked && (
				<div className="salemint-ps-picker">
					<ComboboxControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Add categories',
							'salemint-product-slider-blocks-for-woocommerce'
						) }
						value={ null }
						options={ options
							.filter(
								( option ) =>
									! config.categories.includes( option.value )
							)
							.map( ( option ) => ( {
								value: String( option.value ),
								label: option.label,
							} ) ) }
						onChange={ ( id ) => {
							if ( id ) {
								setAttributes( {
									categories: [
										...config.categories,
										Number( id ),
									],
								} );
							}
						} }
					/>
					{ config.categories.length > 0 && (
						<SortableList
							value={ config.categories }
							onChange={ ( categories ) =>
								setAttributes( { categories } )
							}
							titleOf={ titleOf }
						/>
					) }
				</div>
			) }
			{ ! handPicked && (
				<>
					{ select(
						'orderBy',
						__(
							'Order by',
							'salemint-product-slider-blocks-for-woocommerce'
						),
						[
							{
								value: 'menu_order',
								label: __(
									'Category order',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
							{
								value: 'name',
								label: __(
									'Name',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
							{
								value: 'count',
								label: __(
									'Product count',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
							{
								value: 'id',
								label: __(
									'ID',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
						]
					) }
					{ select(
						'order',
						__(
							'Order',
							'salemint-product-slider-blocks-for-woocommerce'
						),
						[
							{
								value: 'asc',
								label: __(
									'Ascending',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
							{
								value: 'desc',
								label: __(
									'Descending',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
						]
					) }
				</>
			) }
			<RangeControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __(
					'Maximum categories',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
				value={ config.limit }
				min={ 1 }
				max={ 50 }
				onChange={ ( value ) =>
					setAttributes( {
						limit:
							value === undefined ? undefined : Number( value ),
					} )
				}
			/>
			{ ! handPicked && (
				<>
					{ toggle(
						'hideEmpty',
						__(
							'Hide empty categories',
							'salemint-product-slider-blocks-for-woocommerce'
						)
					) }
					{ toggle(
						'excludeDefault',
						__(
							'Hide the default category (Uncategorized)',
							'salemint-product-slider-blocks-for-woocommerce'
						)
					) }
				</>
			) }
			{ toggle(
				'hideNoImage',
				__(
					'Hide categories without an image',
					'salemint-product-slider-blocks-for-woocommerce'
				)
			) }
		</>
	);
}
