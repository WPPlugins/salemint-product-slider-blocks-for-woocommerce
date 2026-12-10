/**
 * Extends `@wordpress/scripts`: blocks come from src/blocks/<name>/block.json,
 * and the front-end view module is an explicit entry so it is registered
 * once under the id `@salemint/product-slider` (Pro imports it by that id).
 */
const path = require( 'path' );
const [
	scriptConfig,
	moduleConfig,
] = require( '@wordpress/scripts/config/webpack.config' );

module.exports = [
	scriptConfig,
	{
		...moduleConfig,
		entry: () => ( {
			...moduleConfig.entry(),
			'view/index': path.resolve( __dirname, 'src/view/index.js' ),
		} ),
	},
];
