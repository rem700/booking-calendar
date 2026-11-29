/* Ready-made replies to clients, and the settings import and export. */
import { __ } from '@wordpress/i18n';
import { esc } from '../../../shared/html';
import { Editor, addBtn, listTools, row } from '../editor';
import { copy } from '../path';

const VARS = [
	'name',
	'date',
	'time',
	'end',
	'service',
	'location',
	'address',
	'hours',
	'prep',
	'price',
	'book_url',
	'review_url',
	'site',
];

export function replies( e: Editor ): string {
	if ( ! Array.isArray( e.S.replies ) ) {
		e.S.replies = copy( e.A.replies || [] );
	}
	const list = e.S.replies;
	// Russian first, then the other form languages.
	const langs = [ 'ru' ].concat( e.langs().filter( ( l ) => l !== 'ru' ) );
	return (
		'<p class="description">' +
		__(
			'Message templates for the client. They are shown under each request and in the client card: in the client’s language, with a translation into your language, with the date, price and so on already filled in. Press “Copy” and paste into Instagram or an e-mail.',
			'shootbook'
		) +
		'</p>' +
		'<p class="description">' +
		__( 'Placeholders:', 'shootbook' ) +
		' ' +
		VARS.map( ( v ) => '<code>{' + v + '}</code>' ).join( ' ' ) +
		'. ' +
		__(
			'If a value is missing (for example, the request has no price), the line with that placeholder is left out of the message.',
			'shootbook'
		) +
		'</p>' +
		'<table class="form-table">' +
		row(
			__( 'Review link', 'shootbook' ),
			e.text( 'review_url', ' placeholder="https://g.page/r/…/review"' ),
			__(
				'Used for <code>{review_url}</code>, for example a link to a Google review.',
				'shootbook'
			)
		) +
		row(
			__( 'Booking page', 'shootbook' ),
			e.text( 'book_url', ' placeholder="https://…/book/"' ),
			__(
				'For <code>{book_url}</code> when the client did not come through the form. Otherwise the page the request was sent from is used.',
				'shootbook'
			)
		) +
		'</table>' +
		list
			.map( ( r, i ) => {
				const p = 'replies.' + i;
				return (
					'<div class="bkb-card"><div class="bkb-card-head"><b>' +
					esc( r.title || __( 'New reply', 'shootbook' ) ) +
					'</b>' +
					listTools( 'replies', i, list.length ) +
					'</div>' +
					'<p><label>' +
					__( 'Title', 'shootbook' ) +
					' <input type="text" class="regular-text" data-p="' +
					p +
					'.title" value="' +
					esc( r.title ) +
					'"></label></p>' +
					langs
						.map(
							( l ) =>
								'<p><label><b>' +
								esc( e.A.langs[ l ] || l ) +
								'</b><br><textarea class="large-text" rows="11" data-p="' +
								p +
								'.text.' +
								l +
								'">' +
								esc( e.get( p + '.text.' + l ) ) +
								'</textarea></label></p>'
						)
						.join( '' ) +
					'</div>'
				);
			} )
			.join( '' ) +
		addBtn( 'replies', __( 'Add reply', 'shootbook' ) ) +
		'<p><button type="button" class="button-link" data-act="replies-reset">' +
		__( 'Restore default replies', 'shootbook' ) +
		'</button></p>'
	);
}

export function io( e: Editor ): string {
	return (
		'<h2>' +
		__( 'Export', 'shootbook' ) +
		'</h2><p>' +
		__(
			'A file with all settings except the calendar addresses. It can be loaded on another site.',
			'shootbook'
		) +
		'</p><p><a class="button" href="' +
		esc( e.A.exportUrl ) +
		'">' +
		__( 'Download settings (JSON)', 'shootbook' ) +
		'</a></p>' +
		'<h2>' +
		__( 'Import', 'shootbook' ) +
		'</h2><p>' +
		__(
			'Paste the file contents and press “Load”, then “Save settings”. The calendar addresses stay unchanged.',
			'shootbook'
		) +
		'</p>' +
		'<textarea id="bkb-import" class="large-text code" rows="10"></textarea><p><button type="button" class="button" data-act="import">' +
		__( 'Load', 'shootbook' ) +
		'</button> <span id="bkb-import-msg"></span></p>'
	);
}
