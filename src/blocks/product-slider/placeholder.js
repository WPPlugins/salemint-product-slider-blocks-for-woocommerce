/**
 * Shown right after the block is inserted: pick a layout and a source,
 * or skip and keep the defaults (spec 01 §4.1).
 */
import { Button, Placeholder } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import LayoutPicker from './layout-picker';
import { settings } from './settings';
import { SourceSelect } from './source-controls';

export default function SetupPlaceholder( { onChoose } ) {
	const [ source, setSource ] = useState( settings.fallbackIds.sources );

	return (
		<Placeholder
			icon="slides"
			label={ __(
				'Product Slider',
				'salemint-product-slider-blocks-for-woocommerce'
			) }
			instructions={ __(
				'Choose a layout and which products to show.',
				'salemint-product-slider-blocks-for-woocommerce'
			) }
			className="salemint-ps-placeholder"
		>
			<SourceSelect value={ source } onChange={ setSource } />
			<LayoutPicker
				onChange={ ( layout ) => onChoose( { layout, source } ) }
			/>
			<Button
				variant="link"
				onClick={ () =>
					onChoose( {
						layout: settings.fallbackIds.layouts,
						source: settings.fallbackIds.sources,
					} )
				}
			>
				{ __(
					'Skip',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
			</Button>
		</Placeholder>
	);
}
