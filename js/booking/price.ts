import { byId, optOn } from './state';
import { fill, fmtH, fmtMin } from './format';
import type { BookingConfig, BookingState } from './types';

/**
 * The same sum the server saves with the request (bkb_price_amount()):
 * the package price or the price per hour, plus the options offered at the location.
 * null when there is no price.
 */
export function priceAmount(
	C: BookingConfig,
	st: BookingState
): number | null {
	const svc = byId( C.services, st.service );
	const pk = st.pack ? byId( C.packages || [], st.pack ) : null;
	let sum: number;
	if ( pk && pk.price > 0 ) {
		sum = pk.price;
	} else if ( svc && ( svc.price || 0 ) > 0 ) {
		sum = ( svc.price as number ) * st.hours;
	} else {
		return null;
	}
	C.options.forEach( ( o ) => {
		if ( ! optOn( st, o ) ) {
			return;
		}
		let add = 0;
		if ( o.type === 'choice' ) {
			const c = byId( o.choices, st.opts[ o.id ] );
			add = c ? c.price || 0 : 0;
		} else if ( st.opts[ o.id ] === '1' ) {
			add = o.price || 0;
		}
		sum += o.per_hour ? add * st.hours : add;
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
