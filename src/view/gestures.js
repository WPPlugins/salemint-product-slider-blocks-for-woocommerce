/**
 * Mouse drag and mouse wheel (spec 08). Touch scrolling is native, except
 * in stacked mode where there is nothing to scroll.
 */
import { listeners } from './utils';

const CLICK_SLOP = 6;
const SWIPE = 40;
const WHEEL_MS = 400;

/**
 * @param {HTMLElement} root   Slider root.
 * @param {HTMLElement} track  Track element.
 * @param {Object}      engine `draggable`, `mouseWheel`, `stacked`, `rtl`,
 *                             `canMove()`, `canStep( forward )`,
 *                             `next()`, `prev()`, `stop()`,
 *                             `release( forward )`.
 * @return {() => void} Cleanup.
 */
export default function addGestures( root, track, engine ) {
	const { draggable, mouseWheel, stacked } = engine;
	const events = listeners();
	const moves = listeners();
	let dragging = false;
	let suppress = false;
	let x0 = 0;
	let left0 = 0;
	let last = -WHEEL_MS;

	const end = ( event ) => {
		moves.off();
		if ( ! dragging ) {
			return;
		}
		dragging = false;
		root.classList.remove( 'is-dragging' );

		// The click that follows a drag must not open a product.
		suppress = true;
		window.setTimeout( () => ( suppress = false ) );

		const dx = event.clientX - x0;
		const far = Math.abs( dx ) > SWIPE;
		const forward = engine.rtl() ? dx > 0 : dx < 0;
		if ( ! stacked ) {
			engine.release( far ? forward : null );
		} else if ( far && event.type === 'pointerup' ) {
			engine[ forward ? 'next' : 'prev' ]();
		}
	};

	const move = ( event ) => {
		const dx = event.clientX - x0;
		if ( ! dragging ) {
			if ( Math.abs( dx ) <= CLICK_SLOP ) {
				return;
			}
			dragging = true;
			root.classList.add( 'is-dragging' );
			engine.stop();
			track.style.scrollSnapType = 'none';
		}
		if ( ! stacked ) {
			track.scrollLeft = left0 - dx;
		}
	};

	events.on( track, 'pointerdown', ( event ) => {
		const mouse = event.pointerType === 'mouse';
		// A new touch or click takes over from a running animation.
		engine.stop();
		if (
			event.button !== 0 ||
			! engine.canMove() ||
			( mouse ? ! draggable : ! stacked )
		) {
			return;
		}
		x0 = event.clientX;
		left0 = track.scrollLeft;
		moves.on( window, 'pointermove', move );
		moves.on( window, 'pointerup', end );
		moves.on( window, 'pointercancel', end );
	} );

	if ( draggable ) {
		// Dragging a link or image would start the browser's own drag.
		events.on( track, 'dragstart', ( event ) => event.preventDefault() );
	}

	events.on(
		root,
		'click',
		( event ) => {
			if ( suppress ) {
				event.preventDefault();
				event.stopPropagation();
			}
		},
		true
	);

	// Only the opt-in wheel option needs a listener that can cancel page
	// scrolling. Horizontal scrolling stays native.
	if ( mouseWheel ) {
		events.on(
			track,
			'wheel',
			( event ) => {
				const forward = event.deltaY > 0;
				// At an end without looping, let the page scroll on.
				if (
					event.ctrlKey ||
					Math.abs( event.deltaY ) <= Math.abs( event.deltaX ) ||
					! engine.canStep( forward )
				) {
					return;
				}
				event.preventDefault();
				if ( event.timeStamp - last >= WHEEL_MS ) {
					last = event.timeStamp;
					engine[ forward ? 'next' : 'prev' ]();
				}
			},
			{ passive: false }
		);
	}

	return () => {
		moves.off();
		events.off();
		root.classList.remove( 'is-dragging' );
	};
}
