/**
 * Filter tabs panel (spec 12): which product categories become tabs, in
 * which order, and how the row looks. With the hand-picked source only the
 * categories of the picked products are offered.
 */
import apiFetch from '@wordpress/api-fetch';
import {
	Button,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { store as coreStore } from '@wordpress/core-data';
import { useSelect } from '@wordpress/data';
import { useEffect, useState } from '@wordpress/element';
import { decodeEntities } from '@wordpress/html-entities';
import { __, sprintf } from '@wordpress/i18n';
import { addQueryArgs } from '@wordpress/url';

import TermSelect from './term-select';

const CATEGORY_QUERY = {
	per_page: -1,
	hide_empty: false,
	context: 'view',
	_fields: 'id,name,parent',
};

/**
 * All product categories, as TermSelect loads them.
 *
 * @return {Object[]} Terms.
 */
const useCategories = () =>
	useSelect(
		( select ) =>
			select( coreStore ).getEntityRecords(
				'taxonomy',
				'product_cat',
				CATEGORY_QUERY
			),
		[]
	) || [];

/**
 * Categories that occur among the hand-picked products, with their parents:
 * a product in "Sneakers" is also in "Shoes".
 *
 * @param {number[]|null} ids   Picked product ids; null for other sources.
 * @param {Object[]}      terms All categories.
 * @return {number[]|undefined} Allowed ids; undefined allows every category.
 */
function useAllowedCategories( ids, terms ) {
	const [ found, setFound ] = useState( [] );
	const key = ids ? ids.join( ',' ) : '';

	useEffect( () => {
		setFound( [] );
		if ( ! key ) {
			return;
		}
		let cancelled = false;
		apiFetch( {
			path: addQueryArgs( '/wc/store/v1/products', {
				include: key,
				per_page: 100,
			} ),
		} )
			.then( ( products ) => {
				if ( ! cancelled ) {
					setFound(
						( products || [] ).flatMap( ( product ) =>
							( product.categories || [] ).map( ( c ) => c.id )
						)
					);
				}
			} )
			.catch( () => {} );

		return () => {
			cancelled = true;
		};
	}, [ key ] );

	if ( ! ids ) {
		return undefined;
	}

	const parents = new Map( terms.map( ( t ) => [ t.id, t.parent ] ) );
	const allowed = new Set();
	found.forEach( ( id ) => {
		for ( let at = id; at && ! allowed.has( at ); at = parents.get( at ) ) {
			allowed.add( at );
		}
	} );
	return [ ...allowed ];
}

/**
 * The picked tabs in order: drag, or the move buttons for keyboard users.
 *
 * @param {Object}                  props          Props.
 * @param {number[]}                props.value    Term ids in tab order.
 * @param {Object[]}                props.terms    All categories.
 * @param {(ids: number[]) => void} props.onChange Called with the new order.
 */
function TabOrder( { value, terms, onChange } ) {
	const [ dragged, setDragged ] = useState( null );
	const names = new Map(
		terms.map( ( term ) => [ term.id, decodeEntities( term.name ) ] )
	);
	// Deleted categories have no tab.
	const ids = value.filter( ( id ) => names.has( id ) );

	if ( ids.length < 2 ) {
		return null;
	}

	const move = ( from, to ) => {
		if ( to < 0 || to >= ids.length || from === to ) {
			return;
		}
		const next = [ ...ids ];
		next.splice( to, 0, next.splice( from, 1 )[ 0 ] );
		onChange( next );
	};

	return (
		<ol className="salemint-ps-picker__list">
			{ ids.map( ( id, index ) => (
				<li
					key={ id }
					className={
						'salemint-ps-picker__item' +
						( dragged === index ? ' is-dragging' : '' )
					}
					draggable
					onDragStart={ ( event ) => {
						setDragged( index );
						event.dataTransfer.effectAllowed = 'move';
					} }
					onDragOver={ ( event ) => event.preventDefault() }
					onDrop={ ( event ) => {
						event.preventDefault();
						if ( dragged !== null ) {
							move( dragged, index );
						}
						setDragged( null );
					} }
					onDragEnd={ () => setDragged( null ) }
				>
					<span className="salemint-ps-picker__name">
						{ names.get( id ) }
					</span>
					<Button
						size="small"
						icon="arrow-up-alt2"
						label={ sprintf(
							/* translators: %s: category name. */
							__(
								'Move %s up',
								'salemint-product-slider-blocks-for-woocommerce'
							),
							names.get( id )
						) }
						disabled={ index === 0 }
						accessibleWhenDisabled
						onClick={ () => move( index, index - 1 ) }
					/>
					<Button
						size="small"
						icon="arrow-down-alt2"
						label={ sprintf(
							/* translators: %s: category name. */
							__(
								'Move %s down',
								'salemint-product-slider-blocks-for-woocommerce'
							),
							names.get( id )
						) }
						disabled={ index === ids.length - 1 }
						accessibleWhenDisabled
						onClick={ () => move( index, index + 1 ) }
					/>
				</li>
			) ) }
		</ol>
	);
}

/**
 * @param {Object}                  props               Props.
 * @param {Object}                  props.config        Effective config.
 * @param {(attrs: Object) => void} props.setAttributes Setter.
 */
export default function TabControls( { config, setAttributes } ) {
	const terms = useCategories();
	const picked = config.tabsTerms || [];
	const handPicked = config.source === 'hand-picked';
	const allowed = useAllowedCategories(
		config.tabs && handPicked ? config.productIds || [] : null,
		terms
	);

	const toggle = ( key, label, help ) => (
		<ToggleControl
			__nextHasNoMarginBottom
			label={ label }
			help={ help }
			checked={ !! config[ key ] }
			onChange={ ( value ) => setAttributes( { [ key ]: value } ) }
		/>
	);

	const select = ( key, label, choices ) => (
		<SelectControl
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			label={ label }
			value={ config[ key ] }
			options={ choices }
			onChange={ ( value ) => setAttributes( { [ key ]: value } ) }
		/>
	);

	return (
		<>
			{ toggle(
				'tabs',
				__(
					'Filter tabs',
					'salemint-product-slider-blocks-for-woocommerce'
				),
				__(
					'A row of categories that switches the products shown.',
					'salemint-product-slider-blocks-for-woocommerce'
				)
			) }
			{ config.tabs && (
				<>
					<TermSelect
						taxonomy="product_cat"
						label={ __(
							'Tab categories',
							'salemint-product-slider-blocks-for-woocommerce'
						) }
						include={ allowed }
						value={ picked }
						onChange={ ( tabsTerms ) =>
							setAttributes( { tabsTerms } )
						}
					/>
					<TabOrder
						value={ picked }
						terms={ terms }
						onChange={ ( tabsTerms ) =>
							setAttributes( { tabsTerms } )
						}
					/>
					{ picked.length + ( config.tabsAll ? 1 : 0 ) < 2 && (
						<p>
							{ __(
								'Choose at least two tabs: two categories, or one category and the “All” tab.',
								'salemint-product-slider-blocks-for-woocommerce'
							) }
						</p>
					) }
					{ toggle(
						'tabsAll',
						__(
							'Show “All” tab',
							'salemint-product-slider-blocks-for-woocommerce'
						)
					) }
					{ config.tabsAll && (
						<TextControl
							__next40pxDefaultSize
							__nextHasNoMarginBottom
							label={ __(
								'“All” tab label',
								'salemint-product-slider-blocks-for-woocommerce'
							) }
							value={ config.tabsAllLabel }
							onChange={ ( tabsAllLabel ) =>
								setAttributes( { tabsAllLabel } )
							}
						/>
					) }
					{ select(
						'tabsStyle',
						__(
							'Tab style',
							'salemint-product-slider-blocks-for-woocommerce'
						),
						[
							{
								value: 'pills',
								label: __(
									'Pills',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
							{
								value: 'underline',
								label: __(
									'Underline',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
							{
								value: 'buttons',
								label: __(
									'Buttons',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
						]
					) }
					{ select(
						'tabsAlign',
						__(
							'Tab alignment',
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
								value: 'center',
								label: __(
									'Center',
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
						]
					) }
					{ select(
						'tabsMobile',
						__(
							'Tabs on mobile',
							'salemint-product-slider-blocks-for-woocommerce'
						),
						[
							{
								value: 'scroll',
								label: __(
									'Scrolling row',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
							{
								value: 'select',
								label: __(
									'Dropdown',
									'salemint-product-slider-blocks-for-woocommerce'
								),
							},
						]
					) }
					{ toggle(
						'tabsUrl',
						__(
							'Keep the tab in the page address',
							'salemint-product-slider-blocks-for-woocommerce'
						),
						__(
							'Shoppers can share the filtered view, and it stays after a refresh.',
							'salemint-product-slider-blocks-for-woocommerce'
						)
					) }
				</>
			) }
		</>
	);
}
