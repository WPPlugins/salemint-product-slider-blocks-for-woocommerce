/**
 * Editor settings printed by PHP (Blocks::editor_settings()): registry
 * items, defaults and the attributes that need a new product query.
 */
import { __, sprintf } from '@wordpress/i18n';

const raw = window.salemintProductSliderEditor || {};

export const settings = {
	restNamespace: raw.restNamespace || 'salemint-product-slider/v1',
	proUrl: raw.proUrl || '',
	proLayoutsUrl: raw.proLayoutsUrl || '',
	isBlockTheme: raw.isBlockTheme ?? true,
	layouts: raw.layouts || [],
	effects: raw.effects || [ { id: 'slide' } ],
	paginationTypes: raw.paginationTypes || [],
	navigationTypes: raw.navigationTypes || [
		{ id: 'arrows' },
		{ id: 'dots' },
	],
	arrowPositions: raw.arrowPositions || [],
	sources: raw.sources || [],
	orderByOptions: raw.orderByOptions || [
		{ value: 'default', label: 'Default' },
	],
	store: {
		reviewsEnabled: raw.store?.reviewsEnabled ?? true,
		hidesOutOfStock: !! raw.store?.hidesOutOfStock,
		redirectsToCart: !! raw.store?.redirectsToCart,
	},
	cardTemplates: raw.cardTemplates || [],
	cardElements: raw.cardElements || [],
	imageSizes: raw.imageSizes || [ 'woocommerce_thumbnail' ],
	breakpointClass: raw.breakpointClass || '',
	quickView: {
		enabled: raw.quickView?.enabled ?? true,
		label: raw.quickView?.label || 'Quick view',
		position: raw.quickView?.position || 'image-hover',
	},
	// The Product Category Slider block (spec 13).
	category: {
		templates: raw.category?.templates || [ { id: 'tile' } ],
		defaults: raw.category?.defaults || {},
		queryKeys: raw.category?.queryKeys || [ 'categorySource', 'limit' ],
		shortcode: {
			tag:
				raw.category?.shortcode?.tag ||
				'salemint_product_category_slider',
			names: raw.category?.shortcode?.names || {},
			devices: raw.category?.shortcode?.devices || {},
		},
	},
	defaults: raw.defaults || {},
	queryKeys: raw.queryKeys || [ 'source', 'perPage' ],
	// Known non-Free layout ids and the Free layout they fall back to,
	// as Registry::fallback_id() does.
	layoutFallbacks: raw.layoutFallbacks || {},
	fallbackIds: raw.fallbackIds || {
		layouts: 'carousel',
		sources: 'latest',
		card_templates: 'classic',
		pagination_types: 'numbers',
		effects: 'slide',
	},
	shortcode: {
		tag: raw.shortcode?.tag || 'salemint_product_slider',
		names: raw.shortcode?.names || {},
		devices: raw.shortcode?.devices || {},
	},
};

const DEFAULT_NAVIGATION = [ 'arrows', 'dots' ];

/** Format of theme palette colors in color attributes, as core blocks use. */
export const PRESET_PREFIX = 'var:preset|color|';

/**
 * Per-device values (spec 10), mirroring the PHP schema: range, and for
 * tablet and mobile the value they inherit when empty (null). Tablet comes
 * before mobile, so mobile inherits through it.
 */
export const DEVICE_VALUES = {
	columns: { min: 1, max: 8 },
	columnsTablet: { min: 1, max: 6, inherits: 'columns' },
	columnsMobile: { min: 1, max: 4, inherits: 'columnsTablet' },
	gap: { min: 0, max: 80 },
	gapTablet: { min: 0, max: 80, inherits: 'gap' },
	gapMobile: { min: 0, max: 80, inherits: 'gapTablet' },
	peek: { min: 0, max: 0.5 },
	peekMobile: { min: 0, max: 0.5, inherits: 'peek' },
};

const byId = ( items, id ) => items.find( ( item ) => item.id === id );

export const findLayout = ( id ) =>
	byId( settings.layouts, id ) ||
	byId( settings.layouts, settings.layoutFallbacks[ id ] ) ||
	byId( settings.layouts, settings.fallbackIds.layouts ) || {
		id: 'carousel',
		isSlider: true,
		supports: [],
	};

export const findCardTemplate = ( id ) =>
	byId( settings.cardTemplates, id ) ||
	byId( settings.cardTemplates, settings.fallbackIds.card_templates ) || {
		id: 'classic',
		elements: [],
	};

/**
 * Every element id in the template's default order. Elements the template
 * hides by default go right after the element they follow in the registry,
 * e.g. the category above the title. Mirrors Card_Elements::template_order().
 *
 * @param {string[]} templateElements Template's default elements.
 * @return {string[]} Ordered ids.
 */
export function elementOrder( templateElements ) {
	const order = [ ...templateElements ];
	settings.cardElements.forEach( ( { id }, i, all ) => {
		if ( ! order.includes( id ) ) {
			order.splice( order.indexOf( all[ i - 1 ]?.id ) + 1, 0, id );
		}
	} );
	return order;
}

/**
 * Whether the card template always shows an element (its `required` list,
 * e.g. Overlay's image). Config::normalize() adds it back if it's missing.
 *
 * @param {Object} template Card template item.
 * @param {string} id       Element id.
 * @return {boolean} Required.
 */
export const isRequired = ( template, id ) =>
	( template.required || [] ).includes( id );

/**
 * Note under a required element's disabled toggle.
 *
 * @param {Object} template Card template item.
 * @return {string} Note.
 */
export const requiredNote = ( template ) =>
	sprintf(
		/* translators: %s: card style name, e.g. Overlay. */
		__(
			'%s cards always show this.',
			'salemint-product-slider-blocks-for-woocommerce'
		),
		template.label
	);

export const findEffect = ( id ) =>
	byId( settings.effects, id ) ||
	byId( settings.effects, settings.fallbackIds.effects ) || { id: 'slide' };

/**
 * Whether the effect shows one product at a time in this layout. Mirrors
 * Config::apply_effect().
 *
 * @param {Object} config Config.
 * @param {Object} layout Layout item.
 * @return {boolean} True for stacked effects in carousel-like layouts.
 */
export const isSingleSlide = ( config, layout ) =>
	!! findEffect( config.effect ).singleSlide &&
	layout.isSlider &&
	layout.id !== 'ticker';

export const hasSource = ( id ) => !! byId( settings.sources, id );

/**
 * Defaults with the block's set values on top, and empty per-device values
 * inherited, as Config::normalize() does.
 *
 * @param {Object} attributes Block attributes.
 * @param {Object} defaults   Schema defaults.
 * @return {Object} Config.
 */
export function mergeAttributes( attributes, defaults ) {
	const config = { ...defaults };
	Object.keys( attributes ).forEach( ( key ) => {
		if ( attributes[ key ] !== undefined && attributes[ key ] !== null ) {
			config[ key ] = attributes[ key ];
		}
	} );

	Object.entries( DEVICE_VALUES ).forEach(
		( [ key, { min, max, inherits } ] ) => {
			if ( inherits && attributes[ key ] === null ) {
				config[ key ] = Math.max(
					min,
					Math.min( max, config[ inherits ] )
				);
			}
		}
	);

	return config;
}

/**
 * Fallbacks of the slider settings both blocks share: effect, navigation and
 * arrow position. Changes `config`.
 *
 * @param {Object} config Config.
 * @param {Object} layout Layout registry item.
 */
export function applySliderFallbacks( config, layout ) {
	config.effect = findEffect( config.effect ).id;
	if ( isSingleSlide( config, layout ) ) {
		Object.assign( config, {
			columns: 1,
			columnsTablet: 1,
			columnsMobile: 1,
			peek: 0,
			peekMobile: 0,
			centerMode: false,
			freeMode: false,
		} );
	}

	// Mirrors Config::normalize_navigation() and the arrowsPosition enum.
	const navigation = config.navigation || DEFAULT_NAVIGATION;
	const registered = navigation.filter( ( id ) =>
		byId( settings.navigationTypes, id )
	);
	config.navigation = navigation;
	if ( registered.length !== navigation.length ) {
		config.navigation = registered.length ? registered : DEFAULT_NAVIGATION;
	}
	if (
		settings.arrowPositions.length &&
		! settings.arrowPositions.some(
			( item ) => item.value === config.arrowsPosition
		)
	) {
		config.arrowsPosition = 'sides-inside';
	}
}

/**
 * The config the PHP Renderer would use: defaults, registry fallbacks and
 * template default elements, mirroring Config::normalize().
 *
 * @param {Object} attributes Block attributes.
 * @return {Object} `config`, `layout` and `template`.
 */
export function resolveConfig( attributes ) {
	const config = mergeAttributes( attributes, settings.defaults );

	const layout = findLayout( config.layout );
	config.layout = layout.id;
	if ( ! hasSource( config.source ) ) {
		config.source = settings.fallbackIds.sources;
	}
	if ( ! byId( settings.paginationTypes, config.pagination ) ) {
		config.pagination = settings.fallbackIds.pagination_types;
	}
	const template = findCardTemplate( config.cardTemplate );
	config.cardTemplate = template.id;

	applySliderFallbacks( config, layout );

	const known = new Set( settings.cardElements.map( ( el ) => el.id ) );
	const elements = ( config.elements || [] ).filter( ( id ) =>
		known.has( id )
	);
	config.elements = elements.length
		? elements
		: template.elements.filter( ( id ) => known.has( id ) );

	// Off for the store means off on every block.
	config.quickView = !! config.quickView && settings.quickView.enabled;

	return { config, layout, template };
}

/**
 * The subset of the config that changes the product query.
 *
 * @param {Object} config Effective config.
 * @return {Object} Query config.
 */
export const queryConfig = ( config ) =>
	settings.queryKeys.reduce( ( query, key ) => {
		if ( config[ key ] !== undefined ) {
			query[ key ] = config[ key ];
		}
		return query;
	}, {} );
