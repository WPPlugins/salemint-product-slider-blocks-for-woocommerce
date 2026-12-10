/**
 * Slider panel (spec 08): behavior of the carousel. The ticker shows only
 * its own options (spec 03).
 */
import {
	RangeControl,
	SelectControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { isSingleSlide, settings } from './settings';

export const ONE_AT_A_TIME = ( config ) =>
	config?.type === 'category'
		? __(
				'Fade shows one category at a time.',
				'salemint-product-slider-blocks-for-woocommerce'
			)
		: __(
				'Fade shows one product at a time.',
				'salemint-product-slider-blocks-for-woocommerce'
			);

/**
 * @param {Object}                  props               Props.
 * @param {Object}                  props.config        Effective config.
 * @param {Object}                  props.layout        Layout registry item.
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 */
export default function SliderControls( { config, layout, setAttributes } ) {
	const toggle = ( key, label, help ) => (
		<ToggleControl
			__nextHasNoMarginBottom
			label={ label }
			help={ help }
			checked={ !! config[ key ] }
			onChange={ ( value ) => setAttributes( { [ key ]: value } ) }
		/>
	);

	const range = ( key, label, { help, ...props } ) => (
		<RangeControl
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			label={ label }
			help={ help }
			value={ config[ key ] }
			onChange={ ( value ) =>
				setAttributes( {
					[ key ]: value === undefined ? undefined : Number( value ),
				} )
			}
			{ ...props }
		/>
	);

	const select = ( key, label, choices, help ) => (
		<SelectControl
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			label={ label }
			help={ help }
			value={ config[ key ] }
			options={ choices }
			onChange={ ( value ) => setAttributes( { [ key ]: value } ) }
		/>
	);

	const pauseOnHover = ( help ) =>
		toggle(
			'pauseOnHover',
			__(
				'Pause on hover',
				'salemint-product-slider-blocks-for-woocommerce'
			),
			help
		);

	const pauseButton = () =>
		toggle(
			'pauseButton',
			__(
				'Show pause button',
				'salemint-product-slider-blocks-for-woocommerce'
			),
			config.pauseButton
				? undefined
				: __(
						'Accessibility guidelines ask for a visible way to pause moving content. Keyboard users still get the button when they tab to it.',
						'salemint-product-slider-blocks-for-woocommerce'
					)
		);

	if ( layout.id === 'ticker' ) {
		return (
			<>
				{ range(
					'tickerSpeed',
					__(
						'Speed (pixels per second)',
						'salemint-product-slider-blocks-for-woocommerce'
					),
					{ min: 10, max: 200 }
				) }
				{ select(
					'tickerDirection',
					__(
						'Direction',
						'salemint-product-slider-blocks-for-woocommerce'
					),
					[
						{
							value: 'left',
							label: __(
								'Left',
								'salemint-product-slider-blocks-for-woocommerce'
							),
						},
						{
							value: 'right',
							label: __(
								'Right',
								'salemint-product-slider-blocks-for-woocommerce'
							),
						},
					],
					__(
						'Swapped on right-to-left sites.',
						'salemint-product-slider-blocks-for-woocommerce'
					)
				) }
				{ pauseOnHover(
					__(
						'Keyboard focus always pauses.',
						'salemint-product-slider-blocks-for-woocommerce'
					)
				) }
				{ pauseButton() }
			</>
		);
	}

	const single = isSingleSlide( config, layout );

	return (
		<>
			{ select(
				'effect',
				__(
					'Effect',
					'salemint-product-slider-blocks-for-woocommerce'
				),
				settings.effects.map( ( item ) => ( {
					value: item.id,
					label: item.label,
				} ) ),
				single ? ONE_AT_A_TIME( config ) : undefined
			) }
			{ toggle(
				'autoplay',
				__(
					'Autoplay',
					'salemint-product-slider-blocks-for-woocommerce'
				),
				__(
					'Stays off for visitors who prefer reduced motion.',
					'salemint-product-slider-blocks-for-woocommerce'
				)
			) }
			{ config.autoplay && (
				<>
					{ range(
						'autoplayDelay',
						__(
							'Time between moves (ms)',
							'salemint-product-slider-blocks-for-woocommerce'
						),
						{ min: 1000, max: 15000, step: 500 }
					) }
					{ pauseOnHover(
						__(
							'Keyboard focus always pauses.',
							'salemint-product-slider-blocks-for-woocommerce'
						)
					) }
					{ pauseButton() }
				</>
			) }
			{ range(
				'speed',
				__(
					'Animation speed (ms)',
					'salemint-product-slider-blocks-for-woocommerce'
				),
				{ min: 0, max: 2000, step: 50 }
			) }
			{ select(
				'loop',
				__(
					'At the end',
					'salemint-product-slider-blocks-for-woocommerce'
				),
				[
					{
						value: 'none',
						label: __(
							'Stop',
							'salemint-product-slider-blocks-for-woocommerce'
						),
					},
					{
						value: 'rewind',
						label: __(
							'Rewind to the start',
							'salemint-product-slider-blocks-for-woocommerce'
						),
					},
					{
						value: 'infinite',
						label: __(
							'Loop seamlessly',
							'salemint-product-slider-blocks-for-woocommerce'
						),
					},
				]
			) }
			{ ! single && (
				<>
					{ range(
						'slidesToScroll',
						config.type === 'category'
							? __(
									'Categories per move',
									'salemint-product-slider-blocks-for-woocommerce'
								)
							: __(
									'Products per move',
									'salemint-product-slider-blocks-for-woocommerce'
								),
						{
							min: 0,
							max: 10,
							help: __(
								'0 moves a full page.',
								'salemint-product-slider-blocks-for-woocommerce'
							),
						}
					) }
					{ toggle(
						'centerMode',
						__(
							'Center mode',
							'salemint-product-slider-blocks-for-woocommerce'
						),
						config.type === 'category'
							? __(
									'Centers the active category and shows part of its neighbors.',
									'salemint-product-slider-blocks-for-woocommerce'
								)
							: __(
									'Centers the active product and shows part of its neighbors.',
									'salemint-product-slider-blocks-for-woocommerce'
								)
					) }
					{ config.centerMode &&
						range(
							'centerPeek',
							__(
								'Space at each side (px)',
								'salemint-product-slider-blocks-for-woocommerce'
							),
							{ min: 0, max: 200 }
						) }
					{ toggle(
						'freeMode',
						__(
							'Free scrolling',
							'salemint-product-slider-blocks-for-woocommerce'
						),
						config.type === 'category'
							? __(
									'Doesn’t snap to categories.',
									'salemint-product-slider-blocks-for-woocommerce'
								)
							: __(
									'Doesn’t snap to products.',
									'salemint-product-slider-blocks-for-woocommerce'
								)
					) }
				</>
			) }
			{ toggle(
				'draggable',
				__(
					'Drag with the mouse',
					'salemint-product-slider-blocks-for-woocommerce'
				)
			) }
			{ toggle(
				'mouseWheel',
				__(
					'Move with the mouse wheel',
					'salemint-product-slider-blocks-for-woocommerce'
				),
				__(
					'Scrolling over the slider moves it instead of the page.',
					'salemint-product-slider-blocks-for-woocommerce'
				)
			) }
			{ toggle(
				'adaptiveHeight',
				__(
					'Adaptive height',
					'salemint-product-slider-blocks-for-woocommerce'
				),
				config.type === 'category'
					? __(
							'Fits the height to the categories in view.',
							'salemint-product-slider-blocks-for-woocommerce'
						)
					: __(
							'Fits the height to the products in view.',
							'salemint-product-slider-blocks-for-woocommerce'
						)
			) }
		</>
	);
}
