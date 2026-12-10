/**
 * Responsive panel (spec 10): columns, gap and peek per device. The device
 * toggle is the editor's own device preview, so changing either one changes
 * both.
 */
import {
	Button,
	Flex,
	RangeControl,
	Slot,
	TextControl,
} from '@wordpress/components';
import { useDispatch, useSelect } from '@wordpress/data';
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import { SLOTS } from './previews';
import { DEVICE_VALUES } from './settings';
import { ONE_AT_A_TIME } from './slider-controls';

/**
 * The editor's device preview. Editors without one (such as the widgets
 * screen) keep the choice in the panel.
 *
 * @return {Array} `[ device, setDevice ]`; Desktop, Tablet or Mobile.
 */
export function useDeviceType() {
	const editorDevice = useSelect(
		( select ) => select( 'core/editor' )?.getDeviceType?.(),
		[]
	);
	const { setDeviceType } = useDispatch( 'core/editor' ) || {};
	const [ local, setLocal ] = useState( 'Desktop' );

	return [
		editorDevice || local,
		( device ) => {
			setLocal( device );
			setDeviceType?.( device );
		},
	];
}

const devices = () => [
	{
		id: 'Desktop',
		suffix: '',
		label: __(
			'Desktop',
			'salemint-product-slider-blocks-for-woocommerce'
		),
	},
	{
		id: 'Tablet',
		suffix: 'Tablet',
		label: __( 'Tablet', 'salemint-product-slider-blocks-for-woocommerce' ),
	},
	{
		id: 'Mobile',
		suffix: 'Mobile',
		label: __( 'Mobile', 'salemint-product-slider-blocks-for-woocommerce' ),
	},
];

/**
 * @param {Object}                   props               Props.
 * @param {Object}                   props.attributes    Block attributes.
 * @param {Object}                   props.config        Effective config.
 * @param {Object}                   props.layout        Layout registry item.
 * @param {boolean}                  props.singleSlide   One product at a time.
 * @param {string}                   props.device        Device being edited.
 * @param {(device: string) => void} props.setDevice     Device setter.
 * @param {(attrs: Object) => void}  props.setAttributes Setter.
 */
export default function ResponsiveControls( {
	attributes,
	config,
	layout,
	singleSlide,
	device,
	setDevice,
	setAttributes,
} ) {
	const list = devices();
	const current = list.find( ( item ) => item.id === device ) || list[ 0 ];
	const isTicker = layout.id === 'ticker';
	const isCarousel = layout.isSlider && ! isTicker;

	// Where an empty value comes from: the nearest larger device with one.
	const source = ( key ) => {
		const parent = DEVICE_VALUES[ key ].inherits;
		if (
			DEVICE_VALUES[ parent ].inherits &&
			attributes[ parent ] === null
		) {
			return source( parent );
		}
		return (
			list.find(
				( item ) => item.suffix && parent.endsWith( item.suffix )
			) || list[ 0 ]
		);
	};

	const control = ( key, label, { step = 1, disabled, help } = {} ) => {
		const { min, max, inherits } = DEVICE_VALUES[ key ];
		const set = ( value ) =>
			setAttributes( {
				[ key ]:
					value === undefined || value === ''
						? undefined
						: Math.max( min, Math.min( max, Number( value ) ) ),
			} );

		if ( ! inherits ) {
			return (
				<RangeControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					key={ key }
					label={ label }
					help={ help }
					disabled={ disabled }
					value={ config[ key ] }
					min={ min }
					max={ max }
					step={ step }
					onChange={ set }
				/>
			);
		}

		const empty = attributes[ key ] === null;

		return (
			<TextControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				key={ key }
				type="number"
				label={ label }
				disabled={ disabled }
				value={ empty ? '' : config[ key ] }
				placeholder={ String( config[ key ] ) }
				help={
					empty
						? sprintf(
								/* translators: %s: device name. */
								__(
									'Inherits from %s',
									'salemint-product-slider-blocks-for-woocommerce'
								),
								source( key ).label
							)
						: help ||
							__(
								'Leave empty to use the larger screen’s value.',
								'salemint-product-slider-blocks-for-woocommerce'
							)
				}
				min={ min }
				max={ max }
				step={ step }
				onChange={ ( value ) =>
					value === ''
						? setAttributes( { [ key ]: null } )
						: set( value )
				}
			/>
		);
	};

	// The ticker's card width comes from the desktop columns alone.
	const showColumns = ! isTicker || current.id === 'Desktop';
	// Peek has no tablet value: tablets use the desktop one.
	const showPeek = isCarousel && current.id !== 'Tablet';

	return (
		<>
			<Flex
				role="group"
				aria-label={ __(
					'Device',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
				justify="flex-start"
				gap={ 1 }
			>
				{ list.map( ( item ) => (
					<Button
						__next40pxDefaultSize
						key={ item.id }
						variant="tertiary"
						isPressed={ item.id === current.id }
						onClick={ () => setDevice( item.id ) }
					>
						{ item.label }
					</Button>
				) ) }
			</Flex>
			{ showColumns &&
				control(
					`columns${ current.suffix }`,
					__(
						'Columns',
						'salemint-product-slider-blocks-for-woocommerce'
					),
					{
						disabled: singleSlide,
						help: singleSlide ? ONE_AT_A_TIME( config ) : undefined,
					}
				) }
			{ control(
				`gap${ current.suffix }`,
				__(
					'Gap (px)',
					'salemint-product-slider-blocks-for-woocommerce'
				)
			) }
			{ showPeek &&
				control(
					`peek${ current.suffix }`,
					config.type === 'category'
						? __(
								'Show part of the next category',
								'salemint-product-slider-blocks-for-woocommerce'
							)
						: __(
								'Show part of the next product',
								'salemint-product-slider-blocks-for-woocommerce'
							),
					{ step: 0.05, disabled: singleSlide }
				) }
			<Slot
				name={ SLOTS.responsive }
				fillProps={ {
					attributes,
					config,
					layout,
					device: current.id,
					setAttributes,
				} }
			/>
		</>
	);
}
