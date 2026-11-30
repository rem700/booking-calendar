import { describe, expect, it } from 'vitest';
/* The price in the form: the same cases as tests/unit/Pricing/PriceCalculatorTest.php. */
import { priceAmount, recapParts } from '../../js/booking/price';
import { money } from '../../js/booking/format';
import type {
	BookingConfig,
	BookingState,
	Option,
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

const config = {
	t: {
		h_unit: 'h',
		min_unit: 'min',
		prep_short: 'prep {prep}',
		wd: [],
		months: [],
	},
	services: [ choice( 'standard', 50 ), choice( 'free', 0 ) ],
	packages: [
		{ ...choice( 'p10', 400 ), hours: 10, price: 400, locations: [] },
		{ ...choice( 'p0', 0 ), hours: 5, price: 0, locations: [] },
	],
	locations: [ choice( 'hall-a' ), choice( 'hall-b' ) ],
	options: [
		option( { id: 'light', price: 10 } ),
		option( { id: 'assistant', price: 15.5, per_hour: true } ),
		option( {
			id: 'bg',
			type: 'choice',
			choices: [ choice( 'white' ), choice( 'chroma', 20 ) ],
		} ),
		option( { id: 'smoke', price: 5, locations: [ 'hall-b' ] } ),
	],
	prep: 0,
} as unknown as BookingConfig;

const state = ( over: Partial< BookingState > ): BookingState => ( {
	service: 'standard',
	location: 'hall-a',
	hours: 2,
	pack: '',
	opts: {},
	slang: '',
	date: '',
	time: '',
	...over,
} );

describe( 'priceAmount', () => {
	it( 'counts the price per hour', () => {
		expect( priceAmount( config, state( {} ) ) ).toBe( 100 );
	} );

	it( 'has no price without a priced service or package', () => {
		expect(
			priceAmount(
				config,
				state( { service: 'free', opts: { light: '1' } } )
			)
		).toBeNull();
		expect(
			priceAmount( config, state( { service: 'unknown' } ) )
		).toBeNull();
	} );

	it( 'takes the package price instead of the price per hour', () => {
		expect(
			priceAmount( config, state( { hours: 10, pack: 'p10' } ) )
		).toBe( 400 );
	} );

	it( 'counts a package without a price at the price of the service', () => {
		expect( priceAmount( config, state( { hours: 5, pack: 'p0' } ) ) ).toBe(
			250
		);
	} );

	it( 'adds options once or per hour', () => {
		const opts = { light: '1', assistant: '1', bg: 'chroma' };
		expect( priceAmount( config, state( { opts } ) ) ).toBe(
			100 + 10 + 31 + 20
		);
		expect(
			priceAmount( config, state( { hours: 10, pack: 'p10', opts } ) )
		).toBe( 400 + 10 + 155 + 20 );
	} );

	it( 'adds nothing for an unticked option, an unknown choice or an option of another location', () => {
		expect(
			priceAmount(
				config,
				state( { opts: { light: '0', bg: 'neon', smoke: '1' } } )
			)
		).toBe( 100 );
		expect(
			priceAmount(
				config,
				state( { location: 'hall-b', opts: { smoke: '1' } } )
			)
		).toBe( 105 );
	} );

	it( 'rounds to cents', () => {
		expect( priceAmount( config, state( { hours: 1.0333333 } ) ) ).toBe(
			51.67
		);
	} );
} );

describe( 'money', () => {
	it( 'groups thousands and puts the currency with a no-break space', () => {
		expect(
			money(
				{ currency: '€', before: false, dec: ',', thou: '.' },
				1234.5
			)
		).toBe( '1.234,50 €' );
		expect(
			money(
				{ currency: '$', before: true, dec: '.', thou: ',' },
				1000000
			)
		).toBe( '$ 1,000,000' );
		expect( money( undefined, 12 ) ).toBe( '12' );
	} );
} );

describe( 'recapParts', () => {
	it( 'names the location, the choices, the length and the options that are on', () => {
		const st = state( {
			location: 'hall-b',
			hours: 1.5,
			opts: { light: '1', bg: 'chroma', smoke: '1' },
		} );
		expect( recapParts( { ...config, prep: 30 }, st ) ).toEqual( [
			'hall-b',
			'bg: chroma',
			'1 h 30 min (prep 30 min)',
			'light',
			'smoke',
		] );
	} );
} );
