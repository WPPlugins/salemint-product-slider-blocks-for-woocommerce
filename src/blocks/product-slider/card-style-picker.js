/**
 * Visual card template picker (spec 07 §8): one thumbnail per registered
 * template, in the theme's colors. Templates with a badge (Pro, pro 01)
 * are grouped under it, after Free's.
 */
import { useSettings } from '@wordpress/block-editor';
import { __ } from '@wordpress/i18n';

import OptionPicker from './option-picker';
import { getCardTemplateThumbnail } from './previews';
import { settings } from './settings';

const bar = ( x, y, width, fill, height = 3 ) => (
	<rect x={ x } y={ y } width={ width } height={ height } fill={ fill } />
);

const THUMBNAILS = {
	classic: ( { fg } ) => (
		<>
			<rect width="40" height="26" fill={ fg } opacity="0.25" />
			{ bar( 4, 30, 24, fg ) }
			{ bar( 4, 35, 14, fg ) }
			{ bar( 4, 41, 32, fg, 6 ) }
		</>
	),
	minimal: ( { fg } ) => (
		<>
			<rect width="40" height="32" fill={ fg } opacity="0.25" />
			{ bar( 8, 37, 24, fg ) }
			{ bar( 13, 43, 14, fg ) }
		</>
	),
	overlay: ( { fg } ) => (
		<>
			<rect width="40" height="50" fill={ fg } opacity="0.25" />
			<rect y="30" width="40" height="20" opacity="0.75" />
			{ bar( 4, 36, 24, '#fff' ) }
			{ bar( 4, 42, 14, '#fff' ) }
		</>
	),
};

/**
 * @param {Object}               props          Props.
 * @param {string}               props.value    Selected template id.
 * @param {(id: string) => void} props.onChange Called with a template id.
 * @return {Element} Picker.
 */
export default function CardStylePicker( { value, onChange } ) {
	const [ palette ] = useSettings( 'color.palette' );
	const color = ( slugs, fallback ) =>
		( palette || [] ).find( ( { slug } ) => slugs.includes( slug ) )
			?.color || fallback;

	const bg = color( [ 'base', 'background' ], '#fff' );
	const fg = color( [ 'contrast', 'foreground' ], '#1e1e1e' );

	return (
		<OptionPicker
			label={ __(
				'Card style',
				'salemint-product-slider-blocks-for-woocommerce'
			) }
			items={ settings.cardTemplates }
			groups={ __(
				'Free',
				'salemint-product-slider-blocks-for-woocommerce'
			) }
			value={ value }
			onChange={ onChange }
			thumbnail={ ( id ) => {
				const Thumbnail =
					THUMBNAILS[ id ] ||
					getCardTemplateThumbnail( id ) ||
					THUMBNAILS.classic;
				return (
					<svg
						className="salemint-ps-card-thumb"
						viewBox="0 0 40 50"
						width="40"
						height="50"
						style={ { background: bg } }
						aria-hidden="true"
						focusable="false"
					>
						<Thumbnail fg={ fg } />
					</svg>
				);
			} }
		/>
	);
}
