/*
 * Shootbook widget for sites made in Framer, Webflow, Tilda or Wix.
 *
 *   <div data-shootbook="https://studio.example/?bkb_embed=1" data-lang="ru"></div>
 *   <script src="https://studio.example/wp-content/plugins/bk-booking/assets/embed.js" async></script>
 *
 * Attributes of the block (all optional):
 *   data-form      code of the form set up in Settings → Forms; by default the main form
 *   data-lang      form language; by default the language of the page
 *   data-theme     "inherit" takes the text colour, background and font of the page
 *   data-ink, data-paper, data-accent   colours: text, background, accent (#rrggbb)
 *   data-font, data-head-font           fonts of the text and the headings
 *   data-google-font="1"                load these fonts from Google Fonts
 *   data-mode      "button": a button that opens the form over the page
 *   data-label     the text of that button
 *   data-service, data-location, data-hours, data-pack   preselected choices
 * The block gets the event "shootbook:submitted" when a request is sent.
 *
 * This file runs on other sites: it uses nothing from WordPress.
 */
import { BUTTON_LABELS } from '../shared/labels';
import { background, hex } from './colors';
import { qs } from './query';
import { source } from './source';
import { overlay } from './overlay';

interface Frame {
	frame: HTMLIFrameElement;
	box: HTMLElement;
	scroller?: HTMLElement;
}

const frames: Record< string, Frame > = {};
let n = 0;

function mount( el: HTMLElement ): void {
	if ( el.getAttribute( 'data-shootbook-ready' ) ) {
		return;
	}
	const url = el.getAttribute( 'data-shootbook' ) || '';
	if ( ! /^https?:\/\//.test( url ) ) {
		return;
	}
	el.setAttribute( 'data-shootbook-ready', '1' );
	const d = el.dataset;
	const lang = (
		d.lang ||
		document.documentElement.lang ||
		navigator.language ||
		''
	)
		.slice( 0, 2 )
		.toLowerCase();
	const p: Record< string, string > = { lang };
	if ( d.form ) {
		p.form = d.form;
	}
	if ( d.theme === 'inherit' ) {
		const cs = getComputedStyle( el );
		p.ink = hex( cs.color );
		p.paper = background( el );
		p.font = cs.fontFamily;
	}
	[ 'ink', 'paper', 'accent' ].forEach( ( k ) => {
		if ( d[ k ] ) {
			p[ k ] = d[ k ] as string;
		}
	} );
	if ( d.font ) {
		p.font = d.font;
	}
	if ( d.headFont ) {
		p.head = d.headFont;
	}
	if ( d.googleFont === '1' ) {
		p.gf = '1';
	}
	[ 'service', 'location', 'hours', 'pack' ].forEach( ( k ) => {
		if ( d[ k ] ) {
			p[ k ] = d[ k ] as string;
		}
	} );

	const id = 'sb' + ++n;
	const f = document.createElement( 'iframe' );
	f.src =
		url +
		( url.indexOf( '?' ) < 0 ? '?' : '&' ) +
		qs( p ) +
		'#' +
		qs( { i: id, p: location.origin + location.pathname, s: source() } );
	f.title = d.label || BUTTON_LABELS[ lang ] || BUTTON_LABELS.en;
	f.setAttribute( 'allow', 'clipboard-write' );
	f.style.cssText =
		'display:block;width:100%;border:0;height:' +
		( parseInt( d.height || '', 10 ) || 900 ) +
		'px;background:transparent;color-scheme:normal';
	frames[ id ] = { frame: f, box: el };

	if ( d.mode === 'button' ) {
		frames[ id ].scroller = overlay( el, f, d, lang, p );
	} else {
		el.appendChild( f );
	}
}

/* Messages from the form inside the frame (frame.ts). */
function onMessage( e: MessageEvent ): void {
	const m = e.data;
	if ( ! m || typeof m !== 'object' || ! m.shootbook ) {
		return;
	}
	const it = frames[ m.id ];
	if ( ! it || it.frame.contentWindow !== e.source ) {
		return;
	}
	if ( m.type === 'height' && m.h > 0 ) {
		it.frame.style.height = Math.min( 20000, Math.ceil( m.h ) ) + 'px';
		( e.source as Window ).postMessage(
			{ shootbook: 1, type: 'sized' },
			'*'
		);
	} else if ( m.type === 'submitted' ) {
		if ( it.scroller ) {
			it.scroller.scrollTop = 0;
		} else {
			const top = it.frame.getBoundingClientRect().top;
			if ( top < 0 || top > window.innerHeight * 0.6 ) {
				window.scrollTo( {
					top: window.scrollY + top - 80,
					behavior: 'smooth',
				} );
			}
		}
		let ev: Event;
		try {
			ev = new CustomEvent( 'shootbook:submitted', { bubbles: true } );
		} catch {
			ev = document.createEvent( 'Event' );
			ev.initEvent( 'shootbook:submitted', true, false );
		}
		it.box.dispatchEvent( ev );
	}
}

function scan(): void {
	const list = document.querySelectorAll< HTMLElement >( '[data-shootbook]' );
	for ( let i = 0; i < list.length; i++ ) {
		mount( list[ i ] );
	}
}

function start(): void {
	window.addEventListener( 'message', onMessage );
	window.Shootbook = { scan };
	scan();
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', scan );
	}
	// Builders such as Framer add blocks after the page has loaded.
	if ( window.MutationObserver ) {
		let t = 0;
		new MutationObserver( () => {
			clearTimeout( t );
			t = window.setTimeout( scan, 50 );
		} ).observe( document.documentElement, {
			childList: true,
			subtree: true,
		} );
	}
}

if ( window.Shootbook ) {
	window.Shootbook.scan();
} else {
	start();
}
