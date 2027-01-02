// The WordPress rules for the scripts in js/ and their tests.
const wordpress = require( '@wordpress/scripts/config/eslint.config.cjs' );

module.exports = [
	...wordpress,
	{
		ignores: [ 'assets/**', 'vendor/**', 'node_modules/**' ],
	},
	{
		// WordPress itself gives these scripts to the editor (js/types/wordpress.d.ts).
		settings: {
			'import/core-modules': [
				'@wordpress/block-editor',
				'@wordpress/blocks',
				'@wordpress/components',
				'@wordpress/element',
			],
		},
		rules: {
			// "x != null" is the short check for both null and undefined.
			eqeqeq: [ 'error', 'always', { null: 'ignore' } ],
			// The admin asks before deleting and sending, as WordPress does.
			'no-alert': 'off',
			// The types and names are in the signature; a comment says only what is not plain from them.
			'jsdoc/require-param': 'off',
		},
	},
];
