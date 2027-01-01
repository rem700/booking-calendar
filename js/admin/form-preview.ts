/*
 * The form preview of the settings page, the part inside the frame (includes/preview.php).
 * Tells the settings page how tall the form is, so the frame needs no scroll bar, shows the
 * message after sending, and gives the CSS selectors of an element the owner clicks.
 */

/** Classes that say what state an element is in, not what it is. */
const STATE = /^(is-|bkb-pop$|bkb-row-opt$|bkb-row-stack$|bkb-top-single$)/;

/** What the element is called in CSS, or '' when it has no name of its own. */
function nameOf( el: Element ): string {
	const cls = Array.from( el.classList ).filter(
		( c ) => c.indexOf( 'bkb-' ) === 0 && ! STATE.test( c )
	);
	if ( cls.length ) {
		return '.' + cls[ cls.length - 1 ];
	}
	if ( el.matches( '.bkb-seg button' ) ) {
		return '.bkb-seg button';
	}
	if ( el.matches( '.bkb-bar button' ) ) {
		return '.bkb-bar button';
	}
	return el.matches( '.bkb-f > label' ) ? '.bkb-f > label' : '';
}

/** The nearest element with a name, from el up to the form. */
function named( el: Element | null ): Element | null {
	while ( el && el.id !== 'bkb' ) {
		if ( nameOf( el ) ) {
			return el;
		}
		el = el.parentElement;
	}
	return null;
}

/** The selectors of an element: of all like it, only in its field or row, only this choice. */
export function selectorsOf( el: Element ): string[] {
	const name = nameOf( el );
	const out = [ name ];
	const part = el.closest( '[data-f], [data-row]' );
	if ( part && part !== el ) {
		const k = part.hasAttribute( 'data-f' ) ? 'data-f' : 'data-row';
		out.push( '[' + k + '="' + part.getAttribute( k ) + '"] ' + name );
	} else if ( part ) {
		const k = part.hasAttribute( 'data-f' ) ? 'data-f' : 'data-row';
		out.push( '[' + k + '="' + part.getAttribute( k ) + '"]' );
	}
	const v = el.getAttribute( 'data-v' );
	if ( v ) {
		out.push(
			name +
				'[data-k="' +
				el.getAttribute( 'data-k' ) +
				'"][data-v="' +
				v +
				'"]'
		);
	}
	if ( el.hasAttribute( 'aria-pressed' ) ) {
		out.push( name + '[aria-pressed="true"]' );
	}
	return out;
}

function tell( type: string, data: Record< string, unknown > ): void {
	try {
		window.parent.postMessage(
			{ shootbook: 1, type, ...data },
			location.origin
		);
	} catch {}
}

function start(): void {
	let last = 0;
	function size(): void {
		const root = document.getElementById( 'bkb' );
		const px = Math.ceil(
			root
				? root.getBoundingClientRect().bottom +
						window.scrollY +
						parseFloat(
							getComputedStyle( document.body ).paddingBottom
						)
				: document.documentElement.scrollHeight
		);
		if ( px !== last ) {
			last = px;
			tell( 'height', { h: px } );
		}
	}
	if ( window.ResizeObserver ) {
		new ResizeObserver( size ).observe( document.body );
	}
	window.addEventListener( 'load', size );
	setInterval( size, 1000 ); // fonts and images that change the size without a resize event
	size();

	/* ---------- choosing an element ---------- */
	let pick = false;
	const mark = document.createElement( 'div' );
	mark.className = 'bkb-pick';
	mark.hidden = true;
	const tag = document.createElement( 'span' );
	mark.append( tag );
	document.body.append( mark );
	const over = ( ev: MouseEvent ): Element | null =>
		pick ? named( ev.target as Element ) : null;
	document.addEventListener( 'mousemove', ( ev ) => {
		const el = over( ev );
		mark.hidden = ! el;
		if ( el ) {
			const r = el.getBoundingClientRect();
			mark.style.cssText =
				'left:' +
				r.left +
				'px;top:' +
				( r.top + window.scrollY ) +
				'px;width:' +
				r.width +
				'px;height:' +
				r.height +
				'px';
			tag.textContent = nameOf( el );
			mark.classList.toggle( 'is-top', r.top + window.scrollY < 24 );
		}
	} );
	document.addEventListener(
		'click',
		( ev ) => {
			if ( ! pick ) {
				return;
			}
			ev.preventDefault();
			ev.stopPropagation();
			const el = over( ev );
			if ( el ) {
				tell( 'pick', { selectors: selectorsOf( el ) } );
			}
		},
		true
	);

	window.addEventListener( 'message', ( m ) => {
		const d = m.data || {};
		if (
			m.source !== window.parent ||
			m.origin !== location.origin ||
			! d.shootbook ||
			d.type !== 'view'
		) {
			return;
		}
		pick = !! d.pick;
		document.body.classList.toggle( 'bkb-picking', pick );
		mark.hidden = true;
		if ( d.done ) {
			document.dispatchEvent( new CustomEvent( 'bkb:preview-done' ) );
		}
	} );
}

if ( window.parent !== window ) {
	start();
}
