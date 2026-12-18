import { describe, expect, it } from 'vitest';
/* Price rules in the form: the same cases as tests/unit/Pricing/PriceRulesTest.php. */
import { priceAmount } from '../../js/booking/price';
import type {
	BookingConfig,
	BookingState,
	Option,
	PriceRule,
} from '../../js/booking/types';

const choice = ( id: string, price = 0 ) => ( {
	id,
	label: id,
	labels: {},
	price,
} );
const option = ( o: Partial< Option > & { id: string } ): Option => ( {
	label: o.id,
	labels: {},
	type: 'yesno',
	note: '',
	default: '0',
	locations: [],
	choices: [],
	price: 0,
	per_hour: false,
	...o,
} );
const rule = ( r: Partial< PriceRule > ): PriceRule => ( {
	target: 'service',
	option: '',
	choice: '',
	mode: 'percent',
	value: 0,
	services: [],
	locations: [],
	days: [],
	from: null,
	to: null,
	date_from: '',
	date_to: '',
	min_hours: 0,
	...r,
} );

const config = ( rules: PriceRule[], layout = 'all' ) =>
	( {
		layout,
		services: [ choice( 'standard', 50 ), choice( 'free', 0 ) ],
		packages: [
			{ ...choice( 'p5', 200 ), hours: 5, price: 200, locations: [] },
		],
		locations: [],
		options: [
			option( { id: 'light', price: 10 } ),
			option( { id: 'assistant', price: 20, per_hour: true } ),
			option( {
				id: 'bg',
				type: 'choice',
				choices: [ choice( 'white' ), choice( 'chroma', 30 ) ],
			} ),
		],
		rules,
	} ) as unknown as BookingConfig;

const state = ( over: Partial< BookingState > ): BookingState => ( {
	service: 'standard',
	location: '',
	hours: 2,
	pack: '',
	opts: {},
	slang: '',
	date: '',
	time: '',
	...over,
} );

describe( 'price rules', () => {
	it( 'adds a weekend percent once the day is known', () => {
		const C = config( [ rule( { days: [ 6, 7 ], value: 20 } ) ] );
		expect(
			priceAmount( C, state( { date: '2026-12-19', time: '10:00' } ) )
		).toBe( 120 );
		expect(
			priceAmount( C, state( { date: '2026-12-21', time: '10:00' } ) )
		).toBe( 100 );
		expect( priceAmount( C, state( {} ) ) ).toBe( 100 );
	} );

	it( 'counts each part of the session at its own price', () => {
		const C = config( [
			rule( { mode: 'set', value: 80, from: 18, to: 23 } ),
		] );
		expect(
			priceAmount( C, state( { date: '2026-12-21', time: '17:00' } ) )
		).toBe( 130 );
		expect(
			priceAmount(
				C,
				state( { date: '2026-12-21', time: '17:30', hours: 1 } )
			)
		).toBe( 65 );
	} );

	it( 'leaves out rules with a time in a form without a calendar', () => {
		const C = config(
			[ rule( { mode: 'set', value: 80, from: 0, to: 24 } ) ],
			'request'
		);
		expect(
			priceAmount( C, state( { date: '2026-12-21', time: '10:00' } ) )
		).toBe( 100 );
	} );

	it( 'goes past midnight', () => {
		const C = config( [
			rule( { mode: 'add', value: 10, from: 22, to: 6 } ),
		] );
		expect(
			priceAmount( C, state( { date: '2026-12-21', time: '21:00' } ) )
		).toBe( 110 );
	} );

	it( 'takes the first set price and adds up percents and sums', () => {
		const C = config( [
			rule( { mode: 'set', value: 40 } ),
			rule( { mode: 'set', value: 90 } ),
			rule( { value: 10 } ),
			rule( { value: 15 } ),
			rule( { mode: 'add', value: -5 } ),
		] );
		expect( priceAmount( C, state( {} ) ) ).toBe( 90 );
	} );

	it( 'checks the length, the dates and the service', () => {
		const C = config( [
			rule( { value: -10, min_hours: 3, services: [ 'standard' ] } ),
			rule( {
				value: 50,
				date_from: '2026-12-31',
				date_to: '2027-01-01',
			} ),
		] );
		expect( priceAmount( C, state( { hours: 3 } ) ) ).toBe( 135 );
		expect(
			priceAmount( C, state( { date: '2026-12-31', time: '12:00' } ) )
		).toBe( 150 );
		expect(
			priceAmount( C, state( { date: '2027-01-02', time: '12:00' } ) )
		).toBe( 100 );
	} );

	it( 'gives a price to a service without one, and keeps package prices', () => {
		const C = config( [
			rule( {
				mode: 'set',
				value: 25,
				services: [ 'free' ],
				days: [ 1 ],
			} ),
			rule( { value: 50, services: [ 'standard' ] } ),
		] );
		expect(
			priceAmount(
				C,
				state( { service: 'free', date: '2026-12-21', time: '10:00' } )
			)
		).toBe( 50 );
		expect(
			priceAmount(
				C,
				state( { service: 'free', date: '2026-12-22', time: '10:00' } )
			)
		).toBeNull();
		expect( priceAmount( C, state( { pack: 'p5', hours: 5 } ) ) ).toBe(
			200
		);
	} );

	it( 'changes option prices', () => {
		const C = config( [
			rule( {
				target: 'option',
				option: 'light',
				mode: 'set',
				value: 15,
				days: [ 6 ],
			} ),
			rule( {
				target: 'option',
				option: 'assistant',
				value: 50,
				from: 18,
			} ),
			rule( {
				target: 'option',
				option: 'bg',
				choice: 'chroma',
				mode: 'add',
				value: 5,
			} ),
		] );
		const opts = { light: '1', assistant: '1', bg: 'chroma' };
		expect(
			priceAmount(
				C,
				state( { opts, date: '2026-12-19', time: '17:00' } )
			)
		).toBe( 100 + 15 + 50 + 35 );
		expect(
			priceAmount(
				C,
				state( { opts: { bg: 'white' }, date: '2026-12-21' } )
			)
		).toBe( 100 );
	} );
} );
