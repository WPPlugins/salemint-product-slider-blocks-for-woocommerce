/**
 * Static editor preview of the slider, mirroring the PHP markup. The
 * carousel doesn't move in the editor (arrows shown but disabled), so it
 * never fights block selection (spec 00, "Blocks").
 */
import { getColorClassName } from '@wordpress/block-editor';
import { Fragment } from '@wordpress/element';
import { applyFilters } from '@wordpress/hooks';
import { __, sprintf } from '@wordpress/i18n';

import {
	getCardTemplatePreview,
	getLayoutPreview,
	getNavigationPreview,
} from './previews';
import { PRESET_PREFIX, settings } from './settings';

/**
 * Mirrors Renderer::css_value(): `var:preset|color|primary` as its custom
 * property. Core names the property after the kebab-cased slug, as it does
 * the color's class name (`has-primary-color`).
 *
 * @param {string} value Color or length.
 * @return {string|undefined} CSS value; undefined when not set.
 */
const cssValue = ( value ) => {
	if ( ! value?.startsWith( PRESET_PREFIX ) ) {
		return value || undefined;
	}
	const slug = getColorClassName(
		'color',
		value.slice( PRESET_PREFIX.length )
	).replace( /^has-|-color$/g, '' );
	return `var(--wp--preset--color--${ slug })`;
};

const cardBorder = ( { cardBorderWidth: width, cardBorderColor: color } ) =>
	width || color
		? `${ width || '1px' } solid ${ cssValue( color ) || 'currentColor' }`
		: undefined;

const cssVars = ( config ) => ( {
	'--salemint-ps-cols': config.columns,
	'--salemint-ps-cols-t': config.columnsTablet,
	'--salemint-ps-cols-m': config.columnsMobile,
	'--salemint-ps-gap': `${ config.gap }px`,
	'--salemint-ps-gap-t': `${ config.gapTablet }px`,
	'--salemint-ps-gap-m': `${ config.gapMobile }px`,
	'--salemint-ps-image-ratio': config.imageAspectRatio,
	'--salemint-ps-image-fit': config.imageFit,
	'--salemint-ps-title-lines': config.titleLines || 'none',
	// Same list as Renderer::CARD_PROPERTIES.
	'--salemint-ps-card-bg': cssValue( config.cardBackground ),
	'--salemint-ps-card-radius': cssValue( config.cardBorderRadius ),
	'--salemint-ps-card-padding': cssValue( config.cardPadding ),
	'--salemint-ps-button-bg': cssValue( config.buttonBackground ),
	'--salemint-ps-button-color': cssValue( config.buttonColor ),
	'--salemint-ps-price-color': cssValue( config.priceColor ),
	'--salemint-ps-badge-bg': cssValue( config.saleBadgeBackground ),
	'--salemint-ps-card-border': cardBorder( config ),
	// Same list as Renderer::NAVIGATION_COLORS.
	'--salemint-ps-arrow-color': cssValue( config.arrowsColor ),
	'--salemint-ps-arrow-bg': cssValue( config.arrowsBackground ),
	'--salemint-ps-arrow-hover-color': cssValue( config.arrowsHoverColor ),
	'--salemint-ps-arrow-hover-bg': cssValue( config.arrowsHoverBackground ),
	'--salemint-ps-dot-color': cssValue( config.dotsColor ),
	'--salemint-ps-dot-active-color': cssValue( config.dotsActiveColor ),
	'--salemint-ps-arrow-size':
		config.arrowsSize === 40 ? undefined : `${ config.arrowsSize }px`,
	'--salemint-ps-center-peek': config.centerMode
		? `${ config.centerPeek }px`
		: undefined,
} );

/**
 * Mirrors Renderer::peek_properties().
 *
 * @param {Object} config Effective config.
 * @param {number} total  Number of cards.
 * @return {Object} Custom properties.
 */
const peekVars = ( config, total ) => {
	const value = ( peek, columns ) =>
		peek > 0 && total > columns ? peek : undefined;
	return {
		'--salemint-ps-peek': value( config.peek, config.columns ),
		'--salemint-ps-peek-t': value( config.peek, config.columnsTablet ),
		'--salemint-ps-peek-m': value(
			config.peekMobile,
			config.columnsMobile
		),
	};
};

const Arrow = ( { direction, categories, config } ) => {
	const labels = categories
		? {
				prev: __(
					'Previous categories',
					'salemint-product-slider-blocks-for-woocommerce'
				),
				next: __(
					'Next categories',
					'salemint-product-slider-blocks-for-woocommerce'
				),
			}
		: {
				prev: __(
					'Previous products',
					'salemint-product-slider-blocks-for-woocommerce'
				),
				next: __(
					'Next products',
					'salemint-product-slider-blocks-for-woocommerce'
				),
			};
	// Mirrors the salemint_product_slider_arrow_icon PHP filter.
	const icon = applyFilters(
		'salemint.productSlider.arrowIcon',
		<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true">
			<path
				d={ direction === 'prev' ? 'M15 6l-6 6 6 6' : 'M9 6l6 6-6 6' }
				fill="none"
				stroke="currentColor"
				strokeWidth="2"
				strokeLinecap="round"
				strokeLinejoin="round"
			/>
		</svg>,
		direction,
		config
	);
	return (
		<button
			type="button"
			className={ `salemint-ps__arrow salemint-ps__nav salemint-ps__arrow--${ direction }` }
			aria-label={ labels[ direction ] }
			disabled
		>
			{ icon }
		</button>
	);
};

/**
 * The dots of the first page, as the view module would build them for the
 * desktop columns.
 *
 * @param {Object} props       Props.
 * @param {number} props.pages Number of pages.
 */
function Dots( { pages } ) {
	if ( pages < 2 ) {
		return null;
	}
	const size = pages > 10 ? 7 : pages;
	return (
		<div className="salemint-ps__dots salemint-ps__nav" aria-hidden="true">
			{ Array.from( { length: size }, ( unused, i ) => (
				<button
					key={ i }
					type="button"
					className={
						size < pages && i === size - 1
							? 'salemint-ps__dot is-small'
							: 'salemint-ps__dot'
					}
					aria-current={ i === 0 ? 'true' : undefined }
					tabIndex={ -1 }
					disabled
				/>
			) ) }
		</div>
	);
}

/**
 * Mirrors Pagination::numbers(): at most `range` numbers, with null for a
 * gap.
 *
 * @param {number} page  Current page.
 * @param {number} pages Number of pages.
 * @param {number} range Maximum visible numbers.
 * @return {Array<number|null>} Numbers.
 */
export function pageNumbers( page, pages, range = 7 ) {
	range = Math.max( 5, range );
	if ( pages <= range ) {
		return Array.from(
			{ length: Math.max( 0, pages ) },
			( _, i ) => i + 1
		);
	}
	const span = range - 2;
	let start = Math.max( 2, page - Math.floor( ( span - 1 ) / 2 ) );
	let end = start + span - 1;
	if ( end > pages - 1 ) {
		end = pages - 1;
		start = end - span + 1;
	}
	const numbers = [ 1 ];
	if ( start > 2 ) {
		numbers.push( null );
	}
	for ( let i = start; i <= end; i++ ) {
		numbers.push( i );
	}
	if ( end < pages - 1 ) {
		numbers.push( null );
	}
	numbers.push( pages );
	return numbers;
}

/**
 * Static mirror of templates/parts/pagination-numbers.php, on page 1.
 * Other pagination types (Pro) show nothing in the preview.
 *
 * @param {Object} props        Props.
 * @param {Object} props.config Effective config.
 * @param {number} props.pages  Number of pages.
 */
function PaginationPreview( { config, pages } ) {
	if ( config.pagination !== 'numbers' || pages < 2 ) {
		return null;
	}
	return (
		<nav
			className="salemint-ps__pagination salemint-ps__pagination--numbers"
			aria-label={ __(
				'Product pages',
				'salemint-product-slider-blocks-for-woocommerce'
			) }
		>
			<span
				className="salemint-ps__page salemint-ps__page--prev"
				aria-disabled="true"
			>
				‹
			</span>
			{ pageNumbers( 1, pages ).map( ( number, i ) =>
				number === null ? (
					<span
						key={ `gap-${ i }` }
						className="salemint-ps__page salemint-ps__page--gap"
						aria-hidden="true"
					>
						…
					</span>
				) : (
					<span
						key={ number }
						className="salemint-ps__page"
						aria-current={ number === 1 ? 'page' : undefined }
					>
						{ number }
					</span>
				)
			) }
			<span className="salemint-ps__page salemint-ps__page--next">›</span>
		</nav>
	);
}

/**
 * The pause button of the ticker and of autoplay, shown but disabled: the
 * editor preview is static.
 */
const PauseButton = () => (
	<button type="button" className="salemint-ps__toggle" disabled>
		<svg
			className="salemint-ps__toggle-icon"
			viewBox="0 0 24 24"
			width="16"
			height="16"
			aria-hidden="true"
		>
			<path d="M7 5h3v14H7zM14 5h3v14h-3z" fill="currentColor" />
		</svg>
		<span className="salemint-ps__toggle-label">
			{ __( 'Pause', 'salemint-product-slider-blocks-for-woocommerce' ) }
		</span>
	</button>
);

/**
 * Static mirror of templates/layouts/partials/tabs.php. The tabs can be
 * clicked, to preview each one.
 *
 * @param {Object}               props           Props.
 * @param {Object}               props.config    Effective config.
 * @param {Object[]}             props.tabs      `id` and `label` from the
 *                                               REST route.
 * @param {number}               props.activeTab Selected tab id.
 * @param {(id: number) => void} props.onTab     Called with the clicked id.
 */
function TabRow( { config, tabs, activeTab, onTab } ) {
	const label = __(
		'Product categories',
		'salemint-product-slider-blocks-for-woocommerce'
	);
	return (
		<div
			className={ `salemint-ps__filters salemint-ps__filters--${ config.tabsStyle } salemint-ps__filters--${ config.tabsAlign }` }
		>
			<div
				className="salemint-ps__tabs"
				role="tablist"
				aria-label={ label }
			>
				{ tabs.map( ( tab ) => (
					// The front end's tabs are links; here they only switch.
					// eslint-disable-next-line jsx-a11y/anchor-is-valid
					<a
						key={ tab.id }
						className="salemint-ps__tab"
						role="tab"
						href="#"
						aria-selected={ tab.id === activeTab }
						onClick={ ( event ) => {
							event.preventDefault();
							onTab( tab.id );
						} }
					>
						{ tab.label }
					</a>
				) ) }
			</div>
			{ config.tabsMobile === 'select' && (
				<select
					className="salemint-ps__tabs-select"
					aria-label={ label }
					value={ activeTab }
					onChange={ ( event ) =>
						onTab( Number( event.target.value ) )
					}
				>
					{ tabs.map( ( tab ) => (
						<option key={ tab.id } value={ tab.id }>
							{ tab.label }
						</option>
					) ) }
				</select>
			) }
		</div>
	);
}

export function Heading( { config } ) {
	if ( ! config.heading?.trim() ) {
		return null;
	}
	const level = Math.min( 6, Math.max( 2, config.headingLevel || 2 ) );
	const Tag = `h${ level }`;
	return <Tag className="salemint-ps__heading">{ config.heading }</Tag>;
}

/**
 * @param {Object}                    props              Props.
 * @param {Object}                    props.config       Effective config.
 * @param {Object}                    props.layout       Layout registry item.
 * @param {Object[]}                  props.items        Products from the REST route, or
 *                                                       skeleton placeholders when loading.
 * @param {boolean}                   props.loading      Show skeleton cards.
 * @param {number}                    props.pages        Number of pages, for grid pagination.
 * @param {string}                    props.device       The editor's device preview: Desktop,
 *                                                       Tablet or Mobile.
 * @param {?Object[]}                 props.tabs         Filter tabs, null without.
 * @param {number}                    props.activeTab    Selected tab id.
 * @param {(id: number) => void}      props.onTab        Called with a clicked tab id.
 * @param {string}                    props.emptyMessage Text of an empty tab.
 * @param {boolean}                   props.switching    A tab's products are loading.
 * @param {(item: Object) => Element} [props.renderCard] Renders one item instead of
 *                                                       the product card template.
 */
export default function Preview( {
	config,
	layout,
	items,
	loading,
	pages = 1,
	device = 'Desktop',
	tabs = null,
	activeTab,
	onTab,
	emptyMessage,
	switching = false,
	renderCard,
} ) {
	const categories = config.type === 'category';
	const tabEmpty = !! tabs && ! loading && ! items.length;
	const Card = getCardTemplatePreview( config.cardTemplate );
	const cards = items.map( ( product, i ) =>
		loading ? (
			<div
				key={ i }
				className="salemint-ps__card salemint-ps-skeleton"
				aria-hidden="true"
			>
				<div className="salemint-ps-skeleton__image" />
				<div className="salemint-ps-skeleton__line" />
				<div className="salemint-ps-skeleton__line is-short" />
			</div>
		) : (
			( renderCard?.( product ) ?? (
				<Card
					key={ product.id }
					product={ product }
					config={ config }
				/>
			) )
		)
	);

	// Layouts that group or wrap the cards (registerLayoutPreview()).
	const custom =
		( ! loading &&
			getLayoutPreview( layout.id )?.( {
				config,
				layout,
				items,
				cards,
			} ) ) ||
		{};
	const slides = custom.slides || cards;

	const isTicker = layout.id === 'ticker';
	const paginated =
		( layout.supports || [] ).includes( 'pagination' ) &&
		config.pagination !== 'none';
	const canMove =
		layout.isSlider &&
		! isTicker &&
		! loading &&
		slides.length >
			Math.min(
				config.columns,
				config.columnsTablet,
				config.columnsMobile
			);
	const showToggle =
		config.pauseButton && ( isTicker || ( canMove && config.autoplay ) );
	// Nothing when everything fits on the previewed device.
	const columns =
		config[
			{ Tablet: 'columnsTablet', Mobile: 'columnsMobile' }[ device ] ||
				'columns'
		];
	const dotPages = Math.ceil( slides.length / columns );
	const shows = ( id ) =>
		canMove && dotPages > 1 && config.navigation.includes( id );
	const showArrows = shows( 'arrows' );
	// Types the block doesn't know (registerNavigationPreview()).
	const navigation = config.navigation
		.filter( ( id ) => shows( id ) && getNavigationPreview( id ) )
		.map( ( id ) => ( {
			id,
			slots:
				getNavigationPreview( id )( {
					config,
					items,
					slides: slides.length,
					pages: dotPages,
				} ) || {},
		} ) );
	const navigationSlot = ( slot ) =>
		navigation.map( ( item ) => (
			<Fragment key={ item.id }>{ item.slots[ slot ] }</Fragment>
		) );

	const wrap = custom.wrap || ( ( body ) => body );

	const className = [
		'salemint-ps',
		`salemint-ps--${ layout.id }`,
		categories
			? `salemint-ps--categories salemint-ps--category-${ config.categoryTemplate }`
			: `salemint-ps--card-${ config.cardTemplate }`,
		config.alignItems === 'center' ? 'salemint-ps--align-center' : '',
		layout.isSlider && layout.id !== 'ticker' && config.centerMode
			? 'salemint-ps--center'
			: '',
		showArrows ? `salemint-ps--arrows-${ config.arrowsPosition }` : '',
		showArrows ? `salemint-ps--arrows-${ config.arrowsStyle }` : '',
		shows( 'dots' ) ? `salemint-ps--dots-${ config.dotsStyle }` : '',
		'is-ready',
		settings.breakpointClass,
		loading ? 'is-loading' : '',
		tabs ? 'salemint-ps--tabbed' : '',
		tabs && config.tabsMobile === 'select'
			? 'salemint-ps--tabs-select'
			: '',
		tabEmpty ? 'salemint-ps--tab-empty' : '',
		tabs && switching ? 'is-switching' : '',
	]
		.filter( Boolean )
		.join( ' ' );

	return (
		<div
			className={ className }
			style={ {
				...cssVars( config ),
				...( layout.isSlider && ! isTicker
					? peekVars( config, slides.length )
					: {} ),
			} }
			role="region"
			aria-label={
				config.heading?.trim() ||
				( categories
					? __(
							'Product categories',
							'salemint-product-slider-blocks-for-woocommerce'
						)
					: __(
							'Products',
							'salemint-product-slider-blocks-for-woocommerce'
						) )
			}
			aria-busy={ loading || undefined }
		>
			<Heading config={ config } />
			{ tabs && (
				<TabRow
					config={ config }
					tabs={ tabs }
					activeTab={ activeTab }
					onTab={ onTab }
				/>
			) }
			<div
				className={ tabs ? 'salemint-ps__panel' : undefined }
				role={ tabs ? 'tabpanel' : undefined }
			>
				{ wrap(
					<>
						{ custom.body ??
							( layout.isSlider ? (
								<div className="salemint-ps__viewport">
									{ showArrows && (
										<Arrow
											direction="prev"
											categories={ categories }
											config={ config }
										/>
									) }
									{ navigationSlot( 'before' ) }
									<div
										className={
											isTicker
												? 'salemint-ps__track salemint-ps__track--ticker'
												: 'salemint-ps__track'
										}
									>
										{ slides.map( ( card, i ) => (
											<div
												key={ i }
												className="salemint-ps__slide"
												role="group"
												aria-roledescription={ __(
													'slide',
													'salemint-product-slider-blocks-for-woocommerce'
												) }
												aria-label={ sprintf(
													/* translators: 1: slide position, 2: number of slides. */
													__(
														'%1$d of %2$d',
														'salemint-product-slider-blocks-for-woocommerce'
													),
													i + 1,
													slides.length
												) }
											>
												{ card }
											</div>
										) ) }
									</div>
									{ showArrows && (
										<Arrow
											direction="next"
											categories={ categories }
											config={ config }
										/>
									) }
									{ navigationSlot( 'after' ) }
								</div>
							) : (
								<ul className="salemint-ps__grid">
									{ slides.map( ( card, i ) => (
										<li
											key={ i }
											className="salemint-ps__item"
										>
											{ card }
										</li>
									) ) }
								</ul>
							) ) }
						{ shows( 'dots' ) && <Dots pages={ dotPages } /> }
						{ navigationSlot( 'below' ) }
						{ showToggle && <PauseButton /> }
					</>
				) }
				{ paginated && ! loading && (
					<PaginationPreview
						config={ config }
						pages={
							config.maxPages > 0
								? Math.min( pages, config.maxPages )
								: pages
						}
					/>
				) }
				{ tabEmpty && (
					<p className="salemint-ps__empty salemint-ps__tab-empty">
						{ emptyMessage }
					</p>
				) }
			</div>
		</div>
	);
}
