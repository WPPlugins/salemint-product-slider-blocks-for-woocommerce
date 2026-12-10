/**
 * React mirrors of the PHP card templates and card elements, so the editor
 * preview updates instantly for visual settings (spec 01 §4.3). Pro
 * registers its own through
 * `salemint.productSlider.editor.registerCardTemplatePreview()`.
 */
import { RawHTML } from '@wordpress/element';
import { applyFilters } from '@wordpress/hooks';
import { __ } from '@wordpress/i18n';

import { ProductSearch, useProductNames } from './product-picker';
import { elementOrder, findCardTemplate, settings } from './settings';

const templatePreviews = new Map();
const elementPreviews = new Map();
const layoutPreviews = new Map();
const navigationPreviews = new Map();
const layoutThumbnails = new Map();
const templateThumbnails = new Map();

/**
 * Inspector slots inside the Products, Layout, Card and Navigation panels,
 * for controls of registry items the block doesn't know (Pro sources,
 * layouts and navigation types). Fills get `{ attributes, config, layout,
 * template, setAttributes }` as props. The Products slot follows the
 * source's own controls. `cardElement` is a prefix: the element id follows, and the slot
 * is under that element's toggle while it is on (Fills get `{ config,
 * setAttributes }`).
 */
export const SLOTS = {
	products: 'SaleMintProductSliderProductsControls',
	layout: 'SaleMintProductSliderLayoutControls',
	card: 'SaleMintProductSliderCardControls',
	navigation: 'SaleMintProductSliderNavigationControls',
	// At the end of the Responsive panel, in both blocks. Fills get
	// `{ attributes, config, layout, device, setAttributes }`; `device` is
	// Desktop, Tablet or Mobile.
	responsive: 'SaleMintProductSliderResponsiveControls',
	// At the end of the Advanced panel. Fills get the same props as the
	// Layout and Card slots.
	advanced: 'SaleMintProductSliderAdvancedControls',
	cardElement: 'SaleMintProductSliderCardElement-',
};

export const registerCardTemplatePreview = ( id, Component ) =>
	templatePreviews.set( id, Component );

export const registerCardElementPreview = ( id, Component ) =>
	elementPreviews.set( id, Component );

export const getCardTemplatePreview = ( id ) =>
	templatePreviews.get( id ) || templatePreviews.get( 'classic' );

/**
 * Preview of a layout that isn't one card per slide or grid cell.
 * `impl( { config, layout, items, cards } )` returns any of:
 * - `slides`: elements to use as the slides (slider layouts) or grid
 *   cells, instead of one per card; navigation counts them;
 * - `wrap( body )`: wraps the layout's markup, e.g. to add a featured card;
 * - `body`: the whole layout markup, replacing the track or grid.
 *
 * @param {string}                     id   Layout id.
 * @param {(props: Object) => ?Object} impl Implementation.
 */
export const registerLayoutPreview = ( id, impl ) =>
	layoutPreviews.set( id, impl );

export const getLayoutPreview = ( id ) => layoutPreviews.get( id );

/**
 * Preview of a navigation type. `impl( { config, items, slides, pages } )`
 * returns elements per slot, as the type's PHP `render_callback` does:
 * `before` and `after` the track, or `below` it. `slides` is the number of
 * slides and `pages` the number of pages on the previewed device.
 *
 * @param {string}                     id   Navigation type id.
 * @param {(props: Object) => ?Object} impl Implementation.
 */
export const registerNavigationPreview = ( id, impl ) =>
	navigationPreviews.set( id, impl );

export const getNavigationPreview = ( id ) => navigationPreviews.get( id );

/**
 * Picker thumbnails of layouts (SVG children for a 48×32 view box) and
 * card templates (a component given `{ fg }`, for a 40×50 view box).
 *
 * @param {string}                               id        Item id.
 * @param {Element|((props: Object) => Element)} thumbnail Thumbnail.
 */
export const registerLayoutThumbnail = ( id, thumbnail ) =>
	layoutThumbnails.set( id, thumbnail );

export const getLayoutThumbnail = ( id ) => layoutThumbnails.get( id );

export const registerCardTemplateThumbnail = ( id, Thumbnail ) =>
	templateThumbnails.set( id, Thumbnail );

export const getCardTemplateThumbnail = ( id ) => templateThumbnails.get( id );

let CardElementList = null;

/**
 * Replace the element toggles in the Card panel. The component gets
 * `{ order, config, setAttributes }`: `order` is every element id in the
 * card template's order. It renders the `cardElement` slots itself.
 *
 * @param {(props: Object) => Element} Component Component.
 */
export const registerCardElementList = ( Component ) => {
	CardElementList = Component;
};

export const getCardElementList = () => CardElementList;

export const editorApi = {
	registerCardTemplatePreview,
	registerCardElementPreview,
	registerCardElementList,
	registerLayoutPreview,
	registerNavigationPreview,
	registerLayoutThumbnail,
	registerCardTemplateThumbnail,
	// Card zones, for card template previews (a hoisted declaration).
	Zone,
	slots: SLOTS,
	// Product search and names, for source controls that pick a product.
	ProductSearch,
	useProductNames,
};

/**
 * Mirrors salemint_ps_render_zone(): the visible elements of one zone, in
 * order, each wrapped like Card_Elements::render() wraps them.
 *
 * @param {Object} props         Props.
 * @param {string} props.zone    `media` or `body`.
 * @param {Object} props.product Product data from the REST route.
 * @param {Object} props.config  Effective config.
 */
/**
 * A theme-styled button. Classic themes style `.button` on the front end but
 * not in the editor, where they style the core Button block instead, so there
 * the preview uses that block's markup.
 *
 * @param {Object} props           Props.
 * @param {string} props.tagName   Element to render.
 * @param {string} props.className Classes besides the theme's button classes.
 */
function ThemeButton( { tagName: Tag, className, ...props } ) {
	if ( settings.isBlockTheme ) {
		return (
			<Tag
				className={ `${ className } button wp-element-button` }
				{ ...props }
			/>
		);
	}
	return (
		<div className="salemint-ps-theme-button wp-block-button">
			<Tag
				className={ `${ className } wp-block-button__link wp-element-button` }
				{ ...props }
			/>
		</div>
	);
}

/**
 * Mirrors Quick_View::button(): shown, but it does nothing in the editor.
 *
 * @param {Object} props          Props.
 * @param {string} props.position Button position.
 */
function QuickViewButton( { position } ) {
	const { label } = settings.quickView;
	const iconOnly = position === 'icon-only';
	const props = {
		type: 'button',
		className: `salemint-ps__quick-view salemint-ps__quick-view--${ position }`,
		'aria-label': label,
		tabIndex: -1,
	};
	if ( ! iconOnly ) {
		return (
			<ThemeButton tagName="button" { ...props }>
				{ label }
			</ThemeButton>
		);
	}
	return (
		<button { ...props }>
			<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true">
				<path
					d="M2 12s3.5-6.5 10-6.5S22 12 22 12s-3.5 6.5-10 6.5S2 12 2 12z"
					fill="none"
					stroke="currentColor"
					strokeWidth="2"
				/>
				<circle cx="12" cy="12" r="3" fill="currentColor" />
			</svg>
		</button>
	);
}

export function Zone( { zone, product, config } ) {
	const zones = Object.fromEntries(
		settings.cardElements.map( ( el ) => [ el.id, el.zone ] )
	);

	// Mirrors Card_Elements::zone_ids() and its filter.
	const ids = applyFilters(
		'salemint.productSlider.cardElementOrder',
		elementOrder( findCardTemplate( config.cardTemplate ).elements ).filter(
			( id ) => config.elements.includes( id ) && zones[ id ] === zone
		),
		zone,
		config
	);
	const elements = ids
		.filter( ( id ) => elementPreviews.has( id ) )
		.map( ( id ) => {
			const Element = elementPreviews.get( id );
			const content = Element( { product, config } );
			return content ? (
				<div
					key={ id }
					className={ `salemint-ps__el salemint-ps__el--${ id }` }
				>
					{ content }
				</div>
			) : null;
		} );

	// Mirrors Quick_View::zone_html().
	if ( ! config.quickView || product.visible === false ) {
		return elements;
	}

	const { position } = settings.quickView;
	const onImage =
		position !== 'below-price' &&
		zones.image === 'media' &&
		config.elements.includes( 'image' );

	if ( zone === 'media' ) {
		return onImage ? (
			<>
				{ elements }
				<QuickViewButton position={ position } />
			</>
		) : (
			elements
		);
	}

	if ( zone !== 'body' || onImage ) {
		return elements;
	}

	const price = elements.findIndex(
		( element, i ) =>
			ids.filter( ( id ) => elementPreviews.has( id ) )[ i ] === 'price'
	);
	const split = price === -1 ? elements.length : price + 1;

	return (
		<>
			{ elements.slice( 0, split ) }
			<div className="salemint-ps__el salemint-ps__el--quick-view">
				<QuickViewButton position="below-price" />
			</div>
			{ elements.slice( split ) }
		</>
	);
}

registerCardElementPreview( 'image', ( { product } ) => (
	<a
		className="salemint-ps__image-link"
		href={ product.permalink }
		tabIndex={ -1 }
		aria-hidden="true"
	>
		<img
			className="salemint-ps__image"
			src={ product.image.src }
			srcSet={ product.image.srcset || undefined }
			alt={ product.image.alt }
		/>
	</a>
) );

registerCardElementPreview( 'sale-badge', ( { product, config } ) =>
	product.onSale ? (
		<span className="onsale salemint-ps__badge">
			{ ( config.saleBadgeFormat === 'percent' && product.salePercent ) ||
				__(
					'Sale!',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
		</span>
	) : null
);

registerCardElementPreview( 'category', ( { product } ) =>
	product.category ? (
		<span className="salemint-ps__category">{ product.category }</span>
	) : null
);

registerCardElementPreview( 'title', ( { product, config } ) => {
	const Tag = [ 'h2', 'h3', 'h4', 'h5', 'h6', 'p' ].includes(
		config.titleTag
	)
		? config.titleTag
		: 'h3';
	return (
		<Tag className="salemint-ps__title">
			<a href={ product.permalink }>{ product.name }</a>
		</Tag>
	);
} );

registerCardElementPreview( 'rating', ( { product } ) =>
	product.ratingHtml ? <RawHTML>{ product.ratingHtml }</RawHTML> : null
);

registerCardElementPreview( 'price', ( { product } ) =>
	product.priceHtml ? (
		<RawHTML className="price">{ product.priceHtml }</RawHTML>
	) : null
);

registerCardElementPreview( 'excerpt', ( { product } ) =>
	product.excerpt ? (
		<p className="salemint-ps__excerpt">{ product.excerpt }</p>
	) : null
);

registerCardElementPreview( 'stock-status', ( { product } ) => (
	<span
		className={ `salemint-ps__stock salemint-ps__stock--${ product.stock.status }` }
	>
		{ product.stock.text }
	</span>
) );

registerCardElementPreview( 'add-to-cart', ( { product, config } ) => (
	<ThemeButton
		tagName="a"
		className={ `salemint-ps__button${
			product.addsToCart ? ' add_to_cart_button' : ''
		}` }
		href={ product.addToCartUrl }
		aria-label={ product.addToCartLabel }
	>
		{ ( product.addsToCart && config.addToCartText ) ||
			product.addToCartText }
	</ThemeButton>
) );

// Free's templates share their markup and differ in CSS.
[ 'classic', 'minimal', 'overlay' ].forEach( ( id ) =>
	registerCardTemplatePreview( id, ( props ) => (
		<div
			className={ [
				'salemint-ps__card',
				`salemint-ps__card--${ id }`,
				props.config.overlayTone === 'light' &&
					'salemint-ps__card--light',
			]
				.filter( Boolean )
				.join( ' ' ) }
		>
			<div className="salemint-ps__media">
				<Zone zone="media" { ...props } />
			</div>
			<div className="salemint-ps__body">
				<Zone zone="body" { ...props } />
			</div>
		</div>
	) )
);
