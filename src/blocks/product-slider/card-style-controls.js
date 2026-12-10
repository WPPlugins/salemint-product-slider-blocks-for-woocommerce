/**
 * Card panel style controls (spec 07 §4.4): colors, border and padding.
 * Every value is optional; empty keeps the theme's look.
 */
import {
	ColorPalette,
	getColorObjectByAttributeValues,
	getColorObjectByColorValue,
	useSettings,
} from '@wordpress/block-editor';
import {
	Button,
	ColorIndicator,
	Dropdown,
	RangeControl,
	SelectControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { PRESET_PREFIX } from './settings';

/**
 * Color button with a palette popover. Palette colors are saved by slug, so
 * they follow the theme; custom colors as hex.
 *
 * @param {Object}                  props          Props.
 * @param {string}                  props.label    Label.
 * @param {string}                  props.value    Attribute value.
 * @param {(value: string) => void} props.onChange Called with the new value.
 */
export function ColorControl( { label, value, onChange } ) {
	const [ palette = [] ] = useSettings( 'color.palette' );
	const color = value.startsWith( PRESET_PREFIX )
		? getColorObjectByAttributeValues(
				palette,
				value.slice( PRESET_PREFIX.length )
			).color
		: value;

	return (
		<Dropdown
			className="salemint-ps-color"
			popoverProps={ { placement: 'left-start' } }
			renderToggle={ ( { isOpen, onToggle } ) => (
				<Button
					__next40pxDefaultSize
					className="salemint-ps-color__toggle"
					onClick={ onToggle }
					aria-expanded={ isOpen }
				>
					<ColorIndicator colorValue={ color } />
					{ label }
				</Button>
			) }
			renderContent={ () => (
				<div className="salemint-ps-color__palette">
					<ColorPalette
						value={ color || undefined }
						enableAlpha
						onChange={ ( next ) => {
							const preset =
								next &&
								getColorObjectByColorValue( palette, next );
							onChange(
								preset
									? PRESET_PREFIX + preset.slug
									: next || ''
							);
						} }
					/>
				</div>
			) }
		/>
	);
}

/**
 * @param {Object}                  props               Props.
 * @param {Object}                  props.config        Effective config.
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 */
export default function CardStyleControls( { config, setAttributes } ) {
	const shows = ( id ) => config.elements.includes( id );
	const isOverlay = config.cardTemplate === 'overlay';

	const color = ( key, label ) => (
		<ColorControl
			label={ label }
			value={ config[ key ] }
			onChange={ ( value ) => setAttributes( { [ key ]: value } ) }
		/>
	);

	const pixels = ( key, label, max ) => (
		<RangeControl
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			allowReset
			initialPosition={ 0 }
			label={ label }
			value={
				config[ key ] === '' ? undefined : parseFloat( config[ key ] )
			}
			min={ 0 }
			max={ max }
			onChange={ ( value ) =>
				setAttributes( {
					[ key ]: Number.isFinite( value ) ? `${ value }px` : '',
				} )
			}
		/>
	);

	return (
		<>
			{ isOverlay && (
				<SelectControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					label={ __(
						'Overlay',
						'salemint-product-slider-blocks-for-woocommerce'
					) }
					value={ config.overlayTone }
					options={ [
						{
							value: 'dark',
							label: __(
								'Dark, with light text',
								'salemint-product-slider-blocks-for-woocommerce'
							),
						},
						{
							value: 'light',
							label: __(
								'Light, with dark text',
								'salemint-product-slider-blocks-for-woocommerce'
							),
						},
					] }
					onChange={ ( overlayTone ) =>
						setAttributes( { overlayTone } )
					}
				/>
			) }
			<div className="salemint-ps-colors">
				{ color(
					'cardBackground',
					__(
						'Card background',
						'salemint-product-slider-blocks-for-woocommerce'
					)
				) }
				{ color(
					'cardBorderColor',
					__(
						'Card border',
						'salemint-product-slider-blocks-for-woocommerce'
					)
				) }
				{ shows( 'add-to-cart' ) && (
					<>
						{ color(
							'buttonBackground',
							__(
								'Button background',
								'salemint-product-slider-blocks-for-woocommerce'
							)
						) }
						{ color(
							'buttonColor',
							__(
								'Button text',
								'salemint-product-slider-blocks-for-woocommerce'
							)
						) }
					</>
				) }
				{ /* Overlay text is only light or dark, to stay readable. */ }
				{ shows( 'price' ) &&
					! isOverlay &&
					color(
						'priceColor',
						__(
							'Price',
							'salemint-product-slider-blocks-for-woocommerce'
						)
					) }
				{ shows( 'sale-badge' ) &&
					color(
						'saleBadgeBackground',
						__(
							'Sale badge background',
							'salemint-product-slider-blocks-for-woocommerce'
						)
					) }
			</div>
			{ pixels(
				'cardBorderWidth',
				__(
					'Card border width',
					'salemint-product-slider-blocks-for-woocommerce'
				),
				10
			) }
			{ pixels(
				'cardBorderRadius',
				__(
					'Card corner radius',
					'salemint-product-slider-blocks-for-woocommerce'
				),
				50
			) }
			{ pixels(
				'cardPadding',
				__(
					'Card padding',
					'salemint-product-slider-blocks-for-woocommerce'
				),
				60
			) }
		</>
	);
}
