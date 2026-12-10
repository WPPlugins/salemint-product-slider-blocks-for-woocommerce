/**
 * AJAX add to cart from a card (spec 06), through WooCommerce's Store API.
 *
 * The button is a normal `?add-to-cart=` link, so whenever the Store API
 * can't be used the browser just follows it. One listener on the document
 * also covers cards added later (grid pages, filter tabs).
 */
import { emit } from './utils';

const BUTTON = 'a.salemint-ps__button--ajax[data-product_id]';
const ERROR_MS = 5000;

// One request at a time: parallel ones would overwrite each other's cart.
let queue = Promise.resolve();
let live = null;

/**
 * Announce a message to screen readers.
 *
 * @param {string} message Message.
 */
const announce = ( message ) => {
	live.textContent = message;
};

const ensureLiveRegion = () => {
	if ( ! live ) {
		live = document.createElement( 'div' );
		live.className = 'salemint-ps__live';
		live.setAttribute( 'role', 'status' );
		document.body.append( live );
	}
	live.textContent = '';
};

const plainText = ( html ) =>
	new window.DOMParser().parseFromString( html, 'text/html' ).body
		.textContent;

/**
 * Ask extensions for fields to send with an add to cart request: listeners
 * of `salemint-ps:add-to-cart` add them to `detail.data`. Nothing is asked
 * for a button outside a slider.
 *
 * @param {HTMLElement} button    Add to cart button, or the Quick View's.
 * @param {HTMLElement} [root]    Slider root; the button's by default.
 * @param {number}      productId Product id.
 * @return {Object} Field name => string value.
 */
export function extraFields( button, root, productId ) {
	const data = {};
	root = root || button?.closest( '.salemint-ps' );
	if ( root ) {
		emit( root, 'add-to-cart', { button, productId, data } );
	}
	return data;
}

/**
 * Tell extensions a product was added from a slider.
 *
 * @param {HTMLElement} button    Add to cart button, or the Quick View's.
 * @param {HTMLElement} [root]    Slider root; the button's by default.
 * @param {number}      productId Product id.
 * @param {boolean}     quickView Whether it was added from the Quick View.
 */
export function addedFromSlider( button, root, productId, quickView ) {
	root = root || button?.closest( '.salemint-ps' );
	if ( root?.isConnected ) {
		emit( root, 'added-to-cart', { button, productId, quickView } );
	}
}

const postItem = ( cart, item ) =>
	window.fetch( `${ cart.apiUrl }/add-item`, {
		method: 'POST',
		credentials: 'same-origin',
		// Finish adding even if the customer leaves the page.
		keepalive: true,
		headers: { 'Content-Type': 'application/json', Nonce: cart.nonce },
		body: JSON.stringify( { ...item, quantity: 1 } ),
	} );

// The page may be cached, so it carries no nonce: the cart hands one out.
const fetchNonce = async ( cart ) => {
	const response = await window.fetch( cart.apiUrl, {
		credentials: 'same-origin',
		cache: 'no-store',
	} );
	cart.nonce = response.headers.get( 'Nonce' ) || cart.nonce;
};

/**
 * Add one product. A rejected nonce (expired on a page left open) is
 * replaced and the request repeated once.
 *
 * @param {Object} cart Cart state: `apiUrl`, `nonce`.
 * @param {Object} item `id`, and `variation` for a variation: its attributes
 *                      as the Store API takes them.
 * @return {Promise<string>} Error message for the customer, empty when added.
 */
async function addItem( cart, item ) {
	if ( ! cart.nonce ) {
		await fetchNonce( cart );
	}
	let response = await postItem( cart, item );

	if ( response.status === 401 || response.status === 403 ) {
		await fetchNonce( cart );
		response = await postItem( cart, item );
	}

	const data = await response.json();

	if ( response.ok ) {
		return '';
	}
	// Stock, quantity limits and other answers about this product.
	if ( [ 400, 409 ].includes( response.status ) && data.message ) {
		return plainText( data.message );
	}
	throw new Error( `HTTP ${ response.status }` );
}

/**
 * Tell mini-carts. Blocks listen to the DOM event; classic themes and
 * plugins to jQuery's `added_to_cart`, which carries the cart fragments.
 *
 * @param {Object}      cart   Cart state: `fragmentsUrl`.
 * @param {HTMLElement} button Clicked button; null when there is none to mark.
 * @param {Object}      [sent] `fragments` and `cart_hash` the add request
 *                             already returned.
 */
export async function refreshCarts( cart, button, sent ) {
	document.body.dispatchEvent(
		new CustomEvent( 'wc-blocks_added_to_cart', {
			bubbles: true,
			cancelable: true,
			detail: { preserveCartData: false },
		} )
	);

	const { jQuery } = window;
	if ( ! jQuery ) {
		return;
	}
	try {
		let data = sent;
		if ( ! data ) {
			const response = await window.fetch( cart.fragmentsUrl, {
				method: 'POST',
				credentials: 'same-origin',
			} );
			data = await response.json();
		}
		jQuery( document.body ).trigger( 'added_to_cart', [
			data.fragments,
			data.cart_hash,
			// An empty set: WooCommerce's script then adds no link of its own.
			button ? jQuery( button ) : jQuery(),
		] );
	} catch {
		jQuery( document.body ).trigger( 'wc_fragment_refresh' );
	}
}

const showAdded = ( button, { cart, i18n } ) => {
	button.classList.add( 'is-added' );
	button.textContent = i18n.added;
	button.setAttribute( 'aria-label', button.dataset.addedLabel );
	announce( button.dataset.addedLabel );

	if ( ! button.parentElement?.querySelector( '.added_to_cart' ) ) {
		const link = document.createElement( 'a' );
		// WooCommerce's own classes, so themes style it and its script
		// doesn't add a second link.
		link.className = 'salemint-ps__view-cart added_to_cart wc-forward';
		link.href = cart.url;
		link.textContent = i18n.viewCart;
		button.after( link );
	}
};

const showError = ( button, message ) => {
	const box = document.createElement( 'div' );
	box.className = 'salemint-ps__cart-error';
	box.setAttribute( 'role', 'alert' );
	box.textContent = message;
	button.parentElement?.append( box );
	window.setTimeout( () => box.remove(), ERROR_MS );
};

async function add( button, state ) {
	let message;
	try {
		// `data-variation` is set by extensions that pick a variation on the
		// card; JSON.stringify() leaves it out otherwise.
		const { product_id: id, variation } = button.dataset;
		message = await addItem( state.cart, {
			...extraFields( button, null, Number( id ) ),
			id: Number( id ),
			variation: variation && JSON.parse( variation ),
		} );
	} catch {
		window.location.href = button.href;
		return;
	}

	button.classList.remove( 'is-loading' );
	button.removeAttribute( 'aria-busy' );

	if ( message ) {
		showError( button, message );
		return;
	}
	showAdded( button, state );
	addedFromSlider( button, null, Number( button.dataset.product_id ), false );
	refreshCarts( state.cart, button );
}

/**
 * Start listening for clicks on add to cart buttons.
 *
 * @param {Object} state Store state: `cart`, `i18n`.
 */
export default function initAddToCart( state ) {
	document.addEventListener( 'click', ( event ) => {
		const button = event.target.closest?.( BUTTON );
		if (
			! button ||
			! state.cart?.apiUrl ||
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
		if ( button.classList.contains( 'is-loading' ) ) {
			return;
		}

		button.parentElement
			?.querySelector( '.salemint-ps__cart-error' )
			?.remove();
		button.classList.remove( 'is-added' );
		button.classList.add( 'is-loading' );
		button.setAttribute( 'aria-busy', 'true' );
		ensureLiveRegion();

		queue = queue.then( () => add( button, state ) );
	} );
}
