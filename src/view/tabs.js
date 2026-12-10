/**
 * Category filter tabs (spec 12). The tabs are links that load the page with
 * the tab in its URL; here they fetch the tab's cards from the REST route and
 * swap them in. Every tab's first page is kept, so switching back is instant.
 */
import { emit, listeners, reducedMotion } from './utils';

// The containers whose children are the cards.
const LISTS = [ '.salemint-ps__track', '.salemint-ps__grid' ];

/**
 * Set or remove one slider's tab in the page URL's tab query var, keeping
 * the other sliders' tabs (`a:shoes,b:bags`).
 *
 * @param {URL}    url  URL to change.
 * @param {Object} tabs Context: `var`, `key`.
 * @param {string} slug Category slug, empty for the first tab.
 */
export function setTabParam( url, tabs, slug ) {
	const entries = ( url.searchParams.get( tabs.var ) || '' )
		.split( ',' )
		.filter( ( entry ) => entry && entry.split( ':' )[ 0 ] !== tabs.key );

	if ( slug ) {
		// Slugs come URL-encoded from WordPress; searchParams encodes again.
		let value = slug;
		try {
			value = decodeURIComponent( slug );
		} catch {}
		entries.push( `${ tabs.key }:${ value }` );
	}

	if ( entries.length ) {
		url.searchParams.set( tabs.var, entries.join( ',' ) );
	} else {
		url.searchParams.delete( tabs.var );
	}
}

/**
 * Parse a response's slider root.
 *
 * @param {Object} data REST response.
 * @return {HTMLElement} Root.
 */
const parseRoot = ( data ) => {
	const template = document.createElement( 'template' );
	template.innerHTML = data?.html || '';
	const root = template.content.querySelector( '.salemint-ps' );
	if ( ! root || ! LISTS.some( ( list ) => root.querySelector( list ) ) ) {
		throw new Error( 'No products in response' );
	}
	return root;
};

/**
 * Replace the slider's products with those of another tab's markup.
 *
 * @param {HTMLElement} root  Slider root, without a running engine.
 * @param {HTMLElement} fresh Root holding the tab's markup.
 */
function swapProducts( root, fresh ) {
	const copy = fresh.cloneNode( true );
	const panel = root.querySelector( '.salemint-ps__panel' );

	LISTS.forEach( ( selector ) => {
		const list = root.querySelector( selector );
		const next = copy.querySelector( selector );
		if ( list && next ) {
			list.replaceChildren( ...next.childNodes );
		}
	} );

	// A tab may have more pages than the last one, or none.
	root.querySelector( '.salemint-ps__pagination' )?.remove();
	const nav = copy.querySelector( '.salemint-ps__pagination' );
	if ( nav ) {
		root.querySelector( '.salemint-ps__grid' )?.after( nav );
		if ( ! panel.querySelector( '.salemint-ps__live' ) ) {
			const live = document.createElement( 'div' );
			live.className = 'salemint-ps__live';
			live.setAttribute( 'aria-live', 'polite' );
			live.setAttribute( 'aria-atomic', 'true' );
			panel.append( live );
		}
	}

	root.querySelector( '.salemint-ps__tab-empty' )?.remove();
	const empty = copy.querySelector( '.salemint-ps__tab-empty' );
	if ( empty ) {
		panel.append( empty );
	}

	// What depends on the number of cards.
	[ 'tab-empty', 'fits-d', 'fits-t', 'fits-m' ].forEach( ( modifier ) => {
		const name = `salemint-ps--${ modifier }`;
		root.classList.toggle( name, fresh.classList.contains( name ) );
	} );
	root.setAttribute( 'style', fresh.getAttribute( 'style' ) || '' );
	root.dataset.wpContext = fresh.dataset.wpContext;
	delete root.dataset.pages;
}

/**
 * Wire up a slider's tabs. Call before the engine starts, so the first tab's
 * cards are kept as the server printed them.
 *
 * @param {HTMLElement}                  root            Slider root.
 * @param {Object}                       options         Options.
 * @param {Object}                       options.context Instance context.
 * @param {Object}                       options.state   Store state: `restUrl`, `i18n`.
 * @param {(change: () => void) => void} options.rebuild Runs a DOM change with the engine
 *                                                       stopped, then starts it again.
 * @return {() => void} Cleanup.
 */
export default function initTabs( root, { context, state, rebuild } ) {
	const list = root.querySelector( '.salemint-ps__tabs' );
	const panel = root.querySelector( '.salemint-ps__panel' );
	const select = root.querySelector( '.salemint-ps__tabs-select' );
	const tabs = Array.from( list.querySelectorAll( '[role="tab"]' ) );
	const events = listeners();
	const memo = new Map();
	const idOf = ( tab ) => Number( tab.dataset.tab );
	const find = ( id ) => tabs.find( ( tab ) => idOf( tab ) === id );
	let shown = Number( context.tab ) || 0;
	let request = null;

	if ( ( Number( context.page ) || 1 ) === 1 ) {
		memo.set( shown, root.cloneNode( true ) );
	}

	// One tab stop for the row (WAI-ARIA tabs pattern).
	const setTabStop = ( current ) =>
		tabs.forEach( ( tab ) => ( tab.tabIndex = tab === current ? 0 : -1 ) );

	// Fade the edges the row can be scrolled towards.
	const fade = () => {
		const box = list.getBoundingClientRect();
		const edges = tabs.map( ( tab ) => tab.getBoundingClientRect() );
		list.classList.toggle(
			'has-more-left',
			edges.some( ( rect ) => rect.left < box.left - 1 )
		);
		list.classList.toggle(
			'has-more-right',
			edges.some( ( rect ) => rect.right > box.right + 1 )
		);
	};

	// Scroll the row, never the page.
	const bringIntoView = ( tab ) => {
		const box = list.getBoundingClientRect();
		const rect = tab.getBoundingClientRect();
		const by =
			Math.min( 0, rect.left - box.left ) ||
			Math.max( 0, rect.right - box.right );
		if ( by ) {
			list.scrollBy( {
				left: by,
				behavior: reducedMotion() ? 'auto' : 'smooth',
			} );
		}
	};

	const markSelected = ( id ) => {
		const current = find( id );
		tabs.forEach( ( tab ) =>
			tab.setAttribute( 'aria-selected', String( tab === current ) )
		);
		if ( ! current ) {
			return;
		}
		setTabStop( current );
		panel.setAttribute( 'aria-labelledby', current.id );
		if ( select ) {
			select.value = String( id );
		}
		bringIntoView( current );
	};

	const setBusy = ( busy ) => {
		root.classList.toggle( 'is-switching', busy );
		// The panel keeps its height while loading, so nothing jumps.
		panel.style.minHeight = busy ? `${ panel.offsetHeight }px` : '';
		LISTS.forEach( ( selector ) => {
			const el = root.querySelector( selector );
			if ( busy ) {
				el?.setAttribute( 'aria-busy', 'true' );
			} else {
				el?.removeAttribute( 'aria-busy' );
			}
		} );
	};

	const clearError = () =>
		root.querySelector( '.salemint-ps__error' )?.remove();

	const showError = ( id ) => {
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
		retry.addEventListener( 'click', () => activate( id ) );
		box.append( text, ' ', retry );
		panel.append( box );
	};

	const updateUrl = ( fresh ) => {
		if ( ! context.tabs.url ) {
			return;
		}
		const url = new URL( window.location.href );
		const slug =
			shown === idOf( tabs[ 0 ] )
				? ''
				: find( shown )?.dataset.slug || '';
		setTabParam( url, context.tabs, slug );
		// The new tab starts on its first page.
		const { queryVar, seedVar } = JSON.parse( fresh.dataset.wpContext );
		url.searchParams.delete( queryVar );
		url.searchParams.delete( seedVar );
		window.history.replaceState( window.history.state, '', url );
	};

	const apply = ( id, fresh ) => {
		const previous = shown;
		rebuild( () => swapProducts( root, fresh ) );
		shown = id;
		if ( previous !== id ) {
			updateUrl( fresh );
		}
		const cards = LISTS.flatMap( ( selector ) =>
			Array.from( root.querySelector( selector )?.children || [] )
		).filter( ( card ) => ! card.classList.contains( 'is-clone' ) );
		emit( root, 'cards-added', { cards } );
	};

	async function activate( id ) {
		request?.abort();
		request = null;
		clearError();
		markSelected( id );

		if ( id === shown || memo.has( id ) ) {
			setBusy( false );
			if ( id !== shown ) {
				apply( id, memo.get( id ) );
			}
			return;
		}

		const controller = new window.AbortController();
		request = controller;
		setBusy( true );

		try {
			const url = new URL( state.restUrl, window.location.href );
			url.searchParams.set(
				'config',
				JSON.stringify( context.config || {} )
			);
			url.searchParams.set( 'tab', String( id ) );
			url.searchParams.set( 'page', '1' );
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
			const fresh = parseRoot( await response.json() );
			if ( request !== controller ) {
				return;
			}
			memo.set( id, fresh );
			setBusy( false );
			apply( id, fresh );
		} catch ( error ) {
			if ( request === controller && error?.name !== 'AbortError' ) {
				setBusy( false );
				markSelected( shown );
				showError( id );
			}
		} finally {
			if ( request === controller ) {
				request = null;
			}
		}
	}

	events.on( list, 'click', ( event ) => {
		const tab = event.target.closest( '[role="tab"]' );
		if (
			! tab ||
			event.button !== 0 ||
			event.metaKey ||
			event.ctrlKey ||
			event.shiftKey ||
			event.altKey
		) {
			return;
		}
		event.preventDefault();
		activate( idOf( tab ) );
	} );

	// Arrows move between tabs, Enter (a link click) or Space activates.
	events.on( list, 'keydown', ( event ) => {
		const at = tabs.indexOf( event.target );
		if ( at < 0 ) {
			return;
		}
		const step =
			window.getComputedStyle( list ).direction === 'rtl' ? -1 : 1;
		const targets = {
			ArrowRight: at + step,
			ArrowLeft: at - step,
			Home: 0,
			End: tabs.length - 1,
		};
		if ( event.key === ' ' ) {
			event.preventDefault();
			event.target.click();
		} else if ( event.key in targets ) {
			event.preventDefault();
			const next =
				tabs[ ( targets[ event.key ] + tabs.length ) % tabs.length ];
			setTabStop( next );
			next.focus( { preventScroll: true } );
			bringIntoView( next );
		} else {
			return;
		}
		// The carousel listens for arrow keys on the whole slider.
		event.stopPropagation();
	} );
	events.on( list, 'focusout', ( event ) => {
		if ( ! list.contains( event.relatedTarget ) ) {
			setTabStop(
				tabs.find(
					( tab ) => tab.getAttribute( 'aria-selected' ) === 'true'
				) || tabs[ 0 ]
			);
		}
	} );

	if ( select ) {
		events.on( select, 'change', () => activate( Number( select.value ) ) );
	}

	events.on( list, 'scroll', fade, { passive: true } );
	const resize = new window.ResizeObserver( fade );
	resize.observe( list );

	const selected = find( shown ) || tabs[ 0 ];
	setTabStop( selected );
	bringIntoView( selected );

	return () => {
		request?.abort();
		request = null;
		setBusy( false );
		resize.disconnect();
		events.off();
		tabs.forEach( ( tab ) => tab.removeAttribute( 'tabindex' ) );
	};
}
