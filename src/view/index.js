/**
 * Front-end slider engine (spec 00 "Front-end runtime", specs 03 and 08).
 *
 * Every layout already works without JS: the carousel and the ticker are
 * CSS scroll-snap rows and grid page links are real URLs. This module adds
 * the carousel engine (carousel.js); the ticker's continuous loop and pause
 * button; AJAX page changes for paginated grids; category filter tabs
 * (tabs.js); AJAX add to cart; and the public JS API. Arrows and dots are
 * navigation types (navigation.js).
 */
import { store, getElement } from '@wordpress/interactivity';

import initAddToCart from './add-to-cart';
import createCarousel from './carousel';
import fade from './fade';
import { arrows, dots } from './navigation';
import initQuickView from './quick-view';
import initTabs, { setTabParam } from './tabs';
import {
	emit,
	format,
	isRtl,
	listeners,
	reducedMotion,
	startEdge,
} from './utils';

const ROOT = '.salemint-ps';
const instances = new WeakMap();
// Sliders waiting to come near the viewport before they start (spec 14).
const waiting = new WeakSet();
const NEAR = '200px';
let nearby = null;
const registries = {
	effects: new Map(),
	navigation: new Map(),
	pagination: new Map(),
};

// The server sends the state with the page. Values passed to store() would
// overwrite it, so the defaults only fill gaps.
const { state } = store( 'salemint/product-slider' );
state.restUrl ??= '';
state.i18n = {
	showing: 'Showing products %1$s to %2$s of %3$s',
	page: 'Page %1$s of %2$s',
	loadError: 'Couldn’t load products.',
	retry: 'Try again',
	goToPage: 'Go to page %1$s of %2$s',
	pause: 'Pause',
	play: 'Play',
	added: 'Added',
	viewCart: 'View cart',
	quickView: 'Quick view',
	quickViewError: 'Couldn’t load this product.',
	viewProduct: 'View product',
	addedToCart: 'Added to cart',
	addError: 'Couldn’t add this product to your cart.',
	...state.i18n,
};

/**
 * Per-instance context printed by the Renderer in `data-wp-context`. Read
 * from the attribute so `mount()` also works for HTML injected later.
 *
 * @param {HTMLElement} root Slider root.
 * @return {Object} Context.
 */
const readContext = ( root ) => {
	try {
		return JSON.parse( root.dataset.wpContext || '{}' ) || {};
	} catch {
		return {};
	}
};

/**
 * Ticker (spec 03): the row moves continuously at `speed` px/s. The cards
 * are repeated as `aria-hidden`, `inert` copies until the track is at
 * least two viewport widths, and a CSS animation shifts it by exactly one
 * set of cards per loop, so the loop point has no gap. With reduced motion
 * it stays a static scroll-snap row.
 *
 * @param {HTMLElement} root    Slider root.
 * @param {HTMLElement} track   Track element.
 * @param {Object}      context Instance context: `speed`, `direction`.
 * @return {Object} Instance.
 */
function createTicker( root, track, context ) {
	const originals = Array.from( track.children );

	if ( reducedMotion() || ! originals.length ) {
		return {};
	}

	const viewport = track.parentElement;
	const button = root.querySelector( '.salemint-ps__toggle' );
	const label = button?.querySelector( '.salemint-ps__toggle-label' );
	const speed = Math.max( 10, Number( context.speed ) || 40 );
	let clones = [];
	let playing = true;
	let width = 0;
	// Distance and time of one loop.
	let loop = 0;
	const events = listeners();

	const addSet = () =>
		originals.forEach( ( slide ) => {
			const clone = slide.cloneNode( true );
			clone.setAttribute( 'aria-hidden', 'true' );
			clone.inert = true;
			clone.classList.add( 'is-clone' );
			track.appendChild( clone );
			clones.push( clone );
		} );

	const build = () => {
		clones.forEach( ( clone ) => clone.remove() );
		clones = [];
		width = viewport.clientWidth;

		addSet();
		const rtl = isRtl( root );
		// One set of cards plus one gap: the distance that loops seamlessly.
		const shift = Math.abs(
			startEdge( clones[ 0 ], rtl ) - startEdge( originals[ 0 ], rtl )
		);
		loop = shift;
		if ( ! shift ) {
			return;
		}
		const sets = Math.max( 2, Math.ceil( ( 2 * width ) / shift ) );
		for ( let i = 2; i < sets; i++ ) {
			addSet();
		}

		root.style.setProperty(
			'--salemint-ps-ticker-shift',
			`${ rtl ? shift : -shift }px`
		);
		root.style.setProperty(
			'--salemint-ps-ticker-duration',
			`${ shift / speed }s`
		);
	};

	const setPlaying = ( value ) => {
		if ( playing === value ) {
			return;
		}
		playing = value;
		root.classList.toggle( 'is-paused', ! playing );
		button?.setAttribute( 'aria-pressed', String( ! playing ) );
		if ( label ) {
			label.textContent = playing ? state.i18n.pause : state.i18n.play;
		}
		emit( root, 'autoplay', { playing } );
	};

	const toggle = () => setPlaying( ! playing );

	// Keyboard focus pauses the row (CSS) and may land on a card that has
	// scrolled out. Move the animation to that card, so focus is visible.
	const reveal = ( { target } ) => {
		const slide = target.closest( '.salemint-ps__slide' );
		const animation = track.getAnimations?.()[ 0 ];
		if (
			! slide ||
			! animation ||
			! loop ||
			! target.matches( ':focus-visible' )
		) {
			return;
		}
		const rtl = isRtl( root );
		const offset = Math.abs(
			startEdge( slide, rtl ) - startEdge( originals[ 0 ], rtl )
		);
		const at = ( offset % loop ) / loop;
		animation.currentTime =
			( context.direction === 'right' ? 1 - at : at ) *
			( loop / speed ) *
			1000;
		// The browser may also have scrolled the clipped row to the card.
		window.requestAnimationFrame( () => ( viewport.scrollLeft = 0 ) );
	};
	const settle = ( { relatedTarget } ) => {
		if ( ! viewport.contains( relatedTarget ) ) {
			viewport.scrollLeft = 0;
		}
	};

	const resize = new window.ResizeObserver( () => {
		if ( viewport.clientWidth !== width ) {
			build();
		}
	} );

	// Slide widths change in ticking mode, so measure after switching.
	root.classList.add( 'is-ticking' );
	root.classList.toggle( 'is-reverse', context.direction === 'right' );
	build();
	resize.observe( viewport );
	events.on( viewport, 'focusin', reveal );
	events.on( viewport, 'focusout', settle );

	if ( button ) {
		button.hidden = false;
		button.setAttribute( 'aria-pressed', 'false' );
		button.addEventListener( 'click', toggle );
	}

	return {
		play: () => setPlaying( true ),
		pause: () => setPlaying( false ),
		destroy() {
			resize.disconnect();
			events.off();
			clones.forEach( ( clone ) => clone.remove() );
			root.classList.remove( 'is-ticking', 'is-reverse', 'is-paused' );
			root.style.removeProperty( '--salemint-ps-ticker-shift' );
			root.style.removeProperty( '--salemint-ps-ticker-duration' );
			if ( button ) {
				button.hidden = true;
				button.removeEventListener( 'click', toggle );
			}
		},
	};
}

/**
 * Start the engine and pagination of a slider's current cards.
 *
 * @param {HTMLElement} root     Slider root.
 * @param {Object}      instance Public instance.
 * @return {Object} `engine`, and `cleanup` of the pagination.
 */
function start( root, instance ) {
	const context = readContext( root );
	const track = root.querySelector( '.salemint-ps__track' );
	let engine = {};

	if ( track?.classList.contains( 'salemint-ps__track--ticker' ) ) {
		engine = createTicker( root, track, context );
	} else if ( track?.children.length ) {
		// An empty filter tab has no slides to move.
		engine = createCarousel( root, track, context, {
			state,
			effects: registries.effects,
			navigation: registries.navigation,
		} );
	}

	// Pagination types: `{ mount( root, { context, instance, state } ) }`,
	// where mount may return a cleanup function (spec 00 "JS API").
	const pagination =
		context.pagination && registries.pagination.get( context.pagination );
	const cleanup = pagination?.mount?.( root, { context, instance, state } );

	return { engine, cleanup };
}

/**
 * Build a slider instance for a root element.
 *
 * @param {HTMLElement} root Slider root (`.salemint-ps`).
 * @return {Object} Instance.
 */
function createInstance( root ) {
	let parts = { engine: {} };
	let removeTabs = null;
	const instance = {
		root,
		get index() {
			return parts.engine.index ?? 0;
		},
		next: () => parts.engine.next?.(),
		prev: () => parts.engine.prev?.(),
		goTo: ( index ) => parts.engine.goTo?.( index ),
		play: () => parts.engine.play?.(),
		pause: () => parts.engine.pause?.(),
		destroy() {
			removeTabs?.();
			stop();
			root.classList.remove( 'is-ready' );
		},
	};
	const stop = () => {
		parts.cleanup?.();
		parts.engine.destroy?.();
		parts = { engine: {} };
	};

	// Tabs replace the cards: restart on the new ones, still paused if the
	// customer paused it.
	const rebuild = ( change ) => {
		const paused = root.classList.contains( 'is-paused' );
		stop();
		change();
		parts = start( root, instance );
		if ( paused ) {
			parts.engine.pause?.();
		}
	};

	// Before the engine, which copies and changes the cards.
	if ( root.querySelector( '.salemint-ps__tabs' ) ) {
		removeTabs = initTabs( root, {
			context: readContext( root ),
			state,
			rebuild,
		} );
	}
	parts = start( root, instance );

	// After the engine, so its copies of the cards are covered too.
	quickView.reveal( root );
	root.classList.add( 'is-ready' );
	emit( root, 'init', { instance } );

	return instance;
}

/**
 * Numbered grid pagination (spec 03): page links fetch the page from the
 * REST route and swap the grid's cards in place. The links stay real URLs,
 * so a failed request can still fall back to a full page load.
 */
const numbersPagination = {
	mount( root, { context } ) {
		let page = Number( context.page ) || 1;
		let pages = Number( context.pages ) || 1;
		let request = null;
		let target = page;

		const grid = () => root.querySelector( '.salemint-ps__grid' );
		const nav = () => root.querySelector( '.salemint-ps__pagination' );

		// Links rendered by the REST route point at the REST URL; point
		// them at this page, keeping its other query args.
		const fixLinks = () =>
			nav()
				?.querySelectorAll( 'a[data-page]' )
				.forEach( ( link ) => {
					if ( link.getAttribute( 'aria-disabled' ) === 'true' ) {
						return;
					}
					const url = new URL( window.location.href );
					const number = Number( link.dataset.page );
					if ( number > 1 ) {
						url.searchParams.set( context.queryVar, number );
					} else {
						url.searchParams.delete( context.queryVar );
					}
					// Random order: the seed keeps pages from repeating products.
					if ( context.seed && context.seedVar ) {
						url.searchParams.set( context.seedVar, context.seed );
					}
					if ( context.tabs ) {
						setTabParam( url, context.tabs, context.tabs.slug );
					}
					link.href = url.toString();
				} );

		const setBusy = ( busy ) => {
			root.classList.toggle( 'is-loading', busy );
			if ( busy ) {
				grid()?.setAttribute( 'aria-busy', 'true' );
			} else {
				grid()?.removeAttribute( 'aria-busy' );
			}
		};

		const clearError = () =>
			root.querySelector( '.salemint-ps__error' )?.remove();

		const showError = () => {
			clearError();
			const box = document.createElement( 'div' );
			const text = document.createElement( 'span' );
			const retry = document.createElement( 'button' );
			box.className = 'salemint-ps__error';
			box.setAttribute( 'role', 'alert' );
			text.textContent = state.i18n.loadError;
			retry.type = 'button';
			retry.className = 'salemint-ps__retry';
			retry.textContent = state.i18n.retry;
			retry.addEventListener( 'click', () => load( target ) );
			box.append( text, ' ', retry );
			( nav() || grid() )?.after( box );
		};

		const swap = ( data ) => {
			const template = document.createElement( 'template' );
			template.innerHTML = data?.html || '';
			const fresh = template.content.querySelector( ROOT );
			const freshGrid = fresh?.querySelector( '.salemint-ps__grid' );
			const current = grid();
			if ( ! freshGrid || ! current ) {
				throw new Error( 'No grid in response' );
			}

			current.replaceChildren( ...freshGrid.childNodes );
			const freshNav = fresh.querySelector( '.salemint-ps__pagination' );
			if ( nav() && freshNav ) {
				nav().replaceWith( freshNav );
			}
			fixLinks();

			const previous = page;
			page = Number( data.page ) || target;
			pages = Number( data.pages ) || pages;

			const live = root.querySelector( '.salemint-ps__live' );
			if ( live ) {
				live.textContent = format( state.i18n.page, page, pages );
			}

			if ( root.getBoundingClientRect().top < 0 ) {
				root.scrollIntoView( {
					block: 'start',
					behavior: reducedMotion() ? 'auto' : 'smooth',
				} );
			}
			if ( ! root.hasAttribute( 'tabindex' ) ) {
				root.setAttribute( 'tabindex', '-1' );
			}
			root.focus( { preventScroll: true } );

			emit( root, 'cards-added', {
				cards: Array.from( current.children ),
			} );
			emit( root, 'change', { index: 0, page, previous } );
		};

		const load = async ( number ) => {
			request?.abort();
			const controller = new window.AbortController();
			request = controller;
			target = number;
			clearError();
			setBusy( true );

			try {
				const url = new URL( state.restUrl, window.location.href );
				url.searchParams.set(
					'config',
					JSON.stringify( context.config || {} )
				);
				url.searchParams.set( 'page', String( number ) );
				if ( context.tab !== undefined ) {
					url.searchParams.set( 'tab', String( context.tab ) );
				}
				if ( context.seed ) {
					url.searchParams.set( 'seed', String( context.seed ) );
				}

				const response = await window.fetch( url, {
					signal: controller.signal,
					headers: { Accept: 'application/json' },
				} );
				if ( ! response.ok ) {
					throw new Error( `HTTP ${ response.status }` );
				}
				swap( await response.json() );
			} catch ( error ) {
				if ( error?.name !== 'AbortError' ) {
					showError();
				}
			} finally {
				if ( request === controller ) {
					request = null;
					setBusy( false );
				}
			}
		};

		const onClick = ( event ) => {
			const link = event.target.closest?.( 'a[data-page]' );
			if (
				! link ||
				! nav()?.contains( link ) ||
				event.defaultPrevented ||
				event.button !== 0 ||
				event.metaKey ||
				event.ctrlKey ||
				event.shiftKey ||
				event.altKey
			) {
				return;
			}
			event.preventDefault();
			if (
				link.getAttribute( 'aria-disabled' ) === 'true' ||
				link.hasAttribute( 'aria-current' )
			) {
				return;
			}
			load( Number( link.dataset.page ) );
		};

		root.addEventListener( 'click', onClick );
		// Links of another tab's cards point at the REST route.
		if ( context.tabs ) {
			fixLinks();
		}

		return () => {
			request?.abort();
			root.removeEventListener( 'click', onClick );
		};
	},
};

/**
 * Stop waiting for a slider to come near.
 *
 * @param {HTMLElement} root Slider root.
 */
const forget = ( root ) => {
	waiting.delete( root );
	nearby?.unobserve( root );
};

/**
 * Initialize a slider once it nears the viewport, so a page with many
 * sliders only starts the ones the customer gets to.
 *
 * @param {HTMLElement} root Slider root.
 */
function mountWhenNear( root ) {
	if ( ! window.IntersectionObserver ) {
		mount( root );
		return;
	}
	nearby ??= new window.IntersectionObserver(
		( entries ) =>
			entries.forEach(
				( entry ) => entry.isIntersecting && mount( entry.target )
			),
		{ rootMargin: NEAR }
	);
	waiting.add( root );
	nearby.observe( root );
}

/**
 * Initialize a slider (idempotent).
 *
 * @param {HTMLElement} root Slider root.
 * @return {Object|null} Instance.
 */
export function mount( root ) {
	if ( ! root ) {
		return null;
	}
	forget( root );
	if ( ! instances.has( root ) ) {
		instances.set( root, createInstance( root ) );
	}
	return instances.get( root );
}

/**
 * Tear a slider down (idempotent).
 *
 * @param {HTMLElement} root Slider root.
 */
export function unmount( root ) {
	forget( root );
	instances.get( root )?.destroy();
	instances.delete( root );
}

/**
 * Instance for a root or any element inside it.
 *
 * @param {Element} el Element.
 * @return {Object|null} Instance.
 */
export function get( el ) {
	const root = el?.closest?.( ROOT );
	// Asked for before it came near: start it now.
	if ( root && waiting.has( root ) ) {
		mount( root );
	}
	return ( root && instances.get( root ) ) || null;
}

/**
 * Rebuild the sliders that were mounted before something they use was
 * registered.
 *
 * @param {(context: Object) => boolean} uses Whether a context needs it.
 */
const remount = ( uses ) =>
	document.querySelectorAll( ROOT ).forEach( ( root ) => {
		if ( instances.has( root ) && uses( readContext( root ) ) ) {
			unmount( root );
			mount( root );
		}
	} );

/**
 * Add a slide effect: `{ mount( fx ), go( fx, index, previous ),
 * destroy( fx ) }`, where `fx` is `{ root, track, slides, speed, context }`.
 *
 * @param {string} id   Effect id, as in the `effect` attribute.
 * @param {Object} impl Implementation.
 */
export const registerEffect = ( id, impl ) => {
	registries.effects.set( id, impl );
	remount( ( context ) => context.effect === id );
};

/**
 * Add a navigation type: `{ mount( nav ), update( nav ), destroy( nav ) }`,
 * where `nav` is `{ root, context, i18n, total, index, page, pages, canPrev,
 * canNext, next(), prev(), goTo( index ), goToPage( page ) }`.
 *
 * @param {string} id   Type id, as in the `navigation` attribute.
 * @param {Object} impl Implementation.
 */
export const registerNavigation = ( id, impl ) => {
	registries.navigation.set( id, impl );
	remount( ( context ) => context.navigation?.includes( id ) );
};

export const registerPagination = ( id, impl ) =>
	registries.pagination.set( id, impl );

const quickView = initQuickView( state );

registerEffect( 'fade', fade );
registerNavigation( 'arrows', arrows );
registerNavigation( 'dots', dots );
registerPagination( 'numbers', numbersPagination );
initAddToCart( state );

const api = {
	mount,
	unmount,
	get,
	registerEffect,
	registerNavigation,
	registerPagination,
};

window.salemint = window.salemint || {};
window.salemint.productSlider = Object.assign(
	window.salemint.productSlider || {},
	api
);

// Elementor's editor adds widgets after the page has loaded (spec 15).
const mountElementorWidgets = () =>
	window.elementorFrontend.hooks.addAction(
		'frontend/element_ready/global',
		( $element ) => {
			if ( window.elementorFrontend.isEditMode() ) {
				$element[ 0 ]?.querySelectorAll( ROOT ).forEach( mount );
			}
		}
	);
if ( window.elementorFrontend?.hooks ) {
	mountElementorWidgets();
} else {
	window
		.jQuery?.( window )
		.on( 'elementor/frontend/init', mountElementorWidgets );
}

store( 'salemint/product-slider', {
	actions: {
		openQuickView( event ) {
			quickView.open( event.target );
		},
		prev() {
			get( getElement().ref )?.prev();
		},
		next() {
			get( getElement().ref )?.next();
		},
	},
	callbacks: {
		init() {
			const { ref } = getElement();
			mountWhenNear( ref );
			return () => unmount( ref );
		},
	},
} );
