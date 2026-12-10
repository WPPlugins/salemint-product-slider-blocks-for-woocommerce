/**
 * Quick View (spec 11): the one `<dialog>` of the page, filled from the REST
 * route, with WooCommerce's own add-to-cart form. One listener on the
 * document covers every card, also those added later.
 */
import { addedFromSlider, extraFields, refreshCarts } from './add-to-cart';
import { emit } from './utils';

const BUTTON = '.salemint-ps__quick-view[data-product-id]';
const TITLE = 'salemint-ps-qv-title';
const TIMEOUT_MS = 8000;

const getDialog = () => {
	const dialog = document.getElementById( 'salemint-ps-quick-view' );
	return typeof dialog?.showModal === 'function' ? dialog : null;
};

const element = ( tag, className, text ) => {
	const node = document.createElement( tag );
	node.className = className;
	if ( text ) {
		node.textContent = text;
	}
	return node;
};

const addScript = ( { src, text, id } ) =>
	new Promise( ( resolve, reject ) => {
		const script = document.createElement( 'script' );
		if ( id ) {
			script.id = id;
		}
		if ( src ) {
			script.src = src;
			script.onload = resolve;
			script.onerror = () => {
				script.remove();
				reject( new Error( `Could not load ${ src }` ) );
			};
		} else {
			script.textContent = text;
		}
		document.body.append( script );
		if ( ! src ) {
			resolve();
		}
	} );

/**
 * Add WooCommerce's variation script and what it needs, skipping scripts the
 * page already has.
 *
 * @param {Object} data                 The dialog's `data-quick-view`.
 * @param {Array}  data.scripts         Items in load order.
 * @param {Object} data.variationParams The script's parameters.
 */
async function loadVariationScript( { scripts = [], variationParams } ) {
	if ( window.jQuery?.fn?.wc_variation_form ) {
		return;
	}
	window.wc_add_to_cart_variation_params ??= variationParams;

	for ( const { handle, src, before, after } of scripts ) {
		// Ids as WordPress prints them. An optimizer may rename jQuery's.
		if (
			document.getElementById( `${ handle }-js` ) ||
			( handle === 'jquery-core' && window.jQuery )
		) {
			continue;
		}
		if ( before ) {
			await addScript( { text: before } );
		}
		if ( src ) {
			await addScript( { src, id: `${ handle }-js` } );
		}
		if ( after ) {
			await addScript( { text: after } );
		}
	}

	if ( ! window.jQuery?.fn?.wc_variation_form ) {
		throw new Error( 'Variation script missing' );
	}
}

/**
 * @param {Object} state Store state: `quickView`, `cart`, `i18n`.
 * @return {Object} `open( target )` and `reveal( root )`.
 */
export default function initQuickView( state ) {
	let opener = null;
	let request = null;
	let ready = false;

	const content = () =>
		getDialog().querySelector( '.salemint-ps-qv__content' );

	// Until loaded there is no product title to label the dialog.
	const setLabel = ( loaded ) => {
		const dialog = getDialog();
		if ( loaded && dialog.querySelector( `#${ TITLE }` ) ) {
			dialog.setAttribute( 'aria-labelledby', TITLE );
			dialog.removeAttribute( 'aria-label' );
		} else {
			dialog.setAttribute( 'aria-label', state.i18n.quickView );
			dialog.removeAttribute( 'aria-labelledby' );
		}
	};

	const showSkeleton = () => {
		const box = element( 'div', 'salemint-ps-qv__skeleton' );
		box.append(
			element( 'div', 'salemint-ps-qv__skeleton-image' ),
			element( 'div', 'salemint-ps-qv__skeleton-lines' )
		);
		for ( let i = 0; i < 3; i++ ) {
			box.lastChild.append(
				element( 'div', 'salemint-ps-qv__skeleton-line' )
			);
		}
		content().replaceChildren( box );
		content().setAttribute( 'aria-busy', 'true' );
		setLabel( false );
	};

	const showFailure = ( url ) => {
		const box = element( 'div', 'salemint-ps-qv__failure' );
		const message = element( 'p', '', state.i18n.quickViewError );
		const link = element( 'a', '', state.i18n.viewProduct );
		message.setAttribute( 'role', 'alert' );
		link.href = url;
		box.append( message, link );
		content().replaceChildren( box );
		content().removeAttribute( 'aria-busy' );
		setLabel( false );
	};

	const load = async ( id, url ) => {
		request?.abort();
		const controller = new window.AbortController();
		request = controller;
		showSkeleton();
		const timeout = window.setTimeout(
			() => controller.abort(),
			TIMEOUT_MS
		);

		try {
			const endpoint = new URL(
				state.quickView.url + id,
				window.location.href
			);
			if ( state.quickView.lang ) {
				endpoint.searchParams.set( 'lang', state.quickView.lang );
			}
			const response = await window.fetch( endpoint, {
				signal: controller.signal,
				headers: { Accept: 'application/json' },
			} );
			if ( ! response.ok ) {
				throw new Error( `HTTP ${ response.status }` );
			}
			const { html } = await response.json();
			if ( ! html ) {
				throw new Error( 'Empty response' );
			}

			const template = document.createElement( 'template' );
			template.innerHTML = html;
			const variations =
				!! template.content.querySelector( '.variations_form' );
			if ( variations ) {
				await loadVariationScript(
					JSON.parse( getDialog().dataset.quickView || '{}' )
				);
				// Let the script's own page-ready setup run first.
				await new Promise( ( resolve ) =>
					window.setTimeout( resolve )
				);
			}
			// Closed or replaced while loading.
			if ( request === controller ) {
				content().replaceChildren( template.content );
				content().removeAttribute( 'aria-busy' );
				setLabel( true );
				if ( variations ) {
					window
						.jQuery( content() )
						.find( '.variations_form' )
						.wc_variation_form();
				}
			}
		} catch {
			// A newer request or a closed dialog needs no message.
			if ( request === controller ) {
				showFailure( url );
			}
		} finally {
			window.clearTimeout( timeout );
		}
	};

	const showImage = ( thumb ) => {
		const gallery = thumb.closest( '.salemint-ps-qv__gallery' );
		const image = gallery.querySelector( '.wp-post-image' );

		// Forget the variation script's saved originals.
		[ 'src', 'srcset', 'sizes' ].forEach( ( name ) =>
			image.removeAttribute( `data-o_${ name }` )
		);
		image.srcset = thumb.dataset.srcset;
		image.src = thumb.dataset.src;
		gallery
			.querySelectorAll( '.salemint-ps-qv__thumb' )
			.forEach( ( other ) =>
				other.setAttribute( 'aria-pressed', String( other === thumb ) )
			);
	};

	const submit = async ( form ) => {
		const button = form.querySelector( '.single_add_to_cart_button' );
		// WooCommerce's script explains why on click.
		if (
			button?.classList.contains( 'disabled' ) ||
			button?.classList.contains( 'is-loading' )
		) {
			return;
		}

		const product = form.closest( '.salemint-ps-qv__product' );
		const body = new window.FormData( form );
		// WooCommerce's form handler would also act on this field and add
		// the product twice.
		body.delete( 'add-to-cart' );
		body.set( 'product_id', product.dataset.productId );
		// The slider whose card opened the dialog.
		const root = opener?.closest( '.salemint-ps' );
		const productId = Number( product.dataset.productId );
		Object.entries( extraFields( button, root, productId ) ).forEach(
			( [ name, value ] ) => body.set( name, value )
		);

		const notices = product.querySelector( '.salemint-ps-qv__notices' );
		const status = product.querySelector( '.salemint-ps-qv__status' );
		notices.replaceChildren();
		status.replaceChildren();
		button?.classList.add( 'is-loading' );
		button?.setAttribute( 'aria-busy', 'true' );

		try {
			const response = await window.fetch( state.quickView.addUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body,
			} );
			const data = await response.json();

			if ( data.redirect ) {
				window.location.href = data.redirect;
			} else if ( data.error ) {
				notices.innerHTML = data.notices || '';
				if ( ! notices.textContent.trim() ) {
					notices.textContent = state.i18n.addError;
				}
			} else if ( data.fragments ) {
				const link = element(
					'a',
					'added_to_cart wc-forward',
					state.i18n.viewCart
				);
				link.href = state.cart.url;
				status.append( state.i18n.addedToCart, ' · ', link );
				addedFromSlider( button, root, productId, true );
				refreshCarts( state.cart, null, data );
			} else {
				throw new Error( 'Unexpected response' );
			}
		} catch {
			notices.textContent = state.i18n.addError;
		} finally {
			button?.classList.remove( 'is-loading' );
			button?.removeAttribute( 'aria-busy' );
		}
	};

	// The dialog is printed after the sliders, so bind on first use.
	const setUp = ( dialog ) => {
		if ( ready ) {
			return;
		}
		ready = true;

		dialog.addEventListener( 'click', ( event ) => {
			// The panel fills the dialog, so a click on the dialog itself
			// is on the backdrop.
			if (
				event.target === dialog ||
				event.target.closest( '.salemint-ps-qv__close' )
			) {
				dialog.close();
				return;
			}
			const thumb = event.target.closest( '.salemint-ps-qv__thumb' );
			if ( thumb ) {
				showImage( thumb );
			}
		} );

		dialog.addEventListener( 'submit', ( event ) => {
			event.preventDefault();
			submit( event.target );
		} );

		dialog.addEventListener( 'close', () => {
			request?.abort();
			request = null;
			content().replaceChildren();
			if ( opener?.isConnected ) {
				opener.focus();
				const root = opener.closest( '.salemint-ps' );
				if ( root ) {
					emit( root, 'quick-view', { open: false } );
				}
			}
			opener = null;
		} );
	};

	const open = ( target ) => {
		const button = target?.closest?.( BUTTON );
		const dialog = getDialog();
		if ( ! button || ! dialog || dialog.open || ! state.quickView?.url ) {
			return;
		}
		setUp( dialog );
		opener = button;

		const root = button.closest( '.salemint-ps' );
		if ( root ) {
			emit( root, 'quick-view', { open: true } );
		}
		dialog.showModal();
		load( button.dataset.productId, button.dataset.productUrl );
	};

	document.addEventListener( 'click', ( event ) => {
		if ( ! event.defaultPrevented && event.target.closest?.( BUTTON ) ) {
			event.preventDefault();
			open( event.target );
		}
	} );

	const reveal = ( root ) => {
		if ( getDialog() ) {
			root.querySelectorAll( BUTTON ).forEach(
				( button ) => ( button.hidden = false )
			);
		}
	};

	// Cards added by AJAX (grid pages, tabs) arrive hidden too.
	document.addEventListener( 'salemint-ps:cards-added', ( event ) =>
		reveal( event.detail.root )
	);

	return { open, reveal };
}
