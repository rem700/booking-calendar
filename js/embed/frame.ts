/*
 * Shootbook widget, the part inside the iframe.
 * Reads the page address and the visit source that page.ts put after "#", tells the page
 * outside how tall the form is, and asks it to scroll to the form after sending.
 * Loaded after the form (booking/index.ts), which reads BKB.page and BKB.src when it sends.
 */
import { hashValues } from './query';

function start(): void {
	const C = ( window.BKB || {} ) as { page?: string; src?: string };
	const h = hashValues( location.hash );
	const id = h.i || '';
	if ( /^https?:\/\//.test( h.p || '' ) ) {
		C.page = h.p;
	}
	if ( h.s != null ) {
		C.src = h.s;
	}

	function send( m: Record< string, unknown > ): void {
		m.shootbook = 1;
		m.id = id;
		try {
			window.parent.postMessage( m, '*' );
		} catch {}
	}
	let last = 0;
	function size(): void {
		const root = document.getElementById( 'bkb' );
		const px = Math.ceil(
			root
				? root.getBoundingClientRect().bottom + window.scrollY
				: document.documentElement.scrollHeight
		);
		if ( px !== last ) {
			last = px;
			send( { type: 'height', h: px } );
		}
	}
	if ( window.ResizeObserver ) {
		new ResizeObserver( size ).observe( document.body );
	}
	window.addEventListener( 'load', size );
	setInterval( size, 1000 ); // fonts and images that change the size without a resize event

	// The page outside makes the frame as tall as the form: then the frame does not need its own scroll bar.
	window.addEventListener( 'message', ( e ) => {
		if (
			e.source === window.parent &&
			e.data &&
			e.data.shootbook &&
			e.data.type === 'sized'
		) {
			document.documentElement.classList.add( 'bkb-sized' );
		}
	} );
	document.addEventListener( 'bkb:submitted', () =>
		send( { type: 'submitted' } )
	);
	size();
}

if ( window.parent !== window ) {
	start();
}
