/*
 * Reply templates under a request and in the client card: language switch, copy, send by e-mail.
 * The HTML is templates/admin/replies/box.php.
 */
import { __, sprintf } from '@wordpress/i18n';
import { copyField } from '../shared/clipboard';
import { postForm } from '../shared/ajax';

const RED = '#b32d2e';

function switchLanguage( box: HTMLElement, button: HTMLElement ): void {
	const lang = button.getAttribute( 'data-rl' );
	box.querySelectorAll( '[data-rl]' ).forEach( ( b ) =>
		b.classList.toggle( 'button-primary', b === button )
	);
	box.querySelectorAll< HTMLElement >( '.bkb-rep-l' ).forEach( ( d ) => {
		d.hidden = d.getAttribute( 'data-l' ) !== lang;
	} );
}

function copy( wrap: HTMLElement, ta: HTMLTextAreaElement ): void {
	const ok = wrap.querySelector< HTMLElement >( '.bkb-rep-ok' )!;
	copyField( ta, () => {
		ok.hidden = false;
		setTimeout( () => {
			ok.hidden = true;
		}, 1500 );
	} );
}

function sendMail(
	box: HTMLElement,
	wrap: HTMLElement,
	ta: HTMLTextAreaElement,
	button: HTMLButtonElement
): void {
	const to = button.getAttribute( 'data-send' ) || '';
	if (
		! window.confirm(
			sprintf(
				/* translators: %s: e-mail address */ __(
					'Send this e-mail to %s?',
					'shootbook'
				),
				to
			)
		)
	) {
		return;
	}
	const msg = wrap.querySelector< HTMLElement >( '.bkb-rep-sent' )!;
	button.disabled = true;
	msg.hidden = false;
	msg.textContent = __( 'Sending…', 'shootbook' );
	postForm( box.getAttribute( 'data-ajax' ) || '', {
		action: 'bkb_send_reply',
		_ajax_nonce: box.getAttribute( 'data-nonce' ) || '',
		client: box.getAttribute( 'data-client' ) || '',
		booking: box.getAttribute( 'data-booking' ) || '',
		to,
		title: button.getAttribute( 'data-title' ) || '',
		text: ta.value,
	} ).then(
		( j ) => {
			msg.textContent = j.success
				? __(
						'E-mail sent and saved in the client history',
						'shootbook'
					)
				: sprintf(
						/* translators: %s: reason */ __(
							'Not sent: %s',
							'shootbook'
						),
						j.data || __( 'error', 'shootbook' )
					);
			msg.style.color = j.success ? '#1a7f37' : RED;
			button.disabled = !! j.success;
		},
		() => {
			msg.textContent = sprintf(
				/* translators: %s: reason */ __( 'Not sent: %s', 'shootbook' ),
				__( 'no connection to the site', 'shootbook' )
			);
			msg.style.color = RED;
			button.disabled = false;
		}
	);
}

document.addEventListener( 'click', ( e ) => {
	const t = e.target as HTMLElement;
	const box = t.closest ? t.closest< HTMLElement >( '.bkb-replies' ) : null;
	if ( ! box ) {
		return;
	}
	if ( t.hasAttribute( 'data-rl' ) ) {
		switchLanguage( box, t );
		return;
	}
	const wrap = t.closest< HTMLElement >( '.bkb-rep-l' );
	if ( ! wrap ) {
		return;
	}
	const ta = wrap.querySelector( 'textarea' )!;
	if ( t.hasAttribute( 'data-copy' ) ) {
		copy( wrap, ta );
	}
	if ( t.hasAttribute( 'data-send' ) ) {
		sendMail( box, wrap, ta, t as HTMLButtonElement );
		return;
	}
	if ( t.hasAttribute( 'data-mail' ) ) {
		e.preventDefault();
		location.href =
			'mailto:' +
			t.getAttribute( 'data-mail' ) +
			'?subject=' +
			encodeURIComponent( t.getAttribute( 'data-subj' ) || '' ) +
			'&body=' +
			encodeURIComponent( ta.value );
	}
} );
