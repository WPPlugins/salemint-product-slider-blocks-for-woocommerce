/**
 * Product search and picked-product list (spec 04 §4.3). Searches by name
 * or SKU through the core Store API, which also returns catalog-hidden
 * products and only published ones, so picked ids it doesn't return are
 * shown as "Not available".
 */
import apiFetch from '@wordpress/api-fetch';
import { ComboboxControl } from '@wordpress/components';
import { useEffect, useRef, useState } from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';
import { __, sprintf } from '@wordpress/i18n';
import { addQueryArgs } from '@wordpress/url';

import SortableList from './sortable-list';

const STORE_PRODUCTS = '/wc/store/v1/products';
const SEARCH_DEBOUNCE_MS = 250;

/**
 * Names of products by id, fetched once per id.
 *
 * @param {number[]} ids Product ids.
 * @return {Object} `{ names: { id: name }, isChecked: Set }`. A checked
 *                  id missing from `names` is not available.
 */
export function useProductNames( ids ) {
	const [ names, setNames ] = useState( {} );
	const [ checked, setChecked ] = useState( () => new Set() );
	const missing = ids.filter( ( id ) => ! checked.has( id ) );
	const key = missing.join( ',' );

	useEffect( () => {
		if ( ! key ) {
			return;
		}
		let cancelled = false;
		const wanted = key.split( ',' ).map( Number );

		apiFetch( {
			path: addQueryArgs( STORE_PRODUCTS, {
				include: key,
				per_page: 100,
			} ),
		} )
			.then( ( products ) => {
				if ( cancelled ) {
					return;
				}
				setNames( ( prev ) => {
					const next = { ...prev };
					( products || [] ).forEach( ( product ) => {
						next[ product.id ] = decodeEntities( product.name );
					} );
					return next;
				} );
				setChecked( ( prev ) => new Set( [ ...prev, ...wanted ] ) );
			} )
			.catch( () => {
				// Leave them unchecked: shown as loading, never as removed.
			} );

		return () => {
			cancelled = true;
		};
	}, [ key ] );

	return { names, isChecked: checked };
}

/**
 * Search combobox that calls `onPick( id, name )`.
 *
 * @param {Object}                             props         Props.
 * @param {string}                             props.label   Field label.
 * @param {number[]}                           props.exclude Ids not to offer again.
 * @param {(id: number, name: string) => void} props.onPick  Called with the picked id and name.
 * @return {Element} Control.
 */
export function ProductSearch( { label, exclude = [], onPick } ) {
	const [ search, setSearch ] = useState( '' );
	const [ results, setResults ] = useState( [] );
	const [ value, setValue ] = useState( null );
	const timer = useRef();

	useEffect( () => {
		clearTimeout( timer.current );
		if ( search.trim().length < 2 ) {
			setResults( [] );
			return;
		}
		let cancelled = false;
		timer.current = setTimeout( () => {
			apiFetch( {
				path: addQueryArgs( STORE_PRODUCTS, {
					search: search.trim(),
					per_page: 20,
				} ),
			} )
				.then( ( products ) => {
					if ( ! cancelled ) {
						setResults(
							( products || [] ).map( ( product ) => ( {
								value: String( product.id ),
								label: decodeEntities( product.name ),
							} ) )
						);
					}
				} )
				.catch( () => ! cancelled && setResults( [] ) );
		}, SEARCH_DEBOUNCE_MS );

		return () => {
			cancelled = true;
			clearTimeout( timer.current );
		};
	}, [ search ] );

	const options = results.filter(
		( option ) => ! exclude.includes( Number( option.value ) )
	);

	return (
		<ComboboxControl
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			label={ label }
			value={ value }
			options={ options }
			onFilterValueChange={ setSearch }
			onChange={ ( id ) => {
				if ( ! id ) {
					return;
				}
				const option = results.find( ( item ) => item.value === id );
				onPick( Number( id ), option?.label || '' );
				// Clear the field for the next search.
				setValue( null );
				setSearch( '' );
			} }
			help={ __(
				'Type at least two characters of a product name or SKU.',
				'salemint-product-slider-blocks-for-woocommerce'
			) }
		/>
	);
}

/**
 * Hand-picked products: search to add, then reorder (drag, or the move
 * buttons for keyboard users) and remove. With `sortable` off (excluded
 * products, spec 05) the list can only be added to and removed from.
 *
 * @param {Object}                  props            Props.
 * @param {number[]}                props.value      Picked ids, in display order.
 * @param {(ids: number[]) => void} props.onChange   Called with the new id list.
 * @param {boolean}                 [props.sortable] Allow reordering. Default true.
 * @param {string}                  [props.label]    Search field label.
 * @param {string}                  [props.empty]    Text when nothing is picked.
 * @return {Element} Control.
 */
export default function ProductPicker( {
	value = [],
	onChange,
	sortable = true,
	label,
	empty,
} ) {
	const { names, isChecked } = useProductNames( value );
	const [ extraNames, setExtraNames ] = useState( {} );

	const titleOf = ( id ) =>
		names[ id ] ||
		extraNames[ id ] ||
		sprintf(
			/* translators: %d: product id. */
			__(
				'Product #%d',
				'salemint-product-slider-blocks-for-woocommerce'
			),
			id
		);

	return (
		<div className="salemint-ps-picker">
			<ProductSearch
				label={
					label ||
					__(
						'Add products',
						'salemint-product-slider-blocks-for-woocommerce'
					)
				}
				exclude={ value }
				onPick={ ( id, name ) => {
					setExtraNames( ( prev ) => ( { ...prev, [ id ]: name } ) );
					onChange( [ ...value, id ] );
				} }
			/>
			{ value.length === 0 ? (
				<p className="salemint-ps-picker__empty">
					{ empty ||
						__(
							'Search for products to add.',
							'salemint-product-slider-blocks-for-woocommerce'
						) }
				</p>
			) : (
				<SortableList
					value={ value }
					onChange={ onChange }
					sortable={ sortable }
					titleOf={ titleOf }
					isUnavailable={ ( id ) =>
						isChecked.has( id ) && ! names[ id ]
					}
				/>
			) }
		</div>
	);
}
