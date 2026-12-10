/**
 * Product Category Slider block editor (spec 13).
 */
import apiFetch from '@wordpress/api-fetch';
import { useBlockProps } from '@wordpress/block-editor';
import { Notice } from '@wordpress/components';
import { useEffect, useMemo, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { addQueryArgs } from '@wordpress/url';

import Preview, { Heading } from '../product-slider/preview';
import { useDeviceType } from '../product-slider/responsive-controls';
import { settings } from '../product-slider/settings';
import useSliderId from '../product-slider/use-slider-id';
import Inspector from './inspector';
import { getCategoryTemplatePreview } from './previews';
import { categoryQueryConfig, resolveCategoryConfig } from './settings';

const DEBOUNCE_MS = 300;

/**
 * Fetch the categories to preview whenever the query part of the config
 * changes.
 *
 * @param {string} queryKey JSON of the query config.
 * @return {Object} `{ status, items, retry }`.
 */
function usePreviewCategories( queryKey ) {
	const [ result, setResult ] = useState( { status: 'loading', items: [] } );
	const [ attempt, setAttempt ] = useState( 0 );

	useEffect( () => {
		let cancelled = false;
		setResult( ( prev ) => ( { ...prev, status: 'loading' } ) );

		const timer = setTimeout( () => {
			apiFetch( {
				path: addQueryArgs( `/${ settings.restNamespace }/categories`, {
					config: queryKey,
				} ),
			} )
				.then( ( response ) => {
					if ( ! cancelled ) {
						const items = response?.items || [];
						setResult( {
							status: items.length ? 'ready' : 'empty',
							items,
						} );
					}
				} )
				.catch( () => {
					if ( ! cancelled ) {
						setResult( { status: 'error', items: [] } );
					}
				} );
		}, DEBOUNCE_MS );

		return () => {
			cancelled = true;
			clearTimeout( timer );
		};
	}, [ queryKey, attempt ] );

	return { ...result, retry: () => setAttempt( ( n ) => n + 1 ) };
}

export default function Edit( { attributes, setAttributes, clientId, name } ) {
	const blockProps = useBlockProps( { className: 'salemint-ps-block' } );

	useSliderId( {
		clientId,
		name,
		sliderId: attributes.sliderId,
		setAttributes,
	} );

	const { config, layout } = useMemo(
		() => resolveCategoryConfig( attributes ),
		[ attributes ]
	);
	const [ device, setDevice ] = useDeviceType();
	const preview = usePreviewCategories(
		JSON.stringify( categoryQueryConfig( config ) )
	);

	const Card = getCategoryTemplatePreview( config.categoryTemplate );
	const loading = preview.status === 'loading' && ! preview.items.length;

	let body;
	if ( preview.status === 'error' ) {
		body = (
			<Notice
				status="error"
				isDismissible={ false }
				actions={ [
					{
						label: __(
							'Retry',
							'salemint-product-slider-blocks-for-woocommerce'
						),
						onClick: preview.retry,
					},
				] }
			>
				{ __(
					'Couldn’t load the category preview.',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
			</Notice>
		);
	} else if ( preview.status === 'empty' ) {
		body = (
			<div className="salemint-ps salemint-ps--empty">
				<Heading config={ config } />
				<div className="salemint-ps-editor-empty">
					<p>
						{ __(
							'No categories match these settings.',
							'salemint-product-slider-blocks-for-woocommerce'
						) }
					</p>
				</div>
			</div>
		);
	} else {
		body = (
			<Preview
				config={ config }
				layout={ layout }
				items={
					loading
						? Array.from(
								{ length: config.columns },
								( _, id ) => ( { id } )
							)
						: preview.items
				}
				loading={ loading }
				device={ device }
				renderCard={ ( category ) => (
					<Card
						key={ category.id }
						category={ category }
						config={ config }
					/>
				) }
			/>
		);
	}

	return (
		<>
			<Inspector
				attributes={ attributes }
				setAttributes={ setAttributes }
				config={ config }
				layout={ layout }
				total={ preview.status === 'ready' ? preview.items.length : 0 }
				device={ device }
				setDevice={ setDevice }
			/>
			<div
				{ ...blockProps }
				// Links in the preview must not navigate away from the editor.
				onClickCapture={ ( event ) => {
					if ( event.target.closest( 'a' ) ) {
						event.preventDefault();
					}
				} }
			>
				{ config.categorySource === 'children-of' &&
					config.useCurrentCategory && (
						<Notice
							status="info"
							isDismissible={ false }
							className="salemint-ps-editor-notice"
						>
							{ __(
								'On a category page this shows that category’s subcategories, and nothing if it has none. Elsewhere it shows what you see here.',
								'salemint-product-slider-blocks-for-woocommerce'
							) }
						</Notice>
					) }
				{ body }
			</div>
		</>
	);
}
