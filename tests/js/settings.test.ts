import { describe, expect, it } from 'vitest';
import { fromHm, getPath, hm, setPath } from '../../js/admin/settings/path';
import { esc } from '../../js/shared/html';

describe( 'settings paths', () => {
	it( 'reads a value and gives undefined for a missing one', () => {
		const s = { services: [ { label: { en: 'A' } } ] };
		expect( getPath( s, 'services.0.label.en' ) ).toBe( 'A' );
		expect( getPath( s, 'services.3.label.en' ) ).toBeUndefined();
	} );

	it( 'makes lists and objects on the way', () => {
		const s: Record< string, unknown > = {
			schedule: { days: { 1: null } },
		};
		setPath( s, 'schedule.days.1.0', 9 );
		setPath( s, 'options.0.choices.1.id', 'x' );
		expect( s ).toEqual( {
			schedule: { days: { 1: [ 9 ] } },
			options: [ { choices: [ undefined, { id: 'x' } ] } ],
		} );
	} );

	it( 'turns hours into a time and back', () => {
		expect( hm( 9.5 ) ).toBe( '09:30' );
		expect( hm( 18 ) ).toBe( '18:00' );
		expect( hm( '' ) ).toBe( '' );
		expect( fromHm( '15:45' ) ).toBe( 15.75 );
		expect( fromHm( '' ) ).toBeNull();
	} );
} );

describe( 'HTML', () => {
	it( 'escapes text for HTML', () => {
		expect( esc( '<a href="x">&</a>' ) ).toBe(
			'&lt;a href=&quot;x&quot;&gt;&amp;&lt;/a&gt;'
		);
		expect( esc( null ) ).toBe( '' );
		expect( esc( 0 ) ).toBe( '0' );
	} );
} );
