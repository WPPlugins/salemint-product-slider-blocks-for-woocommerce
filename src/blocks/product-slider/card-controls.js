/**
 * Card panel controls: card template (spec 07), element toggles and their
 * options (spec 06), and card styles (spec 07).
 */
import {
	SelectControl,
	Slot,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { Fragment } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import CardStyleControls from './card-style-controls';
import CardStylePicker from './card-style-picker';
import { getCardElementList, SLOTS } from './previews';
import { elementOrder, isRequired, requiredNote, settings } from './settings';

const RATIOS = [
	{
		value: 'auto',
		label: __(
			'Original',
			'salemint-product-slider-blocks-for-woocommerce'
		),
	},
	{ value: '1', label: '1:1' },
	{ value: '4/3', label: '4:3' },
	{ value: '3/4', label: '3:4' },
	{ value: '16/9', label: '16:9' },
];

/**
 * @param {Object}                  props               Props.
 * @param {Object}                  props.config        Effective config.
 * @param {Object}                  props.template      Card template item.
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 */
export default function CardControls( { config, template, setAttributes } ) {
	const ElementList = getCardElementList();
	const shows = ( id ) => config.elements.includes( id );

	const setElement = ( id, on ) =>
		setAttributes( {
			elements: elementOrder( template.elements ).filter( ( el ) =>
				el === id ? on : shows( el )
			),
		} );

	const select = ( key, label, options, help ) => (
		<SelectControl
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			label={ label }
			help={ help }
			value={ String( config[ key ] ) }
			options={ options }
			onChange={ ( value ) => setAttributes( { [ key ]: value } ) }
		/>
	);

	return (
		<>
			<CardStylePicker
				value={ config.cardTemplate }
				onChange={ ( cardTemplate ) =>
					setAttributes( { cardTemplate, elements: undefined } )
				}
			/>
			{ ElementList ? (
				<ElementList
					order={ elementOrder( template.elements ) }
					template={ template }
					config={ config }
					setAttributes={ setAttributes }
				/>
			) : (
				settings.cardElements.map( ( element ) => (
					<Fragment key={ element.id }>
						<ToggleControl
							__nextHasNoMarginBottom
							label={ element.label }
							checked={ shows( element.id ) }
							help={
								isRequired( template, element.id )
									? requiredNote( template )
									: undefined
							}
							// An empty list means "template defaults", so the last
							// element can't be turned off; a required one never.
							disabled={
								isRequired( template, element.id ) ||
								( shows( element.id ) &&
									config.elements.length === 1 )
							}
							onChange={ ( on ) => setElement( element.id, on ) }
						/>
						{ shows( element.id ) && (
							<Slot
								name={ SLOTS.cardElement + element.id }
								fillProps={ { config, setAttributes } }
							/>
						) }
					</Fragment>
				) )
			) }
			{ shows( 'image' ) && (
				<>
					{ select(
						'imageSize',
						__(
							'Image size',
							'salemint-product-slider-blocks-for-woocommerce'
						),
						settings.imageSizes.map( ( size ) => ( {
							value: size,
							label: size.replace( /[_-]+/g, ' ' ),
						} ) )
					) }
					{ select(
						'imageAspectRatio',
						__(
							'Image aspect ratio',
							'salemint-product-slider-blocks-for-woocommerce'
						),
						RATIOS
					) }
					{ config.imageAspectRatio !== 'auto' &&
						select(
							'imageFit',
							__(
								'Image fit',
								'salemint-product-slider-blocks-for-woocommerce'
							),
							[
								{
									value: 'cover',
									label: __(
										'Fill (crop)',
										'salemint-product-slider-blocks-for-woocommerce'
									),
								},
								{
									value: 'contain',
									label: __(
										'Fit (whole image)',
										'salemint-product-slider-blocks-for-woocommerce'
									),
								},
							]
						) }
				</>
			) }
			{ shows( 'sale-badge' ) &&
				select(
					'saleBadgeFormat',
					__(
						'Sale badge text',
						'salemint-product-slider-blocks-for-woocommerce'
					),
					[
						{
							value: 'text',
							label: __(
								'Sale!',
								'salemint-product-slider-blocks-for-woocommerce'
							),
						},
						{
							value: 'percent',
							label: __(
								'Discount in percent',
								'salemint-product-slider-blocks-for-woocommerce'
							),
						},
					]
				) }
			{ shows( 'title' ) && (
				<>
					{ select(
						'titleTag',
						__(
							'Title tag',
							'salemint-product-slider-blocks-for-woocommerce'
						),
						[ 'h2', 'h3', 'h4', 'h5', 'h6', 'p' ].map(
							( tag ) => ( {
								value: tag,
								label: tag.toUpperCase(),
							} )
						)
					) }
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Title lines',
							'salemint-product-slider-blocks-for-woocommerce'
						) }
						value={ String( config.titleLines ) }
						options={ [
							{
								value: '0',
								label: __(
									'No limit',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
							{ value: '1', label: '1' },
							{ value: '2', label: '2' },
							{ value: '3', label: '3' },
						] }
						onChange={ ( value ) =>
							setAttributes( { titleLines: Number( value ) } )
						}
					/>
				</>
			) }
			{ shows( 'add-to-cart' ) && (
				<>
					<TextControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Add to cart text',
							'salemint-product-slider-blocks-for-woocommerce'
						) }
						help={ __(
							'For simple products. Leave empty for WooCommerce’s text.',
							'salemint-product-slider-blocks-for-woocommerce'
						) }
						value={ config.addToCartText }
						onChange={ ( addToCartText ) =>
							setAttributes( { addToCartText } )
						}
					/>
					<ToggleControl
						__nextHasNoMarginBottom
						label={ __(
							'Add to cart without leaving the page',
							'salemint-product-slider-blocks-for-woocommerce'
						) }
						help={
							settings.store.redirectsToCart
								? __(
										'Your store redirects to the cart after adding a product, so this has no effect.',
										'salemint-product-slider-blocks-for-woocommerce'
									)
								: undefined
						}
						checked={ config.ajaxAddToCart }
						onChange={ ( ajaxAddToCart ) =>
							setAttributes( { ajaxAddToCart } )
						}
					/>
				</>
			) }
			<ToggleControl
				__nextHasNoMarginBottom
				label={ __(
					'Quick View button',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
				help={
					settings.quickView.enabled
						? undefined
						: __(
								'Quick View is disabled in WooCommerce > Settings > Product Slider.',
								'salemint-product-slider-blocks-for-woocommerce'
							)
				}
				checked={ config.quickView }
				disabled={ ! settings.quickView.enabled }
				onChange={ ( quickView ) => setAttributes( { quickView } ) }
			/>
			<CardStyleControls
				config={ config }
				setAttributes={ setAttributes }
			/>
		</>
	);
}
