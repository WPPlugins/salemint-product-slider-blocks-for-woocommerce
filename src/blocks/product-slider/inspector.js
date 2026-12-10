/**
 * Inspector panels, in the fixed order from spec 00 ("Blocks"): Products,
 * Layout, Card, Slider, Navigation, Responsive, Filter tabs, Advanced. The
 * Slider and Navigation panels show for slider layouts (specs 08 and 09), so
 * grids don't have them; the ticker has no filter tabs (spec 12). Registry labels arrive already
 * translated from PHP.
 */
import { InspectorControls } from '@wordpress/block-editor';
import {
	BaseControl,
	Button,
	PanelBody,
	RangeControl,
	SelectControl,
	Slot,
	TextControl,
} from '@wordpress/components';
import { useCopyToClipboard } from '@wordpress/compose';
import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import CardControls from './card-controls';
import LayoutPicker from './layout-picker';
import NavigationControls from './navigation-controls';
import ProPanel, { productItems } from './pro-panel';
import { SLOTS } from './previews';
import { ExcludeControls, OrderControls } from './query-controls';
import ResponsiveControls from './responsive-controls';
import { findLayout, isSingleSlide, settings } from './settings';
import buildShortcode from './shortcode';
import SliderControls from './slider-controls';
import SourceControls, { SourceSelect } from './source-controls';
import TabControls from './tab-controls';

/**
 * "Copy shortcode" button with a short "Copied" confirmation (spec 02 §8).
 *
 * @param {Object}                                    props            Props.
 * @param {Object}                                    props.attributes Block attributes.
 * @param {Object}                                    props.config     Effective config.
 * @param {(attrs: Object, config: Object) => string} [props.build]    Builds the shortcode.
 * @return {Element} Control.
 */
export function CopyShortcode( {
	attributes,
	config,
	build = buildShortcode,
} ) {
	const [ copied, setCopied ] = useState( false );
	const ref = useCopyToClipboard(
		() => build( attributes, config ),
		() => setCopied( true )
	);

	useEffect( () => {
		if ( ! copied ) {
			return;
		}
		const timer = setTimeout( () => setCopied( false ), 2000 );
		return () => clearTimeout( timer );
	}, [ copied ] );

	return (
		<BaseControl
			__nextHasNoMarginBottom
			help={ __(
				'Paste it into the Classic Editor, a widget or a page builder to show this slider there.',
				'salemint-product-slider-blocks-for-woocommerce'
			) }
		>
			<Button variant="secondary" ref={ ref } aria-live="polite">
				{ copied
					? __(
							'Copied',
							'salemint-product-slider-blocks-for-woocommerce'
						)
					: __(
							'Copy shortcode',
							'salemint-product-slider-blocks-for-woocommerce'
						) }
			</Button>
		</BaseControl>
	);
}

export default function Inspector( {
	attributes,
	setAttributes,
	config,
	template,
	total,
	device,
	setDevice,
} ) {
	const supports = ( panel, layout ) =>
		(
			settings.layouts.find( ( item ) => item.id === layout )
				?.supports || [ panel ]
		).includes( panel );

	const number = ( key, value ) =>
		setAttributes( {
			[ key ]: value === undefined ? undefined : Number( value ),
		} );

	const layout = findLayout( config.layout );
	const singleSlide = isSingleSlide( config, layout );
	// What Fills in the Layout and Card panels get (SLOTS).
	const fillProps = {
		attributes,
		config,
		layout,
		template,
		setAttributes,
	};

	return (
		<InspectorControls>
			<PanelBody
				title={ __(
					'Products',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
			>
				<SourceSelect
					value={ config.source }
					onChange={ ( source ) => setAttributes( { source } ) }
				/>
				<SourceControls
					config={ config }
					setAttributes={ setAttributes }
				/>
				<Slot name={ SLOTS.products } fillProps={ fillProps } />
				<RangeControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					label={ __(
						'Number of products',
						'salemint-product-slider-blocks-for-woocommerce'
					) }
					value={ config.perPage }
					min={ 1 }
					max={ 50 }
					onChange={ ( value ) => number( 'perPage', value ) }
				/>
				<OrderControls
					config={ config }
					setAttributes={ setAttributes }
				/>
				<ExcludeControls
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
					value={ config.layout }
					onChange={ ( value ) => setAttributes( { layout: value } ) }
				/>
				{ config.layout === 'carousel' && (
					<SelectControl
						__next40pxDefaultSize
						__nextHasNoMarginBottom
						label={ __(
							'Align cards',
							'salemint-product-slider-blocks-for-woocommerce'
						) }
						help={ __(
							'When there are fewer products than columns.',
							'salemint-product-slider-blocks-for-woocommerce'
						) }
						value={ config.alignItems }
						options={ [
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
						] }
						onChange={ ( alignItems ) =>
							setAttributes( { alignItems } )
						}
					/>
				) }
				{ supports( 'pagination', config.layout ) && (
					<>
						<SelectControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __(
								'Pagination',
								'salemint-product-slider-blocks-for-woocommerce'
							) }
							value={ config.pagination }
							options={ settings.paginationTypes.map(
								( item ) => ( {
									value: item.id,
									label: item.label,
								} )
							) }
							onChange={ ( pagination ) =>
								setAttributes( { pagination } )
							}
						/>
						{ config.pagination !== 'none' && (
							<RangeControl
								__next40pxDefaultSize
								__nextHasNoMarginBottom
								label={ __(
									'Maximum pages',
									'salemint-product-slider-blocks-for-woocommerce'
								) }
								help={ __(
									'0 shows every page.',
									'salemint-product-slider-blocks-for-woocommerce'
								) }
								value={ config.maxPages }
								min={ 0 }
								max={ 50 }
								onChange={ ( value ) =>
									number( 'maxPages', value )
								}
							/>
						) }
					</>
				) }
				<Slot name={ SLOTS.layout } fillProps={ fillProps } />
			</PanelBody>

			{ supports( 'card', config.layout ) && (
				<PanelBody
					title={ __(
						'Card',
						'salemint-product-slider-blocks-for-woocommerce'
					) }
				>
					<Slot name={ SLOTS.card } fillProps={ fillProps } />
					<CardControls
						config={ config }
						template={ template }
						setAttributes={ setAttributes }
					/>
				</PanelBody>
			) }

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
					<Slot name={ SLOTS.navigation } fillProps={ fillProps } />
				</PanelBody>
			) }

			{ supports( 'responsive', config.layout ) && (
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
						singleSlide={ singleSlide }
						device={ device }
						setDevice={ setDevice }
						setAttributes={ setAttributes }
					/>
				</PanelBody>
			) }

			{ supports( 'filter-tabs', config.layout ) && (
				<PanelBody
					title={ __(
						'Filter tabs',
						'salemint-product-slider-blocks-for-woocommerce'
					) }
					initialOpen={ false }
				>
					<TabControls
						config={ config }
						setAttributes={ setAttributes }
					/>
				</PanelBody>
			) }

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
						'Shown above the products and used as the slider’s accessible name.',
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
					onChange={ ( value ) => number( 'headingLevel', value ) }
				/>
				<TextControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					label={ __(
						'Message when no products match',
						'salemint-product-slider-blocks-for-woocommerce'
					) }
					help={ __(
						'Leave empty to show nothing at all.',
						'salemint-product-slider-blocks-for-woocommerce'
					) }
					value={ attributes.emptyMessage }
					onChange={ ( emptyMessage ) =>
						setAttributes( { emptyMessage } )
					}
				/>
				<CopyShortcode attributes={ attributes } config={ config } />
				<Slot name={ SLOTS.advanced } fillProps={ fillProps } />
			</PanelBody>

			<ProPanel
				items={ productItems() }
				text={ __(
					'Smart and advanced sources, conversion cards with swatches, countdowns and stock bars, 15 card templates, more effects and load more.',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
			/>
		</InspectorControls>
	);
}
