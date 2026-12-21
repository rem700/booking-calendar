/*
 * Builds js/*.ts into assets/*.js: the file names stay the same, so WordPress
 * finds the translations in languages/ and other sites keep loading assets/embed.js.
 */
const path = require( 'path' );
const defaults = require( '@wordpress/scripts/config/webpack.config' );

module.exports = {
	...defaults,
	entry: {
		booking: './js/booking/index.ts',
		admin: './js/admin/settings/index.ts',
		replies: './js/admin/replies.ts',
		instagram: './js/admin/instagram.ts',
		'embed-admin': './js/admin/embed.ts',
		embed: './js/embed/page.ts',
		'embed-frame': './js/embed/frame.ts',
		'form-preview': './js/admin/form-preview.ts',
	},
	output: {
		path: path.resolve( __dirname, 'assets' ),
		filename: '[name].js',
		clean: false,
	},
	devtool: false,
	// Only the plugin that lists the WordPress scripts each file needs (assets/*.asset.php).
	plugins: defaults.plugins.filter( ( p ) => p.constructor.name === 'DependencyExtractionWebpackPlugin' ),
};
