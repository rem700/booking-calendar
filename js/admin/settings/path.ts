/* Reading and writing a value of the settings by its path, such as "services.0.label.en". */

type Tree = Record< string, unknown >;

export function getPath( root: unknown, path: string ): unknown {
	return path
		.split( '.' )
		.reduce< unknown >(
			( o, k ) => ( o == null ? undefined : ( o as Tree )[ k ] ),
			root
		);
}

/** Missing levels are made on the way: a list when the next key is a number, an object otherwise. */
export function setPath( root: Tree, path: string, val: unknown ): void {
	const ks = path.split( '.' );
	let o = root;
	for ( let i = 0; i < ks.length - 1; i++ ) {
		if ( o[ ks[ i ] ] == null || typeof o[ ks[ i ] ] !== 'object' ) {
			o[ ks[ i ] ] = /^\d+$/.test( ks[ i + 1 ] ) ? [] : {};
		}
		o = o[ ks[ i ] ] as Tree;
	}
	o[ ks[ ks.length - 1 ] ] = val;
}

/** 9.5 as "09:30". */
export function hm( h: unknown ): string {
	if ( h == null || h === '' ) {
		return '';
	}
	const m = Math.round( parseFloat( String( h ) ) * 60 );
	return (
		( m / 60 < 10 ? '0' : '' ) +
		Math.floor( m / 60 ) +
		':' +
		( m % 60 < 10 ? '0' : '' ) +
		( m % 60 )
	);
}

/** "09:30" as 9.5; an empty field gives null. */
export function fromHm( v: string ): number | null {
	if ( ! v ) {
		return null;
	}
	const p = v.split( ':' );
	return parseInt( p[ 0 ], 10 ) + parseInt( p[ 1 ] || '0', 10 ) / 60;
}

export function copy< T >( v: T ): T {
	return JSON.parse( JSON.stringify( v ) );
}
