/**
 * Inspector panels, in the order of spec 00 with Categories in place of
 * Products. The slider, navigation and responsive controls are the product
 * slider's.
 */
import { InspectorControls } from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { CopyShortcode } from '../product-slider/inspector';
import LayoutPicker from '../product-slider/layout-picker';
import NavigationControls from '../product-slider/navigation-controls';
import ProPanel, { categoryItems } from '../product-slider/pro-panel';
import ResponsiveControls from '../product-slider/responsive-controls';
import { isSingleSlide, settings } from '../product-slider/settings';
import buildShortcode from '../product-slider/shortcode';
import SliderControls from '../product-slider/slider-controls';
import CategoryControls from './category-controls';
import { categoryLayouts } from './settings';

const build = ( attributes, config ) =>
	buildShortcode(
		attributes,
		config,
		settings.category.shortcode,
		settings.category.defaults
	);

export default function Inspector( {
	attributes,
	setAttributes,
	config,
	layout,
	total,
	device,
	setDevice,
} ) {
	const toggle = ( key, label ) => (
		<ToggleControl
			__nextHasNoMarginBottom
			label={ label }
			checked={ !! config[ key ] }
			onChange={ ( value ) => setAttributes( { [ key ]: value } ) }
		/>
	);

	const select = ( key, label, options ) => (
		<SelectControl
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			label={ label }
			value={ String( config[ key ] ) }
			options={ options }
			onChange={ ( value ) => setAttributes( { [ key ]: value } ) }
		/>
	);

	return (
		<InspectorControls>
			<PanelBody
				title={ __(
					'Categories',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
			>
				<CategoryControls
					config={ config }
					setAttributes={ setAttributes }
				/>
			</PanelBody>

			<PanelBody
				title={ __(
					'Layout',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
			>
				<LayoutPicker
					items={ categoryLayouts() }
					value={ config.layout }
					onChange={ ( value ) => setAttributes( { layout: value } ) }
				/>
				{ config.layout === 'carousel' &&
					select(
						'alignItems',
						__(
							'Align cards',
							'salemint-product-slider-blocks-for-woocommerce'
						),
						[
							{
								value: 'start',
								label: __(
									'Start',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
							{
								value: 'center',
								label: __(
									'Center',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
						]
					) }
			</PanelBody>

			<PanelBody
				title={ __(
					'Card',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
			>
				{ select(
					'categoryTemplate',
					__(
						'Card style',
						'salemint-product-slider-blocks-for-woocommerce'
					),
					settings.category.templates.map( ( item ) => ( {
						value: item.id,
						label: item.label,
					} ) )
				) }
				{ toggle(
					'showImage',
					__(
						'Image',
						'salemint-product-slider-blocks-for-woocommerce'
					)
				) }
				{ toggle(
					'showName',
					__(
						'Name',
						'salemint-product-slider-blocks-for-woocommerce'
					)
				) }
				{ toggle(
					'showCount',
					__(
						'Product count',
						'salemint-product-slider-blocks-for-woocommerce'
					)
				) }
				{ config.showCount &&
					select(
						'countFormat',
						__(
							'Count format',
							'salemint-product-slider-blocks-for-woocommerce'
						),
						[
							{
								value: 'text',
								label: __(
									'12 products',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
							{ value: 'brackets', label: '(12)' },
						]
					) }
				{ toggle(
					'showDescription',
					__(
						'Description',
						'salemint-product-slider-blocks-for-woocommerce'
					)
				) }
				{ config.showImage &&
					select(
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
			</PanelBody>

			{ layout.isSlider && (
				<PanelBody
					title={ __(
						'Slider',
						'salemint-product-slider-blocks-for-woocommerce'
					) }
					initialOpen={ false }
				>
					<SliderControls
						config={ config }
						layout={ layout }
						setAttributes={ setAttributes }
					/>
				</PanelBody>
			) }

			{ layout.isSlider && (
				<PanelBody
					title={ __(
						'Navigation',
						'salemint-product-slider-blocks-for-woocommerce'
					) }
					initialOpen={ false }
				>
					<NavigationControls
						config={ config }
						layout={ layout }
						total={ total }
						setAttributes={ setAttributes }
					/>
				</PanelBody>
			) }

			<PanelBody
				title={ __(
					'Responsive',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
				initialOpen={ false }
			>
				<ResponsiveControls
					attributes={ attributes }
					config={ config }
					layout={ layout }
					singleSlide={ isSingleSlide( config, layout ) }
					device={ device }
					setDevice={ setDevice }
					setAttributes={ setAttributes }
				/>
			</PanelBody>

			<PanelBody
				title={ __(
					'Advanced',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
				initialOpen={ false }
			>
				<TextControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					label={ __(
						'Heading',
						'salemint-product-slider-blocks-for-woocommerce'
					) }
					help={ __(
						'Shown above the categories and used as the slider’s accessible name.',
						'salemint-product-slider-blocks-for-woocommerce'
					) }
					value={ attributes.heading }
					onChange={ ( heading ) => setAttributes( { heading } ) }
				/>
				<SelectControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					label={ __(
						'Heading level',
						'salemint-product-slider-blocks-for-woocommerce'
					) }
					value={ String( config.headingLevel ) }
					options={ [ 2, 3, 4, 5, 6 ].map( ( level ) => ( {
						value: String( level ),
						label: `H${ level }`,
					} ) ) }
					onChange={ ( value ) =>
						setAttributes( { headingLevel: Number( value ) } )
					}
				/>
				<CopyShortcode
					attributes={ attributes }
					config={ config }
					build={ build }
				/>
			</PanelBody>

			<ProPanel
				items={ categoryItems() }
				text={ __(
					'More effects, progress and thumbnail navigation, display rules by device and date, and analytics.',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
			/>
		</InspectorControls>
	);
}
