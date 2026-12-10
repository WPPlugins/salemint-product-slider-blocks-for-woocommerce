/**
 * Navigation panel (spec 09): arrows and dots of the carousel. The ticker
 * scrolls on its own, so it only gets a note; its saved settings are kept.
 */
import {
	Notice,
	RangeControl,
	SelectControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { ColorControl } from './card-style-controls';
import { settings } from './settings';

/**
 * Why shoppers won't always see the navigation, if so.
 *
 * @param {Object} config Effective config.
 * @param {number} total  Products in the preview; 0 while unknown.
 * @return {string} Hint, or an empty string.
 */
const unnecessary = ( config, total ) => {
	const { columns, columnsTablet, columnsMobile } = config;
	if ( ! total || total > columns ) {
		return '';
	}
	if ( config.type === 'category' ) {
		return total > Math.min( columns, columnsTablet, columnsMobile )
			? __(
					'All categories fit on wide screens, so navigation only shows on smaller ones.',
					'salemint-product-slider-blocks-for-woocommerce'
				)
			: __(
					'All categories fit on every screen, so no navigation shows.',
					'salemint-product-slider-blocks-for-woocommerce'
				);
	}
	return total > Math.min( columns, columnsTablet, columnsMobile )
		? __(
				'All products fit on wide screens, so navigation only shows on smaller ones.',
				'salemint-product-slider-blocks-for-woocommerce'
			)
		: __(
				'All products fit on every screen, so no navigation shows.',
				'salemint-product-slider-blocks-for-woocommerce'
			);
};

/**
 * @param {Object}                  props               Props.
 * @param {Object}                  props.config        Effective config.
 * @param {Object}                  props.layout        Layout registry item.
 * @param {number}                  props.total         Preview products.
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 */
export default function NavigationControls( {
	config,
	layout,
	total,
	setAttributes,
} ) {
	if ( layout.id === 'ticker' ) {
		return (
			<p>
				{ __(
					'Ticker scrolls continuously; navigation doesn’t apply.',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
			</p>
		);
	}

	const shows = ( id ) => config.navigation.includes( id );
	const order = settings.navigationTypes.map( ( item ) => item.id );

	const toggle = ( id, label ) => (
		<ToggleControl
			__nextHasNoMarginBottom
			label={ label }
			checked={ shows( id ) }
			onChange={ ( on ) => {
				const next = config.navigation.filter(
					( type ) => type !== id
				);
				if ( on ) {
					next.push( id );
					next.sort(
						( a, b ) => order.indexOf( a ) - order.indexOf( b )
					);
				}
				setAttributes( { navigation: next } );
			} }
		/>
	);

	const select = ( key, label, options ) => (
		<SelectControl
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			label={ label }
			value={ config[ key ] }
			options={ options }
			onChange={ ( value ) => setAttributes( { [ key ]: value } ) }
		/>
	);

	const color = ( key, label ) => (
		<ColorControl
			label={ label }
			value={ config[ key ] }
			onChange={ ( value ) => setAttributes( { [ key ]: value } ) }
		/>
	);

	const hint = unnecessary( config, total );

	return (
		<>
			{ hint && (
				<Notice status="info" isDismissible={ false }>
					{ hint }
				</Notice>
			) }
			{ toggle(
				'arrows',
				__( 'Arrows', 'salemint-product-slider-blocks-for-woocommerce' )
			) }
			{ shows( 'arrows' ) && (
				<>
					{ select(
						'arrowsPosition',
						__(
							'Arrow position',
							'salemint-product-slider-blocks-for-woocommerce'
						),
						settings.arrowPositions
					) }
					{ select(
						'arrowsStyle',
						__(
							'Arrow style',
							'salemint-product-slider-blocks-for-woocommerce'
						),
						[
							{
								value: 'circle',
								label: __(
									'Circle',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
							{
								value: 'square',
								label: __(
									'Square',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
							{
								value: 'minimal',
								label: __(
									'Minimal',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
							{
								value: 'pill',
								label: __(
									'Pill',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
						]
					) }
					<RangeControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Arrow size (px)',
							'salemint-product-slider-blocks-for-woocommerce'
						) }
						value={ config.arrowsSize }
						min={ 24 }
						max={ 64 }
						onChange={ ( value ) =>
							setAttributes( {
								arrowsSize:
									value === undefined
										? undefined
										: Number( value ),
							} )
						}
					/>
					<div className="salemint-ps-colors">
						{ color(
							'arrowsColor',
							__(
								'Arrow icon',
								'salemint-product-slider-blocks-for-woocommerce'
							)
						) }
						{ color(
							'arrowsBackground',
							__(
								'Arrow background',
								'salemint-product-slider-blocks-for-woocommerce'
							)
						) }
						{ color(
							'arrowsHoverColor',
							__(
								'Arrow icon on hover',
								'salemint-product-slider-blocks-for-woocommerce'
							)
						) }
						{ color(
							'arrowsHoverBackground',
							__(
								'Arrow background on hover',
								'salemint-product-slider-blocks-for-woocommerce'
							)
						) }
					</div>
				</>
			) }
			{ toggle(
				'dots',
				__( 'Dots', 'salemint-product-slider-blocks-for-woocommerce' )
			) }
			{ shows( 'dots' ) && (
				<>
					{ select(
						'dotsStyle',
						__(
							'Dot style',
							'salemint-product-slider-blocks-for-woocommerce'
						),
						[
							{
								value: 'dot',
								label: __(
									'Dot',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
							{
								value: 'line',
								label: __(
									'Line',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
							{
								value: 'square',
								label: __(
									'Square',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
						]
					) }
					<div className="salemint-ps-colors">
						{ color(
							'dotsColor',
							__(
								'Dots',
								'salemint-product-slider-blocks-for-woocommerce'
							)
						) }
						{ color(
							'dotsActiveColor',
							__(
								'Active dot',
								'salemint-product-slider-blocks-for-woocommerce'
							)
						) }
					</div>
				</>
			) }
		</>
	);
}
