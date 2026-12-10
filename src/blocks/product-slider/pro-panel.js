/**
 * Locked "Pro features" panel at the end of the Inspector while Pro isn't
 * active (spec 00, "Settings screen"). Static ad: the controls are disabled,
 * set no attribute and unlock nothing. Hidden when `proUrl` is empty, which
 * it is while Pro is active.
 */
import {
	Button,
	PanelBody,
	SelectControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import { settings } from './settings';

const noop = () => {};

/**
 * Previewed Pro controls of the Product Slider block.
 *
 * @return {Object[]} Items: `type` (select|toggle), `label`, and `value` or `checked`.
 */
export const productItems = () => [
	{
		type: 'select',
		label: __(
			'Product source',
			'salemint-product-slider-blocks-for-woocommerce'
		),
		value: __(
			'Smart: picks products for the page',
			'salemint-product-slider-blocks-for-woocommerce'
		),
	},
	{
		type: 'select',
		label: __(
			'Card template',
			'salemint-product-slider-blocks-for-woocommerce'
		),
		value: __(
			'Spotlight',
			'salemint-product-slider-blocks-for-woocommerce'
		),
	},
	{
		type: 'toggle',
		label: __(
			'Color swatches',
			'salemint-product-slider-blocks-for-woocommerce'
		),
		checked: true,
	},
	{
		type: 'toggle',
		label: __(
			'Sale countdown',
			'salemint-product-slider-blocks-for-woocommerce'
		),
		checked: true,
	},
	{
		type: 'toggle',
		label: __(
			'Stock bar',
			'salemint-product-slider-blocks-for-woocommerce'
		),
	},
	{
		type: 'select',
		label: __( 'Effect', 'salemint-product-slider-blocks-for-woocommerce' ),
		value: __(
			'Coverflow',
			'salemint-product-slider-blocks-for-woocommerce'
		),
	},
	{
		type: 'select',
		label: __(
			'Pagination',
			'salemint-product-slider-blocks-for-woocommerce'
		),
		value: __(
			'Load more',
			'salemint-product-slider-blocks-for-woocommerce'
		),
	},
];

/**
 * Previewed Pro controls of the Product Category Slider block.
 *
 * @return {Object[]} Items, as productItems().
 */
export const categoryItems = () => [
	{
		type: 'select',
		label: __( 'Effect', 'salemint-product-slider-blocks-for-woocommerce' ),
		value: __(
			'Coverflow',
			'salemint-product-slider-blocks-for-woocommerce'
		),
	},
	{
		type: 'select',
		label: __(
			'Navigation',
			'salemint-product-slider-blocks-for-woocommerce'
		),
		value: __(
			'Progress bar',
			'salemint-product-slider-blocks-for-woocommerce'
		),
	},
	{
		type: 'toggle',
		label: __(
			'Show only on mobile',
			'salemint-product-slider-blocks-for-woocommerce'
		),
	},
	{
		type: 'select',
		label: __(
			'Show between',
			'salemint-product-slider-blocks-for-woocommerce'
		),
		value: __(
			'Black Friday to Cyber Monday',
			'salemint-product-slider-blocks-for-woocommerce'
		),
	},
];

/**
 * The panel.
 *
 * @param {Object}   props       Props.
 * @param {Object[]} props.items Previewed controls.
 * @param {string}   props.text  What Pro adds.
 * @return {?Element} Panel, or null while Pro is active.
 */
export default function ProPanel( { items, text } ) {
	if ( ! settings.proUrl ) {
		return null;
	}

	return (
		<PanelBody
			className="salemint-ps-pro-panel"
			title={ __(
				'Pro features',
				'salemint-product-slider-blocks-for-woocommerce'
			) }
			initialOpen={ false }
		>
			<div className="salemint-ps-pro-panel__fields" aria-hidden>
				{ items.map( ( item ) =>
					item.type === 'toggle' ? (
						<ToggleControl
							key={ item.label }
							__nextHasNoMarginBottom
							label={ item.label }
							checked={ !! item.checked }
							disabled
							onChange={ noop }
						/>
					) : (
						<SelectControl
							key={ item.label }
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ item.label }
							value="pro"
							options={ [ { value: 'pro', label: item.value } ] }
							disabled
							onChange={ noop }
						/>
					)
				) }
			</div>
			<p className="salemint-ps-pro-panel__text">
				<span className="salemint-ps-pro-panel__badge">
					{ __(
						'Pro',
						'salemint-product-slider-blocks-for-woocommerce'
					) }
				</span>{ ' ' }
				{ text }
			</p>
			<Button
				variant="primary"
				href={ settings.proUrl }
				target="_blank"
				rel="noopener noreferrer"
			>
				{ __(
					'Upgrade to Pro',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
				<span className="screen-reader-text">
					{ __(
						'(opens in a new tab)',
						'salemint-product-slider-blocks-for-woocommerce'
					) }
				</span>
			</Button>
		</PanelBody>
	);
}
