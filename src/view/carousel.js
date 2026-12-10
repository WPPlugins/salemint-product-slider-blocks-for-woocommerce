/**
 * Carousel engine (specs 03 and 08). The "slide" effect moves a scroll-snap
 * track; every other registered effect stacks the slides and shows one. The
 * navigation types in the context (spec 09) follow its position.
 */
import createAutoplay from './autoplay';
import addGestures from './gestures';
import {
	emit,
	format,
	isRtl,
	listeners,
	middle,
	reducedMotion,
	startEdge,
} from './utils';

const mod = ( value, n ) => ( ( value % n ) + n ) % n;
const easeOut = ( t ) => 1 - ( 1 - t ) ** 3;

/**
 * @param {HTMLElement} root               Slider root.
 * @param {HTMLElement} track              Track element.
 * @param {Object}      context            Behavior options from the Renderer.
 * @param {Object}      options            Options.
 * @param {Object}      options.state      Store state, for strings.
 * @param {Map}         options.effects    Effect registry.
 * @param {Map}         options.navigation Navigation registry.
 * @return {Object} Instance.
 */
export default function createCarousel( root, track, context, options ) {
	const { state, effects, navigation } = options;
	const originals = Array.from( track.children );
	const total = originals.length;
	const live = root.querySelector( '.salemint-ps__live' );
	const button = root.querySelector( '.salemint-ps__toggle' );
	const events = listeners();
	const rtl = () => isRtl( root );

	const loop = context.loop || 'rewind';
	const center = !! context.centerMode;
	const effect =
		context.effect && context.effect !== 'slide'
			? effects.get( context.effect )
			: null;
	const stacked = !! effect;
	const speed = reducedMotion() ? 0 : Number( context.speed ?? 400 );
	const fx = { root, track, slides: originals, speed, context };

	if ( ! effect && context.effect && context.effect !== 'slide' ) {
		window.console?.warn( `Unknown slider effect: ${ context.effect }` );
	}

	let slides = originals;
	let clones = [];
	let before = 0; // Clones in front of the first product.
	let index = 0;
	let count = 1;
	let width = 0;
	let wanted = null; // Slide (position in `slides`) being moved to.
	let frame = 0;
	let timer = 0;
	let silent = false; // Don't announce autoplay or resize changes.
	let peek = false; // Part of the next card shows (spec 10).
	let autoplay = null;
	let navs = []; // Mounted navigation types: `{ impl, nav }`.

	// Visible count comes from CSS, so breakpoints live in one place.
	const cssNumber = ( name ) =>
		parseFloat(
			window.getComputedStyle( track ).getPropertyValue( name )
		) || 0;
	const visible = () => {
		const cols = cssNumber( '--salemint-ps-columns' );
		return Math.max( 1, Math.min( total, Math.floor( cols ) || 1 ) );
	};
	const canMove = () => total > count;
	const step = () =>
		Math.min( Number( context.slidesToScroll ) || count, count );
	const infinite = () => loop === 'infinite' && canMove();
	// Last product a move can aim at.
	const lastIndex = () => ( center || stacked ? total - 1 : total - count );

	/*
	 * Scroll positions count forward from the start in both directions:
	 * `scrollLeft` is negative in right-to-left tracks.
	 */
	const pos = () => Math.abs( track.scrollLeft );
	const setPos = ( value ) => ( track.scrollLeft = rtl() ? -value : value );
	const maxPos = () => track.scrollWidth - track.clientWidth;
	const offset = ( slide ) =>
		center
			? middle( slide, rtl() ) - middle( track, rtl() )
			: startEdge( slide, rtl() ) - startEdge( track, rtl() );
	const positionOf = ( i ) => {
		// With a peek, the last move goes to the very end of the track, past
		// the start of the card it aims at.
		if ( peek && ! center && ! infinite() && i >= total - count ) {
			return maxPos();
		}
		return Math.max(
			0,
			Math.min( maxPos(), pos() + offset( slides[ i ] ) )
		);
	};

	const nearest = () => {
		// At either end several slides share a position; keep the one asked for.
		if ( wanted !== null && Math.abs( positionOf( wanted ) - pos() ) < 2 ) {
			return wanted;
		}
		let best = 0;
		let distance = Infinity;
		slides.forEach( ( slide, i ) => {
			const d = Math.abs( positionOf( i ) - pos() );
			if ( d < distance - 1 ) {
				best = i;
				distance = d;
			}
		} );
		return best;
	};

	const stop = () => {
		window.cancelAnimationFrame( frame );
		frame = 0;
		wanted = null;
		track.style.scrollSnapType = '';
	};

	/*
	 * Infinite loop: move by one full set of products. The clones make both
	 * places look the same, so nothing visibly jumps.
	 */
	const shift = ( sets ) => {
		const stride =
			startEdge( slides[ before + total ], rtl() ) -
			startEdge( slides[ before ], rtl() );
		setPos( pos() + sets * stride );
		if ( wanted !== null ) {
			wanted += sets * total;
		}
	};

	const atStart = ( at ) => ! infinite() && at <= 2;
	const atEnd = ( at ) => ! infinite() && at >= maxPos() - 2;
	const current = () => ( wanted === null ? pos() : positionOf( wanted ) );

	const canStep = ( forward ) => {
		if ( ! canMove() ) {
			return false;
		}
		if ( loop !== 'none' ) {
			return true;
		}
		if ( stacked ) {
			return forward ? index < total - 1 : index > 0;
		}
		return forward ? ! atEnd( current() ) : ! atStart( current() );
	};

	// Slides whose middle is inside the track can be reached with Tab.
	const setInert = () => {
		const box = track.getBoundingClientRect();
		originals.forEach( ( slide, i ) => {
			const rect = slide.getBoundingClientRect();
			const mid = ( rect.left + rect.right ) / 2;
			slide.inert =
				canMove() &&
				( stacked ? i !== index : mid < box.left || mid > box.right );
		} );
	};

	const setHeight = () => {
		if ( ! context.adaptiveHeight ) {
			return;
		}
		const heights = slides
			.filter( ( slide, i ) => {
				if ( stacked ) {
					return i === index;
				}
				const box = track.getBoundingClientRect();
				const rect = slide.getBoundingClientRect();
				return rect.right > box.left + 1 && rect.left < box.right - 1;
			} )
			.map( ( slide ) => slide.offsetHeight );
		const height = Math.max( 0, ...heights );
		track.style.height = height ? `${ height }px` : '';
	};

	// A page is one screen of products; the last one ends with the last.
	const pages = () => Math.ceil( total / count );
	const pageOf = ( i ) =>
		! infinite() && i >= lastIndex()
			? pages() - 1
			: Math.min( pages() - 1, Math.floor( i / count ) );

	const updateNavigation = () =>
		navs.forEach( ( { impl, nav } ) => impl.update?.( nav ) );

	const update = ( to ) => {
		const previous = index;
		index = to;
		setInert();
		updateNavigation();
		setHeight();

		if ( previous === index ) {
			return;
		}
		const first = Math.max(
			0,
			center ? index - Math.floor( ( count - 1 ) / 2 ) : index
		);
		if ( live && ! silent ) {
			live.textContent = format(
				context.showing || state.i18n.showing,
				first + 1,
				Math.min( first + count, total ),
				total
			);
		}
		emit( root, 'change', {
			index,
			page: pageOf( index ),
			previous,
		} );
	};

	// Read the position after any scrolling stops.
	const sync = () => {
		if ( stacked || frame || ! track.clientWidth ) {
			return;
		}
		if ( root.classList.contains( 'is-dragging' ) ) {
			return;
		}
		let at = nearest();
		if ( infinite() && ( at < before || at >= before + total ) ) {
			const sets = at < before ? 1 : -1;
			shift( sets );
			at += sets * total;
		}
		wanted = null;
		update( mod( at - before, total ) );
	};

	const animate = ( to ) => {
		window.cancelAnimationFrame( frame );
		const from = pos();
		const done = () => {
			frame = 0;
			track.style.scrollSnapType = '';
			sync();
		};
		if ( ! speed || Math.abs( to - from ) < 1 ) {
			setPos( to );
			done();
			return;
		}
		// Native smooth scroll takes no duration. Snapping would fight it.
		track.style.scrollSnapType = 'none';
		let begin = null;
		const tick = ( now ) => {
			begin ??= now;
			const t = Math.min( 1, ( now - begin ) / speed );
			setPos( from + ( to - from ) * easeOut( t ) );
			if ( t < 1 ) {
				frame = window.requestAnimationFrame( tick );
			} else {
				done();
			}
		};
		frame = window.requestAnimationFrame( tick );
	};

	const scrollToSlide = ( i ) => {
		wanted = i;
		animate( positionOf( i ) );
	};

	const show = ( to ) => {
		effect.go( fx, to, index );
		update( to );
	};

	const goTo = ( target ) => {
		if ( ! canMove() ) {
			return;
		}
		const to = Math.max( 0, Math.min( Number( target ) || 0, total - 1 ) );
		if ( stacked ) {
			show( to );
		} else {
			scrollToSlide( before + Math.min( to, lastIndex() ) );
		}
	};

	const move = ( direction ) => {
		const forward = direction > 0;
		if ( ! canStep( forward ) ) {
			return false;
		}

		if ( stacked ) {
			show( mod( index + direction, total ) );
			return true;
		}

		let from = wanted ?? nearest();

		if ( infinite() ) {
			if ( from - before >= total || from < before ) {
				const sets = from < before ? 1 : -1;
				shift( sets );
				from += sets * total;
			}
			let to = from - before + direction * step();
			// The page after the last one starts with the first product.
			if ( forward ) {
				to = Math.min( to, total );
			}
			scrollToSlide( before + to );
			return true;
		}

		const here = current();
		if ( forward ? atEnd( here ) : atStart( here ) ) {
			goTo( forward ? 0 : total - 1 );
			return true;
		}
		let to = Math.max(
			0,
			Math.min( from + direction * step(), lastIndex() )
		);
		// Center mode: skip slides that can't move the track any further.
		while (
			to > 0 &&
			to < lastIndex() &&
			Math.abs( positionOf( to ) - here ) < 2
		) {
			to += direction;
		}
		scrollToSlide( to );
		return true;
	};

	const goToPage = ( page ) => {
		if ( ! canMove() ) {
			return;
		}
		silent = false;
		const to = Math.max( 0, Math.min( page, pages() - 1 ) ) * count;
		if ( stacked ) {
			show( Math.min( to, total - 1 ) );
		} else if ( infinite() ) {
			// A seamless loop can start a page on any product.
			scrollToSlide( before + to );
		} else {
			scrollToSlide( Math.min( to, lastIndex() ) );
		}
	};

	const next = () => {
		silent = false;
		move( 1 );
	};
	const prev = () => {
		silent = false;
		move( -1 );
	};

	// Where a mouse drag ends up; `forward` is null for a short drag.
	const release = ( forward ) => {
		silent = false;
		if ( context.freeMode ) {
			track.style.scrollSnapType = '';
			sync();
			return;
		}
		// Only now is the current slide needed.
		let to = nearest();
		if ( forward !== null ) {
			const here = pos();
			const ahead = slides
				.map( ( slide, i ) => i )
				.filter( ( i ) =>
					forward
						? positionOf( i ) > here + 2
						: positionOf( i ) < here - 2
				);
			if ( ahead.length ) {
				to = forward ? ahead[ 0 ] : ahead[ ahead.length - 1 ];
			}
		}
		scrollToSlide( to );
	};

	const copy = ( slide ) => {
		const clone = slide.cloneNode( true );
		clone.setAttribute( 'aria-hidden', 'true' );
		clone.inert = true;
		clone.classList.add( 'is-clone' );
		clone.removeAttribute( 'id' );
		clone
			.querySelectorAll( '[id]' )
			.forEach( ( el ) => el.removeAttribute( 'id' ) );
		return clone;
	};

	const removeClones = () => {
		clones.forEach( ( clone ) => clone.remove() );
		clones = [];
		before = 0;
		slides = originals;
	};

	const addClones = () => {
		removeClones();
		if ( stacked || ! infinite() ) {
			return;
		}
		before = Math.min( total, count + ( center || peek ? 1 : 0 ) );
		const start = originals.slice( -before ).map( copy );
		const end = originals.slice( 0, before ).map( copy );
		track.prepend( ...start );
		track.append( ...end );
		clones = [ ...start, ...end ];
		slides = [ ...start, ...originals, ...end ];
	};

	// First run, breakpoint changes and a hidden tab becoming visible.
	const layout = () => {
		width = track.clientWidth;
		if ( ! width ) {
			return;
		}
		stop();
		count = visible();
		peek = cssNumber( '--salemint-ps-peek-size' ) > 0;
		root.dataset.pages = String( pages() );
		silent = true;
		const keep = canMove() ? Math.min( index, lastIndex() ) : 0;
		if ( stacked ) {
			show( keep );
		} else {
			addClones();
			wanted = before + keep;
			setPos( positionOf( wanted ) );
			sync();
		}
		silent = false;
		// The number of pages may have changed without the index.
		updateNavigation();
		autoplay?.setAvailable( canMove() );
	};

	const onScroll = () => {
		window.clearTimeout( timer );
		timer = window.setTimeout( sync, 120 );
	};

	const onKey = ( event ) => {
		const forward = rtl() ? 'ArrowLeft' : 'ArrowRight';
		const back = rtl() ? 'ArrowRight' : 'ArrowLeft';
		const actions = {
			[ forward ]: next,
			[ back ]: prev,
			Home: () => goTo( 0 ),
			End: () => goTo( total - 1 ),
		};
		if (
			actions[ event.key ] &&
			! event.target.matches( 'input,select,textarea' )
		) {
			event.preventDefault();
			silent = false;
			autoplay?.interact();
			actions[ event.key ]();
		}
	};

	if ( stacked ) {
		root.classList.add( 'is-stacked' );
		root.style.setProperty( '--salemint-ps-speed', `${ speed }ms` );
		effect.mount?.( fx );
	}

	events.on(
		track,
		'onscrollend' in window ? 'scrollend' : 'scroll',
		onScroll,
		{ passive: true }
	);
	// A swipe or drag after autoplay is the customer's own change.
	events.on( track, 'pointerdown', () => ( silent = false ), {
		passive: true,
	} );
	// A sideways trackpad swipe takes over from a running animation.
	events.on(
		track,
		'wheel',
		( event ) => {
			if ( Math.abs( event.deltaX ) > Math.abs( event.deltaY ) ) {
				silent = false;
				autoplay?.interact();
				stop();
			}
		},
		{ passive: true }
	);
	events.on( root, 'keydown', onKey );

	const removeGestures = addGestures( root, track, {
		draggable: !! context.draggable,
		mouseWheel: !! context.mouseWheel,
		stacked,
		rtl,
		canMove,
		canStep,
		next,
		prev,
		stop,
		release,
	} );

	if ( context.autoplay && button ) {
		autoplay = createAutoplay( root, button, {
			delay: context.autoplayDelay,
			pauseOnHover: context.pauseOnHover,
			i18n: state.i18n,
			live,
			tick: () => {
				silent = true;
				return move( 1 );
			},
			restart: () => {
				if ( loop === 'none' && ! canStep( true ) ) {
					goTo( 0 );
				}
			},
		} );
	}

	// One object per type, so each can keep its own state on it.
	const createNav = () => ( {
		root,
		context,
		i18n: state.i18n,
		total,
		get index() {
			return index;
		},
		get page() {
			return pageOf( index );
		},
		get pages() {
			return pages();
		},
		get canPrev() {
			return canStep( false );
		},
		get canNext() {
			return canStep( true );
		},
		next,
		prev,
		goTo( target ) {
			silent = false;
			goTo( target );
		},
		goToPage,
	} );

	// Count the columns first: mount() may read the number of pages.
	count = visible();
	( context.navigation || [] ).forEach( ( id ) => {
		const impl = navigation.get( id );
		if ( impl ) {
			const nav = createNav();
			impl.mount?.( nav );
			navs.push( { impl, nav } );
		}
	} );
	layout();
	// Transitions start after the first state, or every slide would be seen
	// fading out on page load.
	let intro = 0;
	if ( stacked ) {
		intro = window.requestAnimationFrame( () => {
			intro = window.requestAnimationFrame( () =>
				root.classList.add( 'is-animated' )
			);
		} );
	}

	const resize = new window.ResizeObserver( () => {
		if ( track.clientWidth !== width ) {
			layout();
		}
	} );
	resize.observe( track );

	// Images and fonts change card heights after the first measurement.
	let heights = null;
	if ( context.adaptiveHeight ) {
		heights = new window.ResizeObserver( setHeight );
		originals.forEach( ( slide ) => heights.observe( slide ) );
	}

	return {
		get index() {
			return index;
		},
		next,
		prev,
		goTo: ( target ) => {
			silent = false;
			goTo( target );
		},
		play: () => autoplay?.play(),
		pause: () => autoplay?.pause(),
		destroy() {
			window.clearTimeout( timer );
			stop();
			resize.disconnect();
			heights?.disconnect();
			removeGestures();
			events.off();
			autoplay?.destroy();
			removeClones();
			if ( stacked ) {
				window.cancelAnimationFrame( intro );
				effect.destroy?.( fx );
				root.classList.remove( 'is-stacked', 'is-animated' );
				root.style.removeProperty( '--salemint-ps-speed' );
			}
			track.style.height = '';
			originals.forEach( ( slide ) => ( slide.inert = false ) );
			navs.forEach( ( { impl, nav } ) => impl.destroy?.( nav ) );
			navs = [];
		},
	};
}
