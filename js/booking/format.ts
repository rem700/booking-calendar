import type { BookingConfig, Texts } from './types';

export function pad( n: number ): string {
	return ( n < 10 ? '0' : '' ) + n;
}

/** "Hello, {name}" with { name: 'Anna' }; an unknown {key} stays as it is. */
export function fill(
	tpl: string,
	v: Record< string, string | number >
): string {
	return String( tpl ).replace( /\{(\w+)\}/g, ( m, k ) =>
		v[ k ] != null ? String( v[ k ] ) : m
	);
}

/** 90 minutes as "1 h 30 min", with the units of the form language. */
export function fmtMin( T: Texts, m: number ): string {
	const h = Math.floor( m / 60 );
	const r = m % 60;
	const s: string[] = [];
	if ( h ) {
		s.push( h + ' ' + T.h_unit );
	}
	if ( r ) {
		s.push( r + ' ' + T.min_unit );
	}
	return s.join( ' ' );
}

export function fmtH( T: Texts, h: number ): string {
	return fmtMin( T, Math.round( h * 60 ) );
}

/** "2026-12-05" as "Sat, 05.12.2026". */
export function dateLabel( T: Texts, ds: string ): string {
	const p = ds.split( '-' );
	const d = new Date( +p[ 0 ], +p[ 1 ] - 1, +p[ 2 ] );
	return (
		T.wd[ ( d.getDay() + 6 ) % 7 ] +
		', ' +
		p[ 2 ] +
		'.' +
		p[ 1 ] +
		'.' +
		p[ 0 ]
	);
}

/** The end of a booking that starts at "HH:MM", with the preparation. */
export function endTime( t: string, hours: number, prep: number ): string {
	const p = t.split( ':' );
	const m = +p[ 0 ] * 60 + +p[ 1 ] + Math.round( hours * 60 ) + prep;
	return pad( Math.floor( m / 60 ) % 24 ) + ':' + pad( m % 60 );
}

/** An amount with the separators of the site language and the currency. */
export function money(
	M: Partial< BookingConfig[ 'money' ] > | undefined,
	a: number
): string {
	const cfg = M || {};
	const parts = ( a % 1 === 0 ? a.toFixed( 0 ) : a.toFixed( 2 ) ).split(
		'.'
	);
	const num =
		parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, cfg.thou || ' ' ) +
		( parts[ 1 ] ? ( cfg.dec || '.' ) + parts[ 1 ] : '' );
	if ( ! cfg.currency ) {
		return num;
	}
	return cfg.before
		? cfg.currency + '\u00a0' + num
		: num + '\u00a0' + cfg.currency;
}

/** With plain permalinks the API address already holds "?rest_route=…", so the query is added with "&". */
export function apiUrl( api: string, path: string, query?: string ): string {
	const u = api + path;
	return query ? u + ( u.indexOf( '?' ) < 0 ? '?' : '&' ) + query : u;
}
