/* The form guide: "Copy" under the examples, and the form whose parts show their names. */
import { __ } from '@wordpress/i18n';
import { copyField } from '../shared/clipboard';

document.querySelectorAll( '.bkb-guide pre[data-copy]' ).forEach( ( pre ) => {
	const btn = document.createElement( 'button' );
	btn.type = 'button';
	btn.className = 'button button-small';
	btn.textContent = __( 'Copy', 'shootbook' );
	btn.addEventListener( 'click', () => {
		const area = document.createElement( 'textarea' );
		area.value = pre.querySelector( 'code' )!.textContent || '';
		document.body.append( area );
		copyField( area, () => {
			area.remove();
			btn.textContent = __( 'Copied', 'shootbook' );
			setTimeout( () => {
				btn.textContent = __( 'Copy', 'shootbook' );
			}, 1500 );
		} );
	} );
	pre.append( btn );
} );

const frame =
	document.querySelector< HTMLIFrameElement >( '.bkb-guide iframe' );
if ( frame ) {
	const out = document.querySelector< HTMLElement >( '.bkb-guide-picked' )!;
	const ask = () =>
		frame.contentWindow?.postMessage(
			{ shootbook: 1, type: 'view', pick: true },
			location.origin
		);
	frame.addEventListener( 'load', ask );
	window.addEventListener( 'message', ( m ) => {
		const d = m.data || {};
		if ( m.source !== frame.contentWindow || ! d.shootbook ) {
			return;
		}
		if ( d.type === 'height' ) {
			frame.style.height = Math.max( 200, d.h || 0 ) + 'px';
			ask();
		}
		if ( d.type === 'pick' ) {
			out.textContent = '';
			( d.selectors as string[] ).forEach( ( s ) => {
				const code = document.createElement( 'code' );
				code.textContent = s;
				out.append( code, ' ' );
			} );
		}
	} );
}
