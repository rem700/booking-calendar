/* Whether a text can be read on its background: the contrast ratio of WCAG. */

/** "#abc" as "#aabbcc"; anything that is not a colour as ''. */
export function fullHex( v: unknown ): string {
	const s = String( v || '' )
		.trim()
		.toLowerCase();
	const hex = s && s[ 0 ] !== '#' ? '#' + s : s;
	if ( /^#[0-9a-f]{6}$/.test( hex ) ) {
		return hex;
	}
	return /^#[0-9a-f]{3}$/.test( hex )
		? '#' + hex.slice( 1 ).replace( /./g, '$&$&' )
		: '';
}

function luminance( hex: string ): number {
	const c = [ 1, 3, 5 ].map( ( i ) => {
		const x = parseInt( hex.slice( i, i + 2 ), 16 ) / 255;
		return x <= 0.04045
			? x / 12.92
			: Math.pow( ( x + 0.055 ) / 1.055, 2.4 );
	} );
	return 0.2126 * c[ 0 ] + 0.7152 * c[ 1 ] + 0.0722 * c[ 2 ];
}

/** From 1 (the same colour) to 21 (black on white). */
export function contrast( a: string, b: string ): number {
	const x = luminance( fullHex( a ) || '#000000' );
	const y = luminance( fullHex( b ) || '#000000' );
	return ( Math.max( x, y ) + 0.05 ) / ( Math.min( x, y ) + 0.05 );
}
