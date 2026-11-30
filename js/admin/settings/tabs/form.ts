/* The form fields, the texts of the form and e-mails, and the look of the form. */
import { __ } from '@wordpress/i18n';
import { esc } from '../../../shared/html';
import { Editor, addBtn, listTools, row } from '../editor';

export function fields( e: Editor ): string {
	const sl = ( e.S.fields.slang && e.S.fields.slang.choices ) || [];
	return (
		'<table class="form-table">' +
		row(
			__( 'Name and e-mail', 'shootbook' ),
			__( 'always, required', 'shootbook' )
		) +
		row(
			__( 'Phone', 'shootbook' ),
			e.check(
				'fields.phone.on',
				__( 'Show (optional field)', 'shootbook' )
			)
		) +
		row(
			__( 'Details field', 'shootbook' ),
			e.check( 'fields.details.on', __( 'Show', 'shootbook' ) ) +
				'<br>' +
				e.check(
					'fields.details.required',
					__( 'Required', 'shootbook' )
				) +
				'<div class="bkb-sub">' +
				__( 'Label', 'shootbook' ) +
				'</div>' +
				e.labels( 'fields.details.label' ) +
				'<div class="bkb-sub">' +
				__( 'Placeholder', 'shootbook' ) +
				'</div>' +
				e.labels( 'fields.details.placeholder' ),
			__(
				'For example “Guests: height and build of each” or “What needs to be done”.',
				'shootbook'
			)
		) +
		row(
			__( 'Message', 'shootbook' ),
			e.check(
				'fields.message.on',
				__( 'Show the “Anything else” field', 'shootbook' )
			)
		) +
		row(
			__( 'Session language', 'shootbook' ),
			e.check(
				'fields.slang.on',
				__( 'Ask which language the session should be in', 'shootbook' )
			) +
				sl
					.map( ( c, j ) => {
						const cp = 'fields.slang.choices.' + j;
						return (
							'<div class="bkb-choice">' +
							e.idInput( cp + '.id' ) +
							e.labels( cp + '.label', c.id ) +
							'<div class="bkb-sub">' +
							__( 'Hide on pages in', 'shootbook' ) +
							'</div>' +
							e
								.langs()
								.map(
									( l ) =>
										'<label class="bkb-inline"><input type="checkbox" data-hide="' +
										cp +
										'" value="' +
										l +
										'"' +
										( ( c.hide || [] ).indexOf( l ) >= 0
											? ' checked'
											: '' ) +
										'> ' +
										l.toUpperCase() +
										'</label>'
								)
								.join( '' ) +
							listTools( 'fields.slang.choices', j, sl.length ) +
							'</div>'
						);
					} )
					.join( '' ) +
				addBtn(
					'fields.slang.choices',
					__( 'Add language', 'shootbook' )
				)
		) +
		'</table>'
	);
}

/** The names of the texts on the Texts tab; a text without a name shows its key. */
function textNames(): Record< string, string > {
	return {
		h_service: __( 'Step 1 heading', 'shootbook' ),
		h_date: __( 'Step 2 heading', 'shootbook' ),
		h_details: __( 'Step 3 heading', 'shootbook' ),
		service: __( '“Service” label', 'shootbook' ),
		location: __( '“Location” label', 'shootbook' ),
		duration: __( '“Duration” label', 'shootbook' ),
		dur_note: __( 'Preparation note ({prep}, {total})', 'shootbook' ),
		prep_short: __( 'Preparation in the summary ({prep})', 'shootbook' ),
		tz: __( 'Time zone note', 'shootbook' ),
		note: __( 'Below the button', 'shootbook' ),
		submit: __( 'Button', 'shootbook' ),
		consent:
			/* translators: %s stays as it is, the link to the privacy policy goes there */ __(
				'Consent (%s is the link)',
				'shootbook'
			),
		ok_mail:
			/* translators: %s stays as it is, the client e-mail goes there */ __(
				'After sending (%s is the e-mail)',
				'shootbook'
			),
		ok_next: __( 'After sending, second line', 'shootbook' ),
		m_ack_subj: __( '“Received” e-mail: subject', 'shootbook' ),
		m_ack: __( '“Received” e-mail', 'shootbook' ),
		m_conf_subj: __( '“Confirmed” e-mail: subject', 'shootbook' ),
		m_conf: __( '“Confirmed” e-mail', 'shootbook' ),
		m_decl_subj: __( '“Declined” e-mail: subject', 'shootbook' ),
		m_decl: __( '“Declined” e-mail', 'shootbook' ),
		m_rem_subj: __( 'Reminder: subject', 'shootbook' ),
		m_rem: __( 'Reminder', 'shootbook' ),
		m_where: __( 'Address line ({address})', 'shootbook' ),
		m_gcal: __( 'Calendar line ({url})', 'shootbook' ),
	};
}

export function texts( e: Editor ): string {
	const ls = e.langs();
	if ( ! e.textLang || ls.indexOf( e.textLang ) < 0 ) {
		e.textLang = ls[ 0 ];
	}
	const lang = e.textLang;
	const def = e.A.texts[ lang ] || e.A.texts.en;
	const own = ( e.S.texts && e.S.texts[ lang ] ) || {};
	const names = textNames();
	return (
		'<p>' +
		__( 'Language:', 'shootbook' ) +
		' ' +
		ls
			.map(
				( l ) =>
					'<button type="button" class="button' +
					( l === lang ? ' button-primary' : '' ) +
					'" data-textlang="' +
					l +
					'">' +
					esc( e.A.langs[ l ] ) +
					'</button>'
			)
			.join( ' ' ) +
		'</p><p class="description">' +
		__(
			'An empty field uses the default text, shown in grey. E-mails can use {name}, {summary}, {where}, {calendar}, {book_url}, {site}, {signature}.',
			'shootbook'
		) +
		'</p>' +
		'<table class="form-table bkb-texts">' +
		Object.keys( def )
			.map( ( k ) => {
				const long =
					/^m_(ack|conf|decl|rem)$/.test( k ) || k === 'consent';
				const p = 'texts.' + lang + '.' + k;
				return row(
					names[ k ] || k,
					long
						? '<textarea class="large-text" rows="6" data-p="' +
								p +
								'" placeholder="' +
								esc( def[ k ] ) +
								'">' +
								esc( own[ k ] ) +
								'</textarea>'
						: '<input type="text" class="large-text" data-p="' +
								p +
								'" placeholder="' +
								esc( def[ k ] ) +
								'" value="' +
								esc( own[ k ] ) +
								'">'
				);
			} )
			.join( '' ) +
		'</table>'
	);
}

export function style( e: Editor ): string {
	const color = ( path: string, label: string ) =>
		row(
			label,
			'<input type="color" data-p="' +
				path +
				'" value="' +
				esc( e.get( path ) ) +
				'"> <code>' +
				esc( e.get( path ) ) +
				'</code>'
		);
	return (
		'<table class="form-table">' +
		color( 'style.paper', __( 'Form background', 'shootbook' ) ) +
		color( 'style.ink', __( 'Text and selected buttons', 'shootbook' ) ) +
		color(
			'style.accent',
			__( 'Accent (the “Send” button)', 'shootbook' )
		) +
		row(
			__( 'Heading font', 'shootbook' ),
			e.text( 'style.heading_font' ),
			__(
				'A font already loaded on the site, for example “Unbounded, sans-serif”. Empty: same as the site.',
				'shootbook'
			)
		) +
		row(
			__( 'Text font', 'shootbook' ),
			e.text( 'style.body_font' ),
			__( 'Empty: same as the site.', 'shootbook' )
		) +
		'</table>'
	);
}
