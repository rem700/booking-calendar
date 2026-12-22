/*
 * The form preview of the settings page, the part inside the frame (includes/preview.php).
 * Tells the settings page how tall the form is, so the frame needs no scroll bar.
 */

function start(): void {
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
			try {
				window.parent.postMessage(
					{ shootbook: 1, type: 'height', h: px },
					location.origin
				);
			} catch {}
		}
	}
	if ( window.ResizeObserver ) {
		new ResizeObserver( size ).observe( document.body );
	}
	window.addEventListener( 'load', size );
	setInterval( size, 1000 ); // fonts and images that change the size without a resize event
	size();
}

if ( window.parent !== window ) {
	start();
}
