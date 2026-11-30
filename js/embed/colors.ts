/**
 * A CSS colour as #rrggbb. A transparent colour gives '', a #hex colour stays as it is.
 *
 * @param c A computed colour such as "rgb(1, 2, 3)" or "rgba(0, 0, 0, 0)".
 */
export function hex( c: string ): string {
	const m = String( c || '' ).match(
		/rgba?\(\s*(\d+)[,\s]+(\d+)[,\s]+(\d+)(?:[,\s/]+([\d.]+%?))?/
	);
	if ( ! m ) {
		return /^#[0-9a-f]{3,8}$/i.test( c || '' ) ? c : '';
	}
	if ( m[ 4 ] != null && parseFloat( m[ 4 ] ) === 0 ) {
		return '';
	}
	return (
		'#' +
		[ m[ 1 ], m[ 2 ], m[ 3 ] ]
			.map( ( x ) => ( '0' + ( +x ).toString( 16 ) ).slice( -2 ) )
			.join( '' )
	);
}

/** The first background colour that is not transparent, from the element up. */
export function background( el: Node | null ): string {
	for ( ; el && el.nodeType === 1; el = el.parentNode ) {
		const c = hex( getComputedStyle( el as Element ).backgroundColor );
		if ( c ) {
			return c;
		}
	}
	return '#ffffff';
}

/** "#abc" becomes "#aabbcc", a longer colour loses its transparency: the colour field takes only #rrggbb. */
export function sixDigits( c: string ): string {
	return c.length === 4
		? c.replace( /^#(.)(.)(.)$/, '#$1$1$2$2$3$3' )
		: c.slice( 0, 7 );
}
