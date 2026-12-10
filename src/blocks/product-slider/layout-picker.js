/**
 * Visual layout picker: one thumbnail per registered layout, Pro layouts
 * included, then a "More layouts in Pro" link when Pro isn't active and a
 * Pro URL is configured (spec 03 §2, pro 00). Used by the setup
 * placeholder and the Layout panel.
 */
import { ExternalLink } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

import OptionPicker from './option-picker';
import { getLayoutThumbnail } from './previews';
import { settings } from './settings';

const box = ( x, y, w, h, key ) => (
	<rect key={ key } x={ x } y={ y } width={ w } height={ h } rx="1.5" />
);

const THUMBNAILS = {
	carousel: (
		<>
			{ box( 9, 6, 9, 20 ) }
			{ box( 20, 6, 9, 20 ) }
			{ box( 31, 6, 9, 20 ) }
			<path d="M5 13l-2.5 3L5 19M43 13l2.5 3L43 19" fill="none" />
		</>
	),
	grid: (
		<>
			{ [ 4, 17, 30 ].map( ( x ) => box( x, 3, 11, 12, `a${ x }` ) ) }
			{ [ 4, 17, 30 ].map( ( x ) => box( x, 17, 11, 12, `b${ x }` ) ) }
		</>
	),
	ticker: (
		<>
			{ box( 0, 8, 6, 16 ) }
			{ box( 9, 8, 9, 16 ) }
			{ box( 21, 8, 9, 16 ) }
			{ box( 33, 8, 9, 16 ) }
			{ box( 45, 8, 3, 16 ) }
			<path d="M30 29H14m3-2.5L14 29l3 2.5" fill="none" />
		</>
	),
};

function Thumbnail( { id } ) {
	return (
		<svg
			className="salemint-ps-layout-picker__thumb"
			viewBox="0 0 48 32"
			width="48"
			height="32"
			aria-hidden="true"
			focusable="false"
		>
			{ THUMBNAILS[ id ] ||
				getLayoutThumbnail( id ) ||
				box( 6, 4, 36, 24 ) }
		</svg>
	);
}

/**
 * @param {Object}               props          Props.
 * @param {string|undefined}     props.value    Selected layout id; none in the
 *                                              setup placeholder.
 * @param {(id: string) => void} props.onChange Called with a layout id.
 * @param {Object[]}             [props.items]  Layouts to offer.
 * @return {Element} Picker.
 */
export default function LayoutPicker( {
	value,
	onChange,
	items = settings.layouts,
} ) {
	return (
		<div className="salemint-ps-layout-picker">
			<OptionPicker
				label={ __(
					'Layout',
					'salemint-product-slider-blocks-for-woocommerce'
				) }
				items={ items }
				value={ value }
				onChange={ onChange }
				thumbnail={ ( id ) => <Thumbnail id={ id } /> }
			/>
			{ settings.proLayoutsUrl && items === settings.layouts && (
				<ExternalLink
					className="salemint-ps-layout-picker__pro"
					href={ settings.proLayoutsUrl }
				>
					{ __(
						'More layouts in Pro',
						'salemint-product-slider-blocks-for-woocommerce'
					) }
				</ExternalLink>
			) }
		</div>
	);
}
