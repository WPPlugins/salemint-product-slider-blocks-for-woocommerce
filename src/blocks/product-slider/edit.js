/**
 * Product Slider block editor (spec 01).
 */
import apiFetch from '@wordpress/api-fetch';
import {
	store as blockEditorStore,
	useBlockProps,
} from '@wordpress/block-editor';
import { Button, Notice } from '@wordpress/components';
import { useDispatch } from '@wordpress/data';
import { useEffect, useMemo, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import { addQueryArgs } from '@wordpress/url';

import Inspector from './inspector';
import SetupPlaceholder from './placeholder';
import Preview, { Heading } from './preview';
import { useDeviceType } from './responsive-controls';
import { queryConfig, resolveConfig, settings } from './settings';
import useSliderId from './use-slider-id';

const DEBOUNCE_MS = 300;

/**
 * Fetch preview products whenever the query part of the config changes.
 * Visual settings don't change `queryKey`, so they never re-fetch.
 *
 * @param {string}  queryKey JSON of the query config.
 * @param {boolean} enabled  False while the setup placeholder shows.
 * @param {?number} tab      Filter tab to show; null for the first one.
 * @return {Object} `{ status, items, retry }`.
 */
function usePreviewProducts( queryKey, enabled, tab ) {
	const [ result, setResult ] = useState( { status: 'loading', items: [] } );
	const [ attempt, setAttempt ] = useState( 0 );

	useEffect( () => {
		if ( ! enabled ) {
			return;
		}
		let cancelled = false;
		setResult( ( prev ) => ( { ...prev, status: 'loading' } ) );

		const timer = setTimeout( () => {
			apiFetch( {
				path: addQueryArgs( `/${ settings.restNamespace }/products`, {
					context: 'edit',
					config: queryKey,
					...( tab === null ? {} : { tab } ),
				} ),
			} )
				.then( ( response ) => {
					if ( ! cancelled ) {
						const items = response?.items || [];
						const tabs = response?.tabs || null;
						setResult( {
							// An empty tab keeps the tabs, to leave it.
							status: items.length || tabs ? 'ready' : 'empty',
							items,
							tabs,
							tab: response?.tab,
							tabEmpty: response?.tabEmpty,
							pages: Number( response?.pages ) || 1,
							previewProduct: response?.previewProduct || null,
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
	}, [ queryKey, enabled, tab, attempt ] );

	return { ...result, retry: () => setAttempt( ( n ) => n + 1 ) };
}

export default function Edit( { attributes, setAttributes, clientId, name } ) {
	const blockProps = useBlockProps( { className: 'salemint-ps-block' } );
	const needsSetup =
		attributes.layout === undefined && attributes.source === undefined;

	useSliderId( {
		clientId,
		name,
		sliderId: attributes.sliderId,
		setAttributes,
	} );

	const { config, layout, template } = useMemo(
		() => resolveConfig( attributes ),
		[ attributes ]
	);
	const hasTabs =
		config.tabs && ( layout.supports || [] ).includes( 'filter-tabs' );
	const queryKey = JSON.stringify( {
		...queryConfig( config ),
		// The server doesn't know the layout; a ticker has no tabs.
		tabs: !! hasTabs,
	} );
	const [ device, setDevice ] = useDeviceType();
	const [ chosenTab, setTab ] = useState( null );
	// Forget a tab the settings no longer have.
	const tabExists =
		hasTabs &&
		( chosenTab === 0
			? config.tabsAll
			: config.tabsTerms.includes( chosenTab ) );
	const preview = usePreviewProducts(
		queryKey,
		! needsSetup,
		tabExists ? chosenTab : null
	);

	if ( needsSetup ) {
		return (
			<div { ...blockProps }>
				<SetupPlaceholder onChoose={ setAttributes } />
			</div>
		);
	}

	const skeleton = Array.from( { length: config.columns }, ( _, i ) => ( {
		id: i,
	} ) );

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
					'Couldn’t load the product preview.',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
			</Notice>
		);
	} else if ( preview.status === 'empty' ) {
		body = (
			<div className="salemint-ps salemint-ps--empty">
				<Heading config={ config } />
				<div className="salemint-ps-editor-empty">
					<p>{ emptyHint( config ) }</p>
					<OpenProductsPanel clientId={ clientId } />
				</div>
			</div>
		);
	} else {
		const loading = preview.status === 'loading' && ! preview.items.length;
		body = (
			<Preview
				config={ config }
				layout={ layout }
				items={ loading ? skeleton : preview.items }
				loading={ loading }
				pages={ preview.pages }
				device={ device }
				tabs={ hasTabs ? preview.tabs : null }
				activeTab={ tabExists ? chosenTab : preview.tab }
				onTab={ setTab }
				emptyMessage={ preview.tabEmpty }
				switching={ preview.status === 'loading' }
			/>
		);
	}

	return (
		<>
			<Inspector
				attributes={ attributes }
				setAttributes={ setAttributes }
				config={ config }
				template={ template }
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
				{ preview.previewProduct && preview.status !== 'error' && (
					<Notice
						status="info"
						isDismissible={ false }
						className="salemint-ps-editor-notice"
					>
						{ sprintf(
							/* translators: %s: product name. */
							__(
								'Previewing related products of: %s',
								'salemint-product-slider-blocks-for-woocommerce'
							),
							preview.previewProduct.name
						) }
					</Notice>
				) }
				{ body }
			</div>
		</>
	);
}

/**
 * Why the preview is empty, as specific as the source allows (spec 04 §5).
 *
 * @param {Object} config Effective config.
 * @return {string} Message.
 */
function emptyHint( config ) {
	const narrowed =
		( config.categories || [] ).length + ( config.tags || [] ).length > 0;

	if ( config.source === 'top-rated' && ! narrowed ) {
		return __(
			'No products have ratings yet.',
			'salemint-product-slider-blocks-for-woocommerce'
		);
	}
	if ( config.source === 'on-sale' && ! narrowed ) {
		return __(
			'No products are on sale right now.',
			'salemint-product-slider-blocks-for-woocommerce'
		);
	}
	if ( config.source === 'hand-picked' && ! config.productIds?.length ) {
		return __(
			'Search for products to add.',
			'salemint-product-slider-blocks-for-woocommerce'
		);
	}
	if ( config.source === 'terms' && ! narrowed ) {
		return __(
			'Choose categories or tags.',
			'salemint-product-slider-blocks-for-woocommerce'
		);
	}
	return __(
		'No products match these settings.',
		'salemint-product-slider-blocks-for-woocommerce'
	);
}

/**
 * Link from the empty state to the block settings sidebar, where the
 * Products panel is open by default.
 *
 * @param {Object} props          Props.
 * @param {string} props.clientId Block client id.
 */
function OpenProductsPanel( { clientId } ) {
	const { selectBlock } = useDispatch( blockEditorStore );
	const { enableComplementaryArea } = useDispatch( 'core/interface' ) || {};

	return (
		<Button
			variant="link"
			onClick={ () => {
				selectBlock( clientId );
				enableComplementaryArea?.( 'core', 'edit-post/block' );
			} }
		>
			{ __(
				'Change the Products settings',
				'salemint-product-slider-blocks-for-woocommerce'
			) }
		</Button>
	);
}
