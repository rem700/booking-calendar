import { describe, expect, it } from 'vitest';
import { contrast, fullHex } from '../../js/admin/settings/contrast';
import { fieldList, fieldShown } from '../../js/booking/fields';
import type { BookingConfig, BookingState } from '../../js/booking/types';

describe( 'colours', () => {
	it( 'reads short and full codes', () => {
		expect( fullHex( '#ABC' ) ).toBe( '#aabbcc' );
		expect( fullHex( '123456' ) ).toBe( '#123456' );
		expect( fullHex( 'red' ) ).toBe( '' );
	} );

	it( 'counts the contrast', () => {
		expect( contrast( '#000', '#fff' ) ).toBeCloseTo( 21 );
		expect( contrast( '#777777', '#ffffff' ) ).toBeLessThan( 4.5 );
	} );
} );

describe( 'fields of the form', () => {
	const config = ( custom: unknown[] ) =>
		( {
			t: {},
			fields: {
				phone: true,
				message: false,
				details: { on: false },
				slang: [],
				custom,
			},
		} ) as unknown as BookingConfig;
	const chosen = ( service: string, location: string ) =>
		( { service, location } ) as BookingState;

	it( 'leaves out what is switched off', () => {
		const C = config( [ { id: 'a', label: 'A' } ] );
		expect( fieldList( C ).map( ( f ) => f.name ) ).toEqual( [
			'name',
			'email',
			'phone',
			'x-a',
		] );
	} );

	it( 'shows an own field only where it belongs', () => {
		const C = config( [
			{ id: 'a', label: 'A', services: [ 'pro' ], locations: [ 'x' ] },
		] );
		expect( fieldShown( C, chosen( 'pro', 'x' ), 'x-a' ) ).toBe( true );
		expect( fieldShown( C, chosen( 'pro', 'y' ), 'x-a' ) ).toBe( false );
		expect( fieldShown( C, chosen( 'std', 'x' ), 'x-a' ) ).toBe( false );
		expect( fieldShown( C, chosen( 'std', 'y' ), 'email' ) ).toBe( true );
	} );
} );
