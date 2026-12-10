/**
 * Carousel autoplay (spec 08). The button holds the customer's choice;
 * "holds" (hover, keyboard focus, hidden tab, off-screen, interaction)
 * suspend it for a while without changing that choice.
 */
import { emit, listeners, reducedMotion } from './utils';

/**
 * @param {HTMLElement} root    Slider root.
 * @param {HTMLElement} button  Pause/play button.
 * @param {Object}      options `delay`, `pauseOnHover`, `i18n`, `live`,
 *                              `tick` (advance; false when it can't) and
 *                              `restart` (leave the end before playing).
 * @return {Object} Controller.
 */
export default function createAutoplay( root, button, options ) {
	const { delay, pauseOnHover, i18n, live, tick, restart } = options;
	const label = button.querySelector( '.salemint-ps__toggle-label' );
	const holds = new Set();
	const events = listeners();
	let enabled = ! reducedMotion();
	let available = false;
	let running = false;
	let timer = 0;

	const schedule = () => {
		timer = window.setTimeout(
			() => {
				if ( tick() === false ) {
					setEnabled( false );
				} else {
					schedule();
				}
			},
			Number( delay ) || 4000
		);
	};

	const update = () => {
		const run = available && enabled && ! holds.size;
		if ( run === running ) {
			return;
		}
		running = run;
		window.clearTimeout( timer );
		if ( running ) {
			schedule();
		}
		live?.setAttribute( 'aria-live', running ? 'off' : 'polite' );
		emit( root, 'autoplay', { playing: running } );
	};

	const render = () => {
		root.classList.toggle( 'is-paused', ! enabled );
		button.setAttribute( 'aria-pressed', String( ! enabled ) );
		if ( label ) {
			label.textContent = enabled ? i18n.pause : i18n.play;
		}
	};

	function setEnabled( value ) {
		if ( value && ! enabled ) {
			restart();
		}
		enabled = value;
		render();
		update();
	}

	const hold = ( name, on ) => {
		holds[ on ? 'add' : 'delete' ]( name );
		update();
	};

	events.on( button, 'click', () => setEnabled( ! enabled ) );
	// The slide with the Quick View opener stays put while the modal is open.
	events.on( root, 'salemint-ps:quick-view', ( { detail } ) => {
		hold( 'modal', detail.open );
	} );
	events.on( root, 'pointerenter', ( event ) => {
		if ( pauseOnHover && event.pointerType !== 'touch' ) {
			hold( 'hover', true );
		}
	} );
	events.on( root, 'pointerleave', () => {
		hold( 'hover', false );
		hold( 'interaction', false );
	} );
	events.on( root, 'pointerdown', ( event ) => {
		if ( ! button.contains( event.target ) ) {
			hold( 'interaction', true );
		}
	} );
	// Keyboard focus only: a mouse click is covered by the holds above. The
	// button itself is excluded, so Play works from the keyboard.
	events.on( root, 'focusin', ( { target } ) =>
		hold( 'focus', target !== button && target.matches( ':focus-visible' ) )
	);
	events.on( root, 'focusout', ( { relatedTarget } ) => {
		if ( ! root.contains( relatedTarget ) ) {
			hold( 'focus', false );
			hold( 'interaction', false );
		}
	} );
	events.on( document, 'visibilitychange', () =>
		hold( 'hidden', document.hidden )
	);

	if ( document.hidden ) {
		holds.add( 'hidden' );
	}
	// A filter tab restarts autoplay under a pointer or focus that is
	// already on the slider, so no event will say so.
	if (
		pauseOnHover &&
		root.matches( ':hover' ) &&
		window.matchMedia?.( '(hover: hover)' ).matches
	) {
		holds.add( 'hover' );
	}
	const focused = root.ownerDocument.activeElement;
	if (
		focused !== button &&
		root.contains( focused ) &&
		focused.matches( ':focus-visible' )
	) {
		holds.add( 'focus' );
	}

	let observer = null;
	if ( window.IntersectionObserver ) {
		holds.add( 'offscreen' );
		observer = new window.IntersectionObserver( ( entries ) =>
			hold( 'offscreen', ! entries[ entries.length - 1 ].isIntersecting )
		);
		observer.observe( root );
	}

	render();

	return {
		play: () => setEnabled( true ),
		pause: () => setEnabled( false ),
		interact: () => hold( 'interaction', true ),
		// Off when every product is already visible.
		setAvailable( value ) {
			available = value;
			button.hidden = ! value;
			update();
		},
		destroy() {
			window.clearTimeout( timer );
			observer?.disconnect();
			events.off();
			root.classList.remove( 'is-paused' );
			live?.setAttribute( 'aria-live', 'polite' );
			button.hidden = true;
		},
	};
}
