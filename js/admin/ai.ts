/*
 * The AI assistant box (templates/admin/ai/box.php): a draft reply, a summary with the next
 * step, and filling in a new request from a message. Nothing is sent or changed without a click.
 */
import { __, sprintf } from '@wordpress/i18n';
import { copyField } from '../shared/clipboard';
import { esc } from '../shared/html';

const RED = '#b32d2e';
const GREEN = '#1a7f37';

interface Answer< T > {
	success: boolean;
	data?: T | string;
}

interface Draft {
	reply: string;
	translation: string;
}

interface Review {
	summary: string;
	waiting: string;
	next: string;
	stage: string;
	stage_label: string;
	task: string;
	due: string;
	due_label: string;
}

type Fields = Record< string, string >;

function post< T >(
	box: HTMLElement,
	fields: Record< string, string >
): Promise< Answer< T > > {
	const fd = new FormData();
	fd.append( 'action', 'bkb_ai' );
	fd.append( '_ajax_nonce', box.dataset.nonce || '' );
	fd.append( 'client', box.dataset.client || '' );
	fd.append( 'booking', box.dataset.booking || '' );
	Object.keys( fields ).forEach( ( k ) => fd.append( k, fields[ k ] ) );
	return fetch( box.dataset.ajax || '', {
		method: 'POST',
		body: fd,
		credentials: 'same-origin',
	} ).then(
		( r ) => r.json() as Promise< Answer< T > >,
		() => ( {
			success: false,
			data: __( 'no connection to the site', 'shootbook' ),
		} )
	);
}

function status( el: HTMLElement | null, text: string, color = '' ): void {
	if ( el ) {
		el.textContent = text;
		el.style.color = color;
	}
}

function failure( data: unknown ): string {
	return typeof data === 'string' && data ? data : __( 'error', 'shootbook' );
}

function busy( button: HTMLButtonElement, on: boolean ): void {
	button.disabled = on;
}

function reply( box: HTMLElement, button: HTMLButtonElement ): void {
	const st = box.querySelector< HTMLElement >( 'p.bkb-ai-status' );
	const draft = box.querySelector< HTMLElement >( '.bkb-ai-draft' )!;
	const wish = box.querySelector< HTMLInputElement >( '[data-ai-wish]' );
	const lang = box.querySelector< HTMLSelectElement >( '[data-ai-lang]' );
	busy( button, true );
	status( st, __( 'The assistant is writing…', 'shootbook' ) );
	post< Draft >( box, {
		what: 'reply',
		wish: wish ? wish.value : '',
		lang: lang ? lang.value : '',
	} ).then( ( j ) => {
		busy( button, false );
		if ( ! j.success || typeof j.data !== 'object' || ! j.data ) {
			status( st, failure( j.data ), RED );
			return;
		}
		status( st, '' );
		draft.hidden = false;
		const ta =
			draft.querySelector< HTMLTextAreaElement >( '[data-ai-reply]' )!;
		ta.value = j.data.reply;
		ta.rows = Math.min( 16, j.data.reply.split( '\n' ).length + 2 );
		const tr = draft.querySelector< HTMLElement >(
			'[data-ai-translation]'
		)!;
		tr.hidden = ! j.data.translation;
		tr.innerHTML = j.data.translation
			? '<b>' +
				esc( __( 'Translation:', 'shootbook' ) ) +
				'</b><br>' +
				esc( j.data.translation ).replace( /\n/g, '<br>' )
			: '';
		const sent = draft.querySelector< HTMLElement >( '.bkb-ai-sent' );
		status( sent, '' );
		draft
			.querySelectorAll< HTMLButtonElement >( '[data-ai-send]' )
			.forEach( ( b ) => ( b.disabled = false ) );
	} );
}

function send( box: HTMLElement, button: HTMLButtonElement ): void {
	const to = button.dataset.aiSend || '';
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
	const ta = box.querySelector< HTMLTextAreaElement >( '[data-ai-reply]' )!;
	const msg = box.querySelector< HTMLElement >( '.bkb-ai-sent' );
	busy( button, true );
	status( msg, __( 'Sending…', 'shootbook' ) );
	const fd = new FormData();
	const fields: Fields = {
		action: 'bkb_send_reply',
		_ajax_nonce: box.dataset.sendNonce || '',
		client: box.dataset.client || '',
		booking: box.dataset.booking || '',
		to,
		title: __( 'draft of the AI assistant', 'shootbook' ),
		text: ta.value,
	};
	Object.keys( fields ).forEach( ( k ) => fd.append( k, fields[ k ] ) );
	fetch( box.dataset.ajax || '', {
		method: 'POST',
		body: fd,
		credentials: 'same-origin',
	} )
		.then( ( r ) => r.json() as Promise< Answer< string > > )
		.then(
			( j ) => {
				status(
					msg,
					j.success
						? __(
								'E-mail sent and saved in the client history',
								'shootbook'
							)
						: sprintf(
								/* translators: %s: reason */ __(
									'Not sent: %s',
									'shootbook'
								),
								failure( j.data )
							),
					j.success ? GREEN : RED
				);
				busy( button, !! j.success );
			},
			() => {
				status(
					msg,
					sprintf(
						/* translators: %s: reason */ __(
							'Not sent: %s',
							'shootbook'
						),
						__( 'no connection to the site', 'shootbook' )
					),
					RED
				);
				busy( button, false );
			}
		);
}

function review( box: HTMLElement, button: HTMLButtonElement ): void {
	const out = box.querySelector< HTMLElement >( '.bkb-ai-review' )!;
	busy( button, true );
	out.hidden = false;
	out.textContent = __(
		'The assistant is reading the history…',
		'shootbook'
	);
	post< Review >( box, { what: 'review' } ).then( ( j ) => {
		busy( button, false );
		if ( ! j.success || typeof j.data !== 'object' || ! j.data ) {
			out.innerHTML =
				'<p style="color:' +
				RED +
				'">' +
				esc( failure( j.data ) ) +
				'</p>';
			return;
		}
		const r = j.data;
		let html =
			'<p>' +
			esc( r.summary ) +
			'</p><p><b>' +
			esc( __( 'Who waits:', 'shootbook' ) ) +
			'</b> ' +
			esc( r.waiting ) +
			'</p><p><b>' +
			esc( __( 'Next step:', 'shootbook' ) ) +
			'</b> ' +
			esc( r.next ) +
			'</p>';
		if ( r.stage ) {
			html +=
				'<p><button type="button" class="button" data-ai-stage="' +
				esc( r.stage ) +
				'">' +
				esc(
					sprintf(
						/* translators: %s: stage name */ __(
							'Set the stage: %s',
							'shootbook'
						),
						r.stage_label
					)
				) +
				'</button></p>';
		}
		if ( r.task ) {
			html +=
				'<p><button type="button" class="button" data-ai-task="' +
				esc( r.task ) +
				'" data-due="' +
				esc( r.due ) +
				'">' +
				esc(
					r.due_label
						? sprintf(
								/* translators: 1: task, 2: date */ __(
									'Add the task: %1$s, due %2$s',
									'shootbook'
								),
								r.task,
								r.due_label
							)
						: sprintf(
								/* translators: %s: task */ __(
									'Add the task: %s',
									'shootbook'
								),
								r.task
							)
				) +
				'</button></p>';
		}
		html += '<p class="bkb-ai-applied"></p>';
		out.innerHTML = html;
	} );
}

function apply( box: HTMLElement, button: HTMLButtonElement ): void {
	const fields: Fields = button.dataset.aiStage
		? { what: 'stage', stage: button.dataset.aiStage }
		: {
				what: 'task',
				text: button.dataset.aiTask || '',
				due: button.dataset.due || '',
			};
	busy( button, true );
	post< string >( box, fields ).then( ( j ) => {
		if ( j.success ) {
			window.location.reload();
			return;
		}
		busy( button, false );
		status(
			box.querySelector< HTMLElement >( '.bkb-ai-applied' ),
			failure( j.data ),
			RED
		);
	} );
}

function setField( form: HTMLFormElement, name: string, value: string ): void {
	const el = form.elements.namedItem( name ) as
		HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement | null;
	if ( ! el || ! value ) {
		return;
	}
	if ( el instanceof HTMLSelectElement ) {
		if ( Array.from( el.options ).some( ( o ) => o.value === value ) ) {
			el.value = value;
		}
		return;
	}
	el.value = value;
}

function read( box: HTMLElement, button: HTMLButtonElement ): void {
	const text = box.querySelector< HTMLTextAreaElement >( '[data-ai-text]' )!;
	const form =
		document.querySelector< HTMLFormElement >( 'form.bkb-crm-new' );
	if ( ! text.value.trim() || ! form ) {
		text.focus();
		return;
	}
	const st = box.querySelector< HTMLElement >( '.bkb-ai-status' );
	const out = box.querySelector< HTMLElement >( '.bkb-ai-out' )!;
	busy( button, true );
	status( st, __( 'The assistant is reading…', 'shootbook' ) );
	post< Fields >( box, { what: 'read', text: text.value } ).then( ( j ) => {
		busy( button, false );
		if ( ! j.success || typeof j.data !== 'object' || ! j.data ) {
			status( st, failure( j.data ), RED );
			return;
		}
		const d = j.data;
		setField( form, 'name', d.name );
		setField( form, 'instagram', d.instagram ? '@' + d.instagram : '' );
		setField( form, 'email', d.email );
		setField( form, 'phone', d.phone );
		setField( form, 'lang', d.lang );
		setField( form, 'service', d.service );
		setField( form, 'location', d.location );
		setField( form, 'date', d.date );
		setField( form, 'time', d.time );
		setField( form, 'hours', d.hours );
		setField( form, 'msg', text.value );
		setField( form, 'task', d.task );
		status(
			st,
			__( 'Filled in. Check the fields and save.', 'shootbook' ),
			GREEN
		);
		out.hidden = ! d.summary;
		out.innerHTML = d.summary
			? '<p><b>' +
				esc( __( 'What the client wants:', 'shootbook' ) ) +
				'</b> ' +
				esc( d.summary ) +
				'</p>'
			: '';
	} );
}

document.addEventListener( 'click', ( e ) => {
	const t = e.target as HTMLElement;
	const box = t.closest ? t.closest< HTMLElement >( '.bkb-ai' ) : null;
	if ( ! box || ! ( t instanceof HTMLButtonElement ) ) {
		return;
	}
	const what = t.dataset.ai;
	if ( what === 'reply' ) {
		reply( box, t );
	} else if ( what === 'review' ) {
		review( box, t );
	} else if ( what === 'read' ) {
		read( box, t );
	} else if ( t.hasAttribute( 'data-ai-copy' ) ) {
		copyField(
			box.querySelector< HTMLTextAreaElement >( '[data-ai-reply]' )!,
			() =>
				status(
					box.querySelector( '.bkb-ai-sent' ),
					__( 'Copied', 'shootbook' ),
					GREEN
				)
		);
	} else if ( t.hasAttribute( 'data-ai-send' ) ) {
		send( box, t );
	} else if ( t.dataset.aiStage || t.dataset.aiTask ) {
		apply( box, t );
	}
} );
