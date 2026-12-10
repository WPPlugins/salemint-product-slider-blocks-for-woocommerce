/**
 * The category slider's effective config, mirroring Config::normalize() for
 * `type: category`.
 */
import {
	applySliderFallbacks,
	findLayout,
	mergeAttributes,
	settings,
} from '../product-slider/settings';

/** Layouts a category slider can use (spec 13 §7). */
export const categoryLayouts = () =>
	settings.layouts.filter( ( { id } ) =>
		[ 'carousel', 'grid' ].includes( id )
	);

/**
 * @param {Object} attributes Block attributes.
 * @return {Object} `config` and `layout`.
 */
export function resolveCategoryConfig( attributes ) {
	const config = {
		...mergeAttributes( attributes, settings.category.defaults ),
		type: 'category',
	};

	if ( ! [ 'carousel', 'grid' ].includes( config.layout ) ) {
		config.layout = 'carousel';
	}
	const layout = findLayout( config.layout );

	if (
		! settings.category.templates.some(
			( { id } ) => id === config.categoryTemplate
		)
	) {
		config.categoryTemplate = 'tile';
	}

	applySliderFallbacks( config, layout );

	return { config, layout };
}

/**
 * The subset of the config that changes which categories show.
 *
 * @param {Object} config Effective config.
 * @return {Object} Query config.
 */
export const categoryQueryConfig = ( config ) =>
	Object.fromEntries(
		settings.category.queryKeys.map( ( key ) => [ key, config[ key ] ] )
	);
