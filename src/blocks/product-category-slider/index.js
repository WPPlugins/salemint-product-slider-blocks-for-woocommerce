/**
 * Product Category Slider block (spec 13). Dynamic: `save` returns null and
 * the front end is rendered by render.php through the shared PHP Renderer.
 * The front-end styles are the product slider's stylesheet.
 */
import { registerBlockType } from '@wordpress/blocks';

import metadata from './block.json';
import Edit from './edit';
import { editorApi } from './previews';
import '../product-slider/editor.scss';

window.salemint = window.salemint || {};
window.salemint.productSlider = window.salemint.productSlider || {};
window.salemint.productSlider.editor = Object.assign(
	window.salemint.productSlider.editor || {},
	editorApi
);

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );
