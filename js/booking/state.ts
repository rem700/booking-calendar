import type {
	BookingConfig,
	BookingState,
	Choice,
	Option,
	Package,
} from './types';

export function byId< T extends { id: string | number } >(
	list: T[],
	id: unknown
): T | null {
	for ( let i = 0; i < list.length; i++ ) {
		if ( String( list[ i ].id ) === String( id ) ) {
			return list[ i ];
		}
	}
	return null;
}

/** A query string ("?a=1&b=2") as an object. */
export function parseQuery( str: string ): Record< string, string > {
	const o: Record< string, string > = {};
	String( str || '' )
		.replace( /^\?/, '' )
		.split( '&' )
		.forEach( ( kv ) => {
			if ( ! kv ) {
				return;
			}
			const i = kv.indexOf( '=' );
			const k = decodeURIComponent( i < 0 ? kv : kv.slice( 0, i ) );
			o[ k ] =
				i < 0
					? ''
					: decodeURIComponent(
							kv.slice( i + 1 ).replace( /\+/g, ' ' )
						);
		} );
	return o;
}

/**
 * The choices to start with: from the page address, or from window.BKB_PREFILL
 * when the address names no service.
 *
 * @param search  location.search.
 * @param prefill window.BKB_PREFILL: an object or a query string.
 */
export function preselection(
	search: string,
	prefill: string | Record< string, string > | undefined
): Record< string, string > {
	const q = parseQuery( search );
	const pre = typeof prefill === 'string' ? parseQuery( prefill ) : prefill;
	return pre && ! ( q.service || q.pkg ) ? pre : q;
}

export function packOn( st: BookingState, p: Package ): boolean {
	return ! p.locations.length || p.locations.indexOf( st.location ) >= 0;
}

export function optOn( st: BookingState, o: Option ): boolean {
	return ! o.locations.length || o.locations.indexOf( st.location ) >= 0;
}

function pick( list: Choice[], v: unknown ): string {
	if ( byId( list, v ) ) {
		return String( v );
	}
	return list[ 0 ] ? String( list[ 0 ].id ) : '';
}

/** The state the form opens with; a choice that does not exist gives way to the first or the default one. */
export function initialState(
	C: BookingConfig,
	q: Record< string, string >
): BookingState {
	const st: BookingState = {
		service: pick( C.services, q.service != null ? q.service : q.pkg ),
		location: pick( C.locations, q.location != null ? q.location : q.loc ),
		hours: 0,
		pack: '',
		opts: {},
		slang: C.slang,
		date: '',
		time: '',
	};
	const hq = parseFloat( q.hours != null ? q.hours : q.h );
	st.hours = C.durations.indexOf( hq ) >= 0 ? hq : C.duration;
	const pq = byId( C.packages || [], q.pack );
	if ( pq && packOn( st, pq ) ) {
		st.pack = String( pq.id );
		st.hours = pq.hours;
	}
	C.options.forEach( ( o ) => {
		const v = q[ o.id ];
		if ( o.type === 'choice' ) {
			if ( byId( o.choices, v ) ) {
				st.opts[ o.id ] = v;
			} else if ( byId( o.choices, o.default ) ) {
				st.opts[ o.id ] = o.default;
			} else {
				st.opts[ o.id ] = o.choices[ 0 ] ? o.choices[ 0 ].id : '';
			}
		} else if ( v != null ) {
			st.opts[ o.id ] = v === '1' ? '1' : '0';
		} else {
			st.opts[ o.id ] = o.default === '1' ? '1' : '0';
		}
	} );
	return st;
}
