/**
 * Category or tag multi-select (spec 04 §4.3), stored as term ids. Term
 * names come from the core REST API; ids of deleted terms are not shown
 * and drop out on the next change (the server ignores them anyway).
 */
import { FormTokenField } from '@wordpress/components';
import { store as coreStore } from '@wordpress/core-data';
import { useSelect } from '@wordpress/data';
import { decodeEntities } from '@wordpress/html-entities';

/**
 * Token label of a term: its name, with the parent's name when another
 * term has the same name ("Men › Hoodies").
 *
 * @param {Object}   term  Term record.
 * @param {Object[]} terms All terms.
 * @return {string} Label.
 */
export function termLabel( term, terms ) {
	const name = decodeEntities( term.name );
	const twin = terms.some(
		( other ) => other.id !== term.id && other.name === term.name
	);
	if ( ! twin || ! term.parent ) {
		return twin ? `${ name } (#${ term.id })` : name;
	}
	const parent = terms.find( ( other ) => other.id === term.parent );
	return parent ? `${ decodeEntities( parent.name ) } › ${ name }` : name;
}

/**
 * Every term of a taxonomy, from the core REST API.
 *
 * @param {string} taxonomy Taxonomy.
 * @return {?Object[]} Terms with `id`, `name` and `parent`; null while
 *                     loading.
 */
export const useTerms = ( taxonomy ) =>
	useSelect(
		( select ) =>
			select( coreStore ).getEntityRecords( 'taxonomy', taxonomy, {
				per_page: -1,
				hide_empty: false,
				context: 'view',
				_fields: 'id,name,parent',
			} ),
		[ taxonomy ]
	);

export default function TermSelect( {
	taxonomy,
	label,
	value = [],
	onChange,
	include,
} ) {
	const terms = useTerms( taxonomy );

	const list = terms || [];
	const byLabel = new Map(
		list.map( ( term ) => [ termLabel( term, list ), term.id ] )
	);
	const byId = new Map(
		list.map( ( term ) => [ term.id, termLabel( term, list ) ] )
	);

	return (
		<FormTokenField
			__next40pxDefaultSize
			__nextHasNoMarginBottom
			label={ label }
			value={ value
				.filter( ( id ) => byId.has( id ) )
				.map( ( id ) => byId.get( id ) ) }
			suggestions={ [ ...byLabel.keys() ].filter(
				( name ) => ! include || include.includes( byLabel.get( name ) )
			) }
			disabled={ ! terms }
			__experimentalExpandOnFocus
			__experimentalShowHowTo={ false }
			onChange={ ( tokens ) =>
				onChange(
					tokens
						.map( ( token ) =>
							byLabel.get(
								typeof token === 'string' ? token : token.value
							)
						)
						.filter( Boolean )
				)
			}
		/>
	);
}
