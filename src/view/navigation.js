/**
 * Free navigation types (spec 09). Each is `{ mount( nav ), update( nav ),
 * destroy( nav ) }`, as registered with registerNavigation(). The carousel
 * calls update() whenever the position or the number of pages changes.
 */
import { format, listeners } from './utils';

// More pages than this and only a window of dots shows.
const MAX_DOTS = 10;
const WINDOW = 7;
// Room an arrow outside the products needs besides its own width.
const SIDE_GAP = 8;

export const arrows = {
	mount( nav ) {
		const buttons = Array.from(
			nav.root.querySelectorAll( '.salemint-ps__arrow' )
		);
		const events = listeners();

		// Outside arrows move back inside when the page has no room.
		const fit = () => {
			if (
				! buttons.length ||
				! nav.root.classList.contains(
					'salemint-ps--arrows-sides-outside'
				)
			) {
				return;
			}
			const need =
				parseFloat( window.getComputedStyle( buttons[ 0 ] ).width ) +
				SIDE_GAP;
			const box = nav.root.getBoundingClientRect();
			const space = document.documentElement.clientWidth;
			nav.root.classList.toggle(
				'is-tight',
				box.left < need || space - box.right < need
			);
		};

		events.on( window, 'resize', fit, { passive: true } );
		buttons.forEach( ( button ) => ( button.hidden = false ) );
		nav.arrows = { buttons, events, fit };
	},

	update( nav ) {
		const { buttons, fit } = nav.arrows;

		buttons.forEach( ( button ) => {
			const forward = button.classList.contains(
				'salemint-ps__arrow--next'
			);
			const off =
				nav.pages > 1 && ! ( forward ? nav.canNext : nav.canPrev );
			// A disabled button loses focus; hand it to the other arrow.
			const hadFocus =
				off && button === button.ownerDocument.activeElement;
			button.disabled = off;
			if ( off ) {
				button.setAttribute( 'aria-disabled', 'true' );
			} else {
				button.removeAttribute( 'aria-disabled' );
			}
			if ( hadFocus ) {
				buttons.find( ( other ) => other !== button )?.focus();
			}
		} );
		fit();
	},

	destroy( nav ) {
		const { buttons, events } = nav.arrows;

		events.off();
		nav.root.classList.remove( 'is-tight' );
		buttons.forEach( ( button ) => {
			button.hidden = true;
			button.disabled = false;
			button.removeAttribute( 'aria-disabled' );
		} );
	},
};

const createDot = ( label ) => {
	const dot = document.createElement( 'button' );
	dot.type = 'button';
	dot.className = 'salemint-ps__dot';
	dot.setAttribute( 'aria-label', label );
	return dot;
};

export const dots = {
	mount( nav ) {
		const list = nav.root.querySelector( '.salemint-ps__dots' );
		const events = listeners();

		if ( list ) {
			events.on( list, 'click', ( event ) => {
				const page = Array.from( list.children ).indexOf(
					event.target
				);
				if ( page > -1 ) {
					nav.goToPage( page );
				}
			} );
		}
		nav.dots = { list, events };
	},

	update( nav ) {
		const { list } = nav.dots;
		const { pages, page } = nav;
		if ( ! list ) {
			return;
		}

		if ( list.children.length !== pages ) {
			list.replaceChildren(
				...Array.from( { length: pages }, ( unused, i ) =>
					createDot( format( nav.i18n.goToPage, i + 1, pages ) )
				)
			);
		}

		// With many pages, a window of dots follows the current one; a small
		// dot at its edge means there are more that way.
		const size = pages > MAX_DOTS ? WINDOW : pages;
		const first = Math.max(
			0,
			Math.min( page - Math.floor( size / 2 ), pages - size )
		);
		const last = first + size - 1;

		Array.from( list.children ).forEach( ( dot, i ) => {
			dot.hidden = i < first || i > last;
			dot.classList.toggle(
				'is-small',
				( i === first && first > 0 ) ||
					( i === last && last < pages - 1 )
			);
			if ( i === page ) {
				dot.setAttribute( 'aria-current', 'true' );
			} else {
				dot.removeAttribute( 'aria-current' );
			}
		} );
	},

	destroy( nav ) {
		nav.dots.events.off();
		nav.dots.list?.replaceChildren();
	},
};
