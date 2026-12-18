import { byId, optOn } from './state';
import { fill, fmtH, fmtMin } from './format';
import type { BookingConfig, BookingState, PriceRule } from './types';

type Part = [ number | null, number ];

/** The time of day of a rule as [from, to] in hours, or null (PriceCalculator::span()). */
function span( r: PriceRule ): [ number, number ] | null {
	const f = r.from;
	const t = r.to;
	if (
		( f === null || f === undefined ) &&
		( t === null || t === undefined )
	) {
		return null;
	}
	const a = f === null || f === undefined ? 0 : Number( f );
	const b =
		t === null || t === undefined || Number( t ) === 0 ? 24 : Number( t );
	return a === b ? null : [ a, b ];
}

/** Day of the week of YYYY-MM-DD: 1 Monday … 7 Sunday. */
function weekday( date: string ): number {
	const p = date.split( '-' ).map( Number );
	const d = new Date(
		Date.UTC( p[ 0 ], p[ 1 ] - 1, p[ 2 ], 12 )
	).getUTCDay();
	return d === 0 ? 7 : d;
}

interface At {
	service: string;
	location: string;
	hours: number;
	date: string;
	start: number | null;
}

function applies( r: PriceRule, at: At, from: number | null ): boolean {
	const inList = ( l: string[] | undefined, v: string ) =>
		! l || ! l.length || l.map( String ).indexOf( v ) >= 0;
	if (
		! inList( r.services, at.service ) ||
		! inList( r.locations, at.location )
	) {
		return false;
	}
	if ( ( r.min_hours || 0 ) > at.hours ) {
		return false;
	}
	const df = r.date_from || '';
	const dt = r.date_to || '';
	const days = r.days || [];
	if ( ( df || dt || days.length ) && ! at.date ) {
		return false;
	}
	if ( ( df && at.date < df ) || ( dt && at.date > dt ) ) {
		return false;
	}
	if ( days.length && days.map( Number ).indexOf( weekday( at.date ) ) < 0 ) {
		return false;
	}
	const t = span( r );
	if ( ! t ) {
		return true;
	}
	if ( from === null ) {
		return false;
	}
	const h = from % 24;
	return t[ 0 ] < t[ 1 ]
		? h >= t[ 0 ] && h < t[ 1 ]
		: h >= t[ 0 ] || h < t[ 1 ];
}

/** The session cut at the borders of the times of day of the rules. */
function pieces(
	rules: PriceRule[],
	start: number | null,
	hours: number
): Part[] {
	if ( start === null ) {
		return [ [ null, hours ] ];
	}
	const end = start + hours;
	const cuts = [ start, end ];
	rules.forEach( ( r ) => {
		const t = span( r );
		if ( ! t ) {
			return;
		}
		[ t[ 0 ], t[ 1 ], t[ 0 ] + 24, t[ 1 ] + 24 ].forEach( ( c ) => {
			if ( c > start && c < end && cuts.indexOf( c ) < 0 ) {
				cuts.push( c );
			}
		} );
	} );
	cuts.sort( ( a, b ) => a - b );
	const out: Part[] = [];
	for ( let i = 0; i < cuts.length - 1; i++ ) {
		out.push( [ cuts[ i ], cuts[ i + 1 ] - cuts[ i ] ] );
	}
	return out;
}

function rate(
	rules: PriceRule[],
	base: number,
	match: ( r: PriceRule ) => boolean,
	at: At,
	from: number | null
): number {
	let set: number | null = null;
	let pct = 0;
	let add = 0;
	rules.forEach( ( r ) => {
		if ( ! match( r ) || ! applies( r, at, from ) ) {
			return;
		}
		const v = Number( r.value ) || 0;
		if ( r.mode === 'set' ) {
			if ( set === null ) {
				set = v;
			}
		} else if ( r.mode === 'percent' ) {
			pct += v;
		} else {
			add += v;
		}
	} );
	return Math.max(
		0,
		( set === null ? base : set ) * ( 1 + pct / 100 ) + add
	);
}

function hoursOf( time: string ): number | null {
	const m = /^(\d{1,2}):(\d{2})$/.exec( time || '' );
	return m ? parseInt( m[ 1 ], 10 ) + parseInt( m[ 2 ], 10 ) / 60 : null;
}

/**
 * The same sum the server saves with the request (bkb_price_amount()):
 * the package price or the price per hour, plus the options offered at the location,
 * changed by the price rules that match the day, the time, the location and the length.
 * null when there is no price.
 */
export function priceAmount(
	C: BookingConfig,
	st: BookingState
): number | null {
	const rules = C.rules || [];
	const at: At = {
		service: String( st.service ),
		location: String( st.location ),
		hours: st.hours,
		date: /^\d{4}-\d{2}-\d{2}$/.test( st.date || '' ) ? st.date : '',
		start: C.layout === 'request' ? null : hoursOf( st.time ),
	};
	const ps = pieces( rules, at.start, st.hours );
	const svc = byId( C.services, st.service );
	const pk = st.pack ? byId( C.packages || [], st.pack ) : null;
	let sum = 0;
	if ( pk && pk.price > 0 ) {
		sum = pk.price;
	} else {
		const base = svc ? svc.price || 0 : 0;
		const isSvc = ( r: PriceRule ) => r.target !== 'option';
		const sets = rules.some(
			( r ) =>
				r.mode === 'set' &&
				isSvc( r ) &&
				ps.some( ( p ) => applies( r, at, p[ 0 ] ) )
		);
		if ( base <= 0 && ! sets ) {
			return null;
		}
		ps.forEach( ( p ) => {
			sum += rate( rules, base, isSvc, at, p[ 0 ] ) * p[ 1 ];
		} );
	}
	C.options.forEach( ( o ) => {
		if ( ! optOn( st, o ) ) {
			return;
		}
		let base: number;
		let choice = '';
		if ( o.type === 'choice' ) {
			const c = byId( o.choices, st.opts[ o.id ] );
			if ( ! c ) {
				return;
			}
			choice = String( c.id );
			base = c.price || 0;
		} else if ( st.opts[ o.id ] === '1' ) {
			base = o.price || 0;
		} else {
			return;
		}
		const match = ( r: PriceRule ) =>
			r.target === 'option' &&
			String( r.option ) === String( o.id ) &&
			( ! r.choice || String( r.choice ) === choice );
		if ( o.per_hour ) {
			ps.forEach( ( p ) => {
				sum += rate( rules, base, match, at, p[ 0 ] ) * p[ 1 ];
			} );
		} else {
			sum += rate( rules, base, match, at, at.start );
		}
	} );
	return Math.round( sum * 100 ) / 100;
}

/** The summary under the form: location, options, duration, the options that are on. */
export function recapParts( C: BookingConfig, st: BookingState ): string[] {
	const T = C.t;
	const parts: string[] = [];
	const loc = byId( C.locations, st.location );
	if ( loc && C.locations.length > 1 ) {
		parts.push( loc.label );
	}
	const yes: string[] = [];
	C.options.forEach( ( o ) => {
		if ( ! optOn( st, o ) ) {
			return;
		}
		if ( o.type === 'choice' ) {
			const c = byId( o.choices, st.opts[ o.id ] );
			if ( c ) {
				parts.push( o.label + ': ' + String( c.label ).toLowerCase() );
			}
		} else if ( st.opts[ o.id ] === '1' ) {
			yes.push( o.label );
		}
	} );
	const pk = st.pack ? byId( C.packages || [], st.pack ) : null;
	parts.push(
		( pk ? pk.label + ', ' + fmtH( T, st.hours ) : fmtH( T, st.hours ) ) +
			( C.prep
				? ' (' +
					fill( T.prep_short, { prep: fmtMin( T, C.prep ) } ) +
					')'
				: '' )
	);
	return parts.concat( yes );
}
