import { describe, expect, it } from 'vitest';
import { formOptions, languageOptions } from '../../js/editor/options';

describe( 'the lists of the form block', () => {
	const forms = [
		{ id: 'main', name: 'Main' },
		{ id: 'props', name: 'Props' },
	];

	it( 'saves the main form as an empty value', () => {
		expect( formOptions( forms, '' ) ).toEqual( [
			{ value: '', label: 'Main' },
			{ value: 'props', label: 'Props' },
		] );
	} );

	it( 'keeps a form and a language that were deleted from the settings', () => {
		expect( formOptions( forms, 'old' ).at( -1 ) ).toEqual( {
			value: 'old',
			label: 'old',
		} );
		expect( languageOptions( [], 'hu', 'Auto' ) ).toEqual( [
			{ value: '', label: 'Auto' },
			{ value: 'hu', label: 'hu' },
		] );
	} );
} );
