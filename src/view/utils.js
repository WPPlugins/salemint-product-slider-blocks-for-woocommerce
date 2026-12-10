/**
 * Small helpers shared by the view modules.
 */

export const reducedMotion = () =>
	window.matchMedia?.( '(prefers-reduced-motion: reduce)' ).matches;

export const emit = ( root, name, detail ) =>
	root.dispatchEvent(
		new CustomEvent( `salemint-ps:${ name }`, {
			bubbles: true,
			detail: { root, ...detail },
		} )
	);

export const format = ( template, ...values ) =>
	values.reduce(
		( text, value, i ) => text.replace( `%${ i + 1 }$s`, value ),
		template
	);

export const isRtl = ( el ) =>
	window.getComputedStyle( el ).direction === 'rtl';

// Start edge of a box, in "forward" coordinates for both directions.
export const startEdge = ( el, rtl ) => {
	const rect = el.getBoundingClientRect();
	return rtl ? -rect.right : rect.left;
};

// Middle of a box, in the same coordinates.
export const middle = ( el, rtl ) => {
	const rect = el.getBoundingClientRect();
	return ( ( rect.left + rect.right ) / 2 ) * ( rtl ? -1 : 1 );
};

/**
 * Add event listeners and remember how to remove them all.
 *
 * @return {Object} `on( target, type, listener, options )` and `off()`.
 */
export function listeners() {
	const removers = [];
	return {
		on( target, type, listener, options ) {
			target.addEventListener( type, listener, options );
			removers.push( () =>
				target.removeEventListener( type, listener, options )
			);
		},
		off() {
			removers.splice( 0 ).forEach( ( remove ) => remove() );
		},
	};
}
