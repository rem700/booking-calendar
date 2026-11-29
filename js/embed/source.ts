const SRC_KEY = 'shootbook_src';
const DAYS_90 = 7776e6;

/** The first visit that came from somewhere: utm tags, ad clicks, the site it came from. Kept for 90 days. */
export function source(): string {
	try {
		const o = JSON.parse( localStorage.getItem( SRC_KEY ) || 'null' );
		if ( o && Date.now() - o.t < DAYS_90 ) {
			return JSON.stringify( o );
		}
		const q = new URLSearchParams( location.search );
		let r = '';
		try {
			r = document.referrer ? new URL( document.referrer ).hostname : '';
		} catch {}
		if ( r === location.hostname ) {
			r = '';
		}
		const v = {
			s: q.get( 'utm_source' ) || '',
			m: q.get( 'utm_medium' ) || '',
			c: q.get( 'utm_campaign' ) || '',
			r,
			g: q.get( 'gclid' ) ? 1 : '',
			f: q.get( 'fbclid' ) ? 1 : '',
			l: location.pathname,
			t: Date.now(),
		};
		if ( v.s || v.r || v.g || v.f ) {
			localStorage.setItem( SRC_KEY, JSON.stringify( v ) );
			return JSON.stringify( v );
		}
	} catch {}
	return '';
}
