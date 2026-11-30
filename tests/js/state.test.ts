import { describe, expect, it } from 'vitest';
import { initialState, parseQuery, preselection } from '../../js/booking/state';
import {
	apiUrl,
	dateLabel,
	endTime,
	fill,
	fmtMin,
} from '../../js/booking/format';
import type { BookingConfig, Texts } from '../../js/booking/types';

const c = ( id: string ) => ( { id, label: id, labels: {} } );
const config = {
	services: [ c( 'standard' ), c( 'big' ) ],
	locations: [ c( 'hall-a' ), c( 'hall-b' ) ],
	packages: [
		{ ...c( 'p5' ), hours: 5, price: 100, locations: [ 'hall-b' ] },
	],
	options: [
		{
			...c( 'video' ),
			type: 'yesno',
			default: '1',
			locations: [],
			choices: [],
			price: 0,
			per_hour: false,
			note: '',
		},
		{
			...c( 'ph' ),
			type: 'choice',
			default: 'ours',
			locations: [],
			choices: [ c( 'own' ), c( 'ours' ) ],
			price: 0,
			per_hour: false,
			note: '',
		},
	],
	durations: [ 1, 2, 0.5 ],
	duration: 1,
	slang: 'en',
} as unknown as BookingConfig;

describe( 'preselection', () => {
	it( 'reads the page address', () => {
		expect( parseQuery( '?service=big&msg=a+b%20c&flag' ) ).toEqual( {
			service: 'big',
			msg: 'a b c',
			flag: '',
		} );
	} );

	it( 'takes BKB_PREFILL only when the address names no service', () => {
		expect( preselection( '?h=2', 'service=big' ) ).toEqual( {
			service: 'big',
		} );
		expect( preselection( '?pkg=standard', { service: 'big' } ) ).toEqual( {
			pkg: 'standard',
		} );
		expect( preselection( '?h=2', undefined ) ).toEqual( { h: '2' } );
	} );
} );

describe( 'initialState', () => {
	it( 'starts with the first or the default choices', () => {
		expect( initialState( config, {} ) ).toEqual( {
			service: 'standard',
			location: 'hall-a',
			hours: 1,
			pack: '',
			opts: { video: '1', ph: 'ours' },
			slang: 'en',
			date: '',
			time: '',
		} );
	} );

	it( 'takes known choices from the address and leaves unknown ones', () => {
		const st = initialState( config, {
			pkg: 'big',
			loc: 'hall-b',
			h: '0.5',
			video: '0',
			ph: 'neon',
		} );
		expect( [
			st.service,
			st.location,
			st.hours,
			st.opts.video,
			st.opts.ph,
		] ).toEqual( [ 'big', 'hall-b', 0.5, '0', 'ours' ] );
		expect(
			initialState( config, { service: 'nope', hours: '7' } ).service
		).toBe( 'standard' );
		expect( initialState( config, { hours: '7' } ).hours ).toBe( 1 );
	} );

	it( 'takes a package only where it is offered', () => {
		expect(
			initialState( config, { location: 'hall-b', pack: 'p5' } )
		).toMatchObject( { pack: 'p5', hours: 5 } );
		expect(
			initialState( config, { location: 'hall-a', pack: 'p5' } )
		).toMatchObject( { pack: '', hours: 1 } );
	} );
} );

describe( 'format', () => {
	const T = {
		h_unit: 'h',
		min_unit: 'min',
		wd: [ 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su' ],
	} as unknown as Texts;

	it( 'writes lengths, dates and end times', () => {
		expect( fmtMin( T, 150 ) ).toBe( '2 h 30 min' );
		expect( fmtMin( T, 45 ) ).toBe( '45 min' );
		expect( dateLabel( T, '2026-12-05' ) ).toBe( 'Sa, 05.12.2026' );
		expect( endTime( '23:00', 1.5, 30 ) ).toBe( '01:00' );
	} );

	it( 'fills placeholders and keeps unknown ones', () => {
		expect(
			fill( '{prep} of {total}, {x}', { prep: '30 min', total: 0 } )
		).toBe( '30 min of 0, {x}' );
	} );

	it( 'adds the query with "&" when the API address already has one', () => {
		expect(
			apiUrl( 'https://a.test/wp-json/bk-booking/v1/', 'slots', 'h=1' )
		).toBe( 'https://a.test/wp-json/bk-booking/v1/slots?h=1' );
		expect(
			apiUrl(
				'https://a.test/?rest_route=/bk-booking/v1/',
				'slots',
				'h=1'
			)
		).toBe( 'https://a.test/?rest_route=/bk-booking/v1/slots&h=1' );
		expect( apiUrl( 'https://a.test/v1/', 'request' ) ).toBe(
			'https://a.test/v1/request'
		);
	} );
} );
