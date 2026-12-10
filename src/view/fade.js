/**
 * Fade effect (spec 08): the engine stacks the slides and CSS crossfades
 * the one marked `data-active`.
 */

/**
 * @param {HTMLElement[]} slides Slides.
 * @param {number}        index  Visible slide; -1 for none.
 */
const mark = ( slides, index ) =>
	slides.forEach( ( slide, i ) =>
		slide.toggleAttribute( 'data-active', i === index )
	);

export default {
	mount: ( { slides } ) => mark( slides, 0 ),
	go: ( { slides }, index ) => mark( slides, index ),
	destroy: ( { slides } ) => mark( slides, -1 ),
};
