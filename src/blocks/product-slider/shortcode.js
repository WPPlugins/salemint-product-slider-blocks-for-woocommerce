/**
 * Build the [salemint_product_slider] shortcode for the current block
 * settings (spec 02 §2): only attributes that differ from their default,
 * under the shortcode names PHP publishes (Config::shortcode_names()). The
 * slider id is kept so the pasted shortcode renders the same markup.
 */
import { DEVICE_VALUES, settings } from './settings';

const same = ( a, b ) => JSON.stringify( a ) === JSON.stringify( b );

/**
 * Format one value as the shortcode parser and Config::from_shortcode()
 * read it back: lists comma-separated, booleans yes/no, objects (and lists
 * of them) as JSON, and characters
 * that would end the attribute or the shortcode as entities.
 *
 * @param {string|number|boolean|Array|Object} value Attribute value.
 * @return {string} Attribute value text.
 */
const format = ( value ) => {
	const isObject = ( item ) => typeof item === 'object' && item !== null;
	if ( Array.isArray( value ) && ! value.some( isObject ) ) {
		return value.join( ',' );
	}
	if ( typeof value === 'boolean' ) {
		return value ? 'yes' : 'no';
	}
	// The shortcode parser strips backslashes, which JSON needs.
	return (
		isObject( value )
			? JSON.stringify( value )
					.replace( /&/g, '&amp;' )
					.replace( /\\/g, '&#92;' )
			: String( value )
	)
		.replace( /"/g, '&quot;' )
		.replace( /\[/g, '&#91;' )
		.replace( /\]/g, '&#93;' );
};

/**
 * @param {Object} attributes Block attributes.
 * @param {Object} config     Effective config (resolveConfig()), for the
 *                            device values a shorthand must carry.
 * @param {Object} shortcode  `tag`, `names` and `devices` of the block's
 *                            shortcode.
 * @param {Object} defaults   Schema defaults of the block.
 * @return {string} Shortcode.
 */
export default function buildShortcode(
	attributes,
	config,
	shortcode = settings.shortcode,
	defaults = settings.defaults
) {
	const { tag, names, devices } = shortcode;
	const parts = [ tag ];
	const isSet = ( key ) => {
		const value = attributes[ key ];
		return ! (
			value === undefined ||
			value === null ||
			value === '' ||
			same( value, defaults[ key ] )
		);
	};

	// A single `columns="3"` would apply to every device (spec 02 §5), so
	// a desktop value is copied as the full `3,2,1` shorthand, and its
	// tablet and mobile attributes are then not copied on their own.
	const covered = new Set();
	Object.keys( devices ).forEach( ( key ) => {
		if ( isSet( key ) ) {
			devices[ key ].forEach( ( device ) => covered.add( device ) );
		}
	} );

	Object.keys( names ).forEach( ( key ) => {
		if ( covered.has( key ) ) {
			return;
		}
		// An emptied tablet or mobile value inherits: `columns_tablet=""`.
		if ( DEVICE_VALUES[ key ]?.inherits && attributes[ key ] === null ) {
			parts.push( `${ names[ key ] }=""` );
			return;
		}
		if ( ! isSet( key ) ) {
			return;
		}
		const value = devices[ key ]
			? [ key, ...devices[ key ] ].map( ( name ) => config[ name ] )
			: attributes[ key ];
		parts.push( `${ names[ key ] }="${ format( value ) }"` );
	} );

	return `[${ parts.join( ' ' ) }]`;
}
