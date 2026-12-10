/**
 * A row of thumbnail buttons, one per registry item, with one selected.
 * Used by the layout and card style pickers.
 */

/**
 * The options of one group.
 *
 * @param {Object}                 props           Props.
 * @param {Object[]}               props.items     Registry items.
 * @param {string|undefined}       props.value     Selected id, if any.
 * @param {(id: string) => void}   props.onChange  Called with an id.
 * @param {(id: string) => Object} props.thumbnail Renders an item's thumbnail.
 * @return {Element[]} Buttons.
 */
const options = ( { items, value, onChange, thumbnail } ) =>
	items.map( ( item ) => (
		<button
			key={ item.id }
			type="button"
			className="salemint-ps-picker-options__option"
			aria-pressed={ value === undefined ? undefined : value === item.id }
			onClick={ () => onChange( item.id ) }
		>
			{ thumbnail( item.id ) }
			<span>{ item.label }</span>
			{ item.badge && (
				<span className="salemint-ps-picker-options__badge">
					{ item.badge }
				</span>
			) }
		</button>
	) );

/**
 * Items with a `badge` (e.g. Pro items) show it on their option. With
 * `groups`, items are grouped by badge under headings, items without one
 * first under the `groups` label.
 *
 * @param {Object}                 props           Props.
 * @param {string}                 props.label     Accessible name.
 * @param {Object[]}               props.items     Registry items.
 * @param {string|undefined}       props.value     Selected id, if any.
 * @param {(id: string) => void}   props.onChange  Called with an id.
 * @param {(id: string) => Object} props.thumbnail Renders an item's thumbnail.
 * @param {string}                 [props.groups]  Heading of the items
 *                                                 without a badge; no
 *                                                 grouping when omitted.
 * @return {Element} Picker.
 */
export default function OptionPicker( {
	label,
	items,
	value,
	onChange,
	thumbnail,
	groups,
} ) {
	const badges = [ ...new Set( items.map( ( item ) => item.badge || '' ) ) ];
	const props = { value, onChange, thumbnail };

	if ( ! groups || badges.length < 2 ) {
		return (
			<div
				className="salemint-ps-picker-options"
				role="group"
				aria-label={ label }
			>
				{ options( { items, ...props } ) }
			</div>
		);
	}

	// Items without a badge first.
	badges.sort( ( a, b ) => ( a === '' ? -1 : Number( b === '' ) ) );

	return (
		<div role="group" aria-label={ label }>
			{ badges.map( ( badge ) => (
				<div
					key={ badge }
					className="salemint-ps-picker-options__group"
					role="group"
					aria-label={ badge || groups }
				>
					<p
						className="salemint-ps-picker-options__heading"
						aria-hidden="true"
					>
						{ badge || groups }
					</p>
					<div className="salemint-ps-picker-options">
						{ options( {
							items: items.filter(
								( item ) => ( item.badge || '' ) === badge
							),
							...props,
						} ) }
					</div>
				</div>
			) ) }
		</div>
	);
}
