/* The values the page gives to the frame: in the address and after "#". */

/** A query string from the values that are not empty. */
export function qs( o: Record< string, string | undefined > ): string {
	return Object.keys( o )
		.filter( ( k ) => o[ k ] !== '' && o[ k ] != null )
		.map(
			( k ) =>
				encodeURIComponent( k ) +
				'=' +
				encodeURIComponent( o[ k ] as string )
		)
		.join( '&' );
}

/** "a=1&b=2" after "#" as an object. */
export function hashValues( hash: string ): Record< string, string > {
	const h: Record< string, string > = {};
	String( hash )
		.replace( /^#/, '' )
		.split( '&' )
		.forEach( ( kv ) => {
			const i = kv.indexOf( '=' );
			if ( i > 0 ) {
				h[ kv.slice( 0, i ) ] = decodeURIComponent( kv.slice( i + 1 ) );
			}
		} );
	return h;
}
