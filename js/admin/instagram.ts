/*
 * Sending to Instagram Direct from the client card and from ready-made replies.
 * The HTML is templates/admin/instagram/direct-box.php and the button under each reply.
 */
import { __ } from '@wordpress/i18n';
import { postForm } from '../shared/ajax';

function send(
	client: string,
	text: string,
	out: HTMLElement,
	btn: HTMLButtonElement,
	after?: () => void
): void {
	const ig = window.bkbIg!;
	if ( ! text.trim() ) {
		return;
	}
	btn.disabled = true;
	out.textContent = __( 'Sending…', 'shootbook' );
	postForm( ig.ajax, {
		action: 'bkb_ig_send',
		_ajax_nonce: ig.nonce,
		client,
		text,
	} )
		.then( ( j ) => {
			btn.disabled = false;
			if ( j.success ) {
				out.textContent = __( 'Sent to Direct', 'shootbook' );
				if ( after ) {
					after();
				}
			} else {
				out.textContent =
					__( 'Not sent:', 'shootbook' ) + ' ' + ( j.data || '' );
			}
		} )
		.catch( () => {
			btn.disabled = false;
			out.textContent = __(
				'Not sent: no connection to the site',
				'shootbook'
			);
		} );
}

document.addEventListener( 'click', ( e ) => {
	const t = e.target as HTMLButtonElement;
	if ( t.hasAttribute( 'data-ig-send' ) ) {
		const box = t.closest< HTMLElement >( '.bkb-ig-box' )!;
		const ta =
			box.querySelector< HTMLTextAreaElement >( '[data-ig-text]' )!;
		send(
			box.getAttribute( 'data-client' ) || '',
			ta.value,
			box.querySelector< HTMLElement >( '[data-ig-result]' )!,
			t,
			() => {
				ta.value = '';
				setTimeout( () => location.reload(), 800 );
			}
		);
	}
	if ( t.hasAttribute( 'data-ig-reply' ) ) {
		const wrap = t.closest< HTMLElement >( '.bkb-rep-l' )!;
		const out = wrap.querySelector< HTMLElement >( '.bkb-rep-sent' )!;
		out.hidden = false;
		send(
			t.getAttribute( 'data-ig-reply' ) || '',
			wrap.querySelector( 'textarea' )!.value,
			out,
			t
		);
	}
} );
