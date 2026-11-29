import { defineConfig } from 'vitest/config';

// Only the tests of the scripts: vendor/ and node_modules/ hold tests of other projects.
export default defineConfig( {
	test: {
		include: [ 'tests/js/**/*.test.ts' ],
		environment: 'node',
	},
} );
