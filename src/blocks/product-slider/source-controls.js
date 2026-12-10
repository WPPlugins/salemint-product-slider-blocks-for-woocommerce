/**
 * Products panel source controls (spec 04): the source select with its
 * description, then the controls of the chosen source.
 */
import { SelectControl, ToggleControl } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';

import ProductPicker, {
	ProductSearch,
	useProductNames,
} from './product-picker';
import { settings } from './settings';
import TermSelect from './term-select';

const findSource = ( id ) =>
	settings.sources.find( ( source ) => source.id === id );

/**
 * Source select, with the chosen source's description as help.
 *
 * @param {Object}               props          Props.
 * @param {string}               props.value    Source id.
 * @param {(id: string) => void} props.onChange Called with the new id.
 * @return {Element} Control.
 */
export function SourceSelect( { value, onChange } ) {
	// Hidden sources stay selectable on blocks that already use them.
	const sources = settings.sources.filter(
		( item ) => ! item.hidden || item.id === value
	);
	const badges = [
		...new Set( sources.map( ( item ) => item.badge || '' ) ),
	].filter( Boolean );
	const option = ( item ) => (
		<option key={ item.id } value={ item.id }>
			{ item.label }
		</option>
	);

	return (
		<SelectControl
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			label={ __(
				'Source',
				'salemint-product-slider-blocks-for-woocommerce'
			) }
			value={ value }
			help={ findSource( value )?.description || undefined }
			onChange={ onChange }
		>
			{ badges.length ? (
				<>
					<optgroup
						label={ __(
							'Standard',
							'salemint-product-slider-blocks-for-woocommerce'
						) }
					>
						{ sources
							.filter( ( item ) => ! item.badge )
							.map( option ) }
					</optgroup>
					{ badges.map( ( badge ) => (
						<optgroup key={ badge } label={ badge }>
							{ sources
								.filter( ( item ) => item.badge === badge )
								.map( option ) }
						</optgroup>
					) ) }
				</>
			) : (
				sources.map( option )
			) }
		</SelectControl>
	);
}

/**
 * Category and tag selects plus "Include children" and the operator.
 *
 * @param {Object}                  props               Props.
 * @param {Object}                  props.config        Effective config.
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 * @return {Element} Controls.
 */
function TermControls( { config, setAttributes } ) {
	const picked =
		( config.categories || [] ).length + ( config.tags || [] ).length;

	return (
		<>
			<TermSelect
				taxonomy="product_cat"
				label={ __(
					'Categories',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
				value={ config.categories }
				onChange={ ( categories ) => setAttributes( { categories } ) }
			/>
			<TermSelect
				taxonomy="product_tag"
				label={ __(
					'Tags',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
				value={ config.tags }
				onChange={ ( tags ) => setAttributes( { tags } ) }
			/>
			{ ( config.categories || [] ).length > 0 && (
				<ToggleControl
					__nextHasNoMarginBottom
					label={ __(
						'Include child categories',
						'salemint-product-slider-blocks-for-woocommerce'
					) }
					checked={ config.includeChildren }
					onChange={ ( includeChildren ) =>
						setAttributes( { includeChildren } )
					}
				/>
			) }
			{ picked > 1 && (
				<SelectControl
					__next40pxDefaultSize
					__nextHasNoMarginBottom
					label={ __(
						'Products must be in',
						'salemint-product-slider-blocks-for-woocommerce'
					) }
					value={ config.termsOperator }
					options={ [
						{
							value: 'any',
							label: __(
								'Any of these',
								'salemint-product-slider-blocks-for-woocommerce'
							),
						},
						{
							value: 'all',
							label: __(
								'All of these',
								'salemint-product-slider-blocks-for-woocommerce'
							),
						},
					] }
					onChange={ ( termsOperator ) =>
						setAttributes( { termsOperator } )
					}
				/>
			) }
		</>
	);
}

/**
 * "Related to" (current product or a picked one) and the fallback.
 *
 * @param {Object}                  props               Props.
 * @param {Object}                  props.config        Effective config.
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 * @return {Element} Controls.
 */
function RelatedControls( { config, setAttributes } ) {
	const relatedTo = Math.max( 0, Number( config.relatedTo ) || 0 );
	const [ specific, setSpecific ] = useState( relatedTo > 0 );
	const { names, isChecked } = useProductNames(
		relatedTo ? [ relatedTo ] : []
	);

	let picked = null;
	if ( relatedTo ) {
		if ( names[ relatedTo ] ) {
			picked = names[ relatedTo ];
		} else if ( isChecked.has( relatedTo ) ) {
			picked = __(
				'Not available',
				'salemint-product-slider-blocks-for-woocommerce'
			);
		}
	}

	return (
		<>
			<SelectControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __(
					'Related to',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
				value={ specific || relatedTo ? 'product' : 'current' }
				options={ [
					{
						value: 'current',
						label: __(
							'The current product',
							'salemint-product-slider-blocks-for-woocommerce'
						),
					},
					{
						value: 'product',
						label: __(
							'A specific product',
							'salemint-product-slider-blocks-for-woocommerce'
						),
					},
				] }
				onChange={ ( mode ) => {
					// Until a product is picked, the current product is used.
					setSpecific( mode === 'product' );
					if ( mode === 'current' ) {
						setAttributes( { relatedTo: 0 } );
					}
				} }
			/>
			{ ( specific || relatedTo > 0 ) && (
				<>
					{ relatedTo > 0 && (
						<p className="salemint-ps-picker__current">
							{ picked || '…' }
						</p>
					) }
					<ProductSearch
						label={ __(
							'Product',
							'salemint-product-slider-blocks-for-woocommerce'
						) }
						exclude={ relatedTo > 0 ? [ relatedTo ] : [] }
						onPick={ ( id ) => setAttributes( { relatedTo: id } ) }
					/>
				</>
			) }
			<SelectControl
				__next40pxDefaultSize
				__nextHasNoMarginBottom
				label={ __(
					'When there’s no current product',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
				value={ config.relatedFallback }
				options={ [
					{
						value: 'latest',
						label: __(
							'Show latest products',
							'salemint-product-slider-blocks-for-woocommerce'
						),
					},
					{
						value: 'hide',
						label: __(
							'Show nothing',
							'salemint-product-slider-blocks-for-woocommerce'
						),
					},
				] }
				onChange={ ( relatedFallback ) =>
					setAttributes( { relatedFallback } )
				}
			/>
		</>
	);
}

/**
 * Optional category/tag narrowing of a source, collapsed until used.
 *
 * @param {Object}                  props               Props.
 * @param {Object}                  props.config        Effective config.
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 * @return {Element} Controls.
 */
function TermFilter( { config, setAttributes } ) {
	const [ open, setOpen ] = useState(
		( config.categories || [] ).length + ( config.tags || [] ).length > 0
	);

	return (
		<details
			className="salemint-ps-source-filter"
			open={ open }
			onToggle={ ( event ) => setOpen( event.currentTarget.open ) }
		>
			<summary>
				{ __(
					'Filter by categories & tags',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
			</summary>
			<TermControls config={ config } setAttributes={ setAttributes } />
		</details>
	);
}

/**
 * The controls of the chosen source.
 *
 * @param {Object}                  props               Props.
 * @param {Object}                  props.config        Effective config.
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 * @return {Element|null} Controls.
 */
export default function SourceControls( { config, setAttributes } ) {
	if ( config.source === 'hand-picked' ) {
		return (
			<ProductPicker
				value={ config.productIds }
				onChange={ ( productIds ) => setAttributes( { productIds } ) }
			/>
		);
	}

	if ( config.source === 'terms' ) {
		return (
			<TermControls config={ config } setAttributes={ setAttributes } />
		);
	}

	if ( config.source === 'related' ) {
		return (
			<RelatedControls
				config={ config }
				setAttributes={ setAttributes }
			/>
		);
	}

	if ( findSource( config.source )?.termFilter ) {
		return <TermFilter config={ config } setAttributes={ setAttributes } />;
	}

	return null;
}
