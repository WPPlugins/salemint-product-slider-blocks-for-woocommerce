/**
 * A picked list that can be reordered (drag, or the move buttons for
 * keyboard users) and removed from. Used by the product and category
 * pickers.
 */
import { Button } from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

/**
 * @param {Object}                  props                 Props.
 * @param {number[]}                props.value           Picked ids, in order.
 * @param {(ids: number[]) => void} props.onChange        Called with the new ids.
 * @param {boolean}                 [props.sortable]      Allow reordering.
 * @param {(id: number) => string}  props.titleOf         Name of an id.
 * @param {(id: number) => boolean} [props.isUnavailable] Marks removed items.
 * @return {Element} List.
 */
export default function SortableList( {
	value,
	onChange,
	sortable = true,
	titleOf,
	isUnavailable = () => false,
} ) {
	const [ dragIndex, setDragIndex ] = useState( null );

	const move = ( from, to ) => {
		if ( to < 0 || to >= value.length || from === to ) {
			return;
		}
		const next = [ ...value ];
		next.splice( to, 0, next.splice( from, 1 )[ 0 ] );
		onChange( next );
	};

	return (
		<ol className="salemint-ps-picker__list">
			{ value.map( ( id, index ) => {
				const title = titleOf( id );
				const unavailable = isUnavailable( id );
				return (
					<li
						key={ id }
						className={
							'salemint-ps-picker__item' +
							( unavailable ? ' is-unavailable' : '' ) +
							( dragIndex === index ? ' is-dragging' : '' )
						}
						draggable={ sortable }
						onDragStart={ ( event ) => {
							setDragIndex( index );
							event.dataTransfer.effectAllowed = 'move';
						} }
						onDragOver={ ( event ) => event.preventDefault() }
						onDrop={ ( event ) => {
							event.preventDefault();
							if ( dragIndex !== null ) {
								move( dragIndex, index );
							}
							setDragIndex( null );
						} }
						onDragEnd={ () => setDragIndex( null ) }
					>
						<span className="salemint-ps-picker__name">
							{ unavailable ? <s>{ title }</s> : title }
							{ unavailable && (
								<span className="salemint-ps-picker__status">
									{ __(
										'Not available',
										'salemint-product-slider-blocks-for-woocommerce'
									) }
								</span>
							) }
						</span>
						{ sortable && (
							<>
								<Button
									size="small"
									icon="arrow-up-alt2"
									label={ sprintf(
										/* translators: %s: item name. */
										__(
											'Move %s up',
											'salemint-product-slider-blocks-for-woocommerce'
										),
										title
									) }
									disabled={ index === 0 }
									accessibleWhenDisabled
									onClick={ () => move( index, index - 1 ) }
								/>
								<Button
									size="small"
									icon="arrow-down-alt2"
									label={ sprintf(
										/* translators: %s: item name. */
										__(
											'Move %s down',
											'salemint-product-slider-blocks-for-woocommerce'
										),
										title
									) }
									disabled={ index === value.length - 1 }
									accessibleWhenDisabled
									onClick={ () => move( index, index + 1 ) }
								/>
							</>
						) }
						<Button
							size="small"
							icon="no-alt"
							label={ sprintf(
								/* translators: %s: item name. */
								__(
									'Remove %s',
									'salemint-product-slider-blocks-for-woocommerce'
								),
								title
							) }
							onClick={ () =>
								onChange(
									value.filter( ( item ) => item !== id )
								)
							}
						/>
					</li>
				);
			} ) }
		</ol>
	);
}
