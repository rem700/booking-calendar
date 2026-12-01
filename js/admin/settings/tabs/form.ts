/* The form fields, the texts of the form and e-mails, and the look of the form. */
import { __ } from '@wordpress/i18n';
import { esc } from '../../../shared/html';
import { Editor, addBtn, listTools, row } from '../editor';
import type { CustomField, Item, SlangChoice } from '../types';

/** Which form the tab changes, when there is more than one. */
function formPicker( e: Editor ): string {
	const list = e.S.forms || [];
	if ( ! list.length ) {
		return '';
	}
	e.base();
	return (
		'<p class="bkb-formpick"><label>' +
		__( 'Form:', 'shootbook' ) +
		' <select data-formpick="1"><option value="-1">' +
		esc( __( 'Main', 'shootbook' ) ) +
		'</option>' +
		list
			.map(
				( f, i ) =>
					'<option value="' +
					i +
					'"' +
					( i === e.form ? ' selected' : '' ) +
					'>' +
					esc( f.name || f.id ) +
					'</option>'
			)
			.join( '' ) +
		'</select></label></p>'
	);
}

/** Names of the kinds of own fields. */
function fieldTypes(): Array< [ string, string ] > {
	return [
		[ 'text', __( 'Line', 'shootbook' ) ],
		[ 'textarea', __( 'Text of several lines', 'shootbook' ) ],
		[ 'choice', __( 'List to choose from', 'shootbook' ) ],
		[ 'check', __( 'Tick box', 'shootbook' ) ],
		[ 'number', __( 'Number', 'shootbook' ) ],
	];
}

/** The own fields of the shown form: kind, code, label, hint, required, and the choices of a list. */
function customFields( e: Editor, b: string ): string {
	const path = b + 'fields.custom';
	const list = ( e.get( path ) as CustomField[] ) || [];
	return (
		list
			.map( ( f, i ) => {
				const p = path + '.' + i;
				const choices = f.choices || [];
				return (
					'<div class="bkb-choice bkb-own">' +
					'<label class="bkb-id"><span>' +
					__( 'Kind', 'shootbook' ) +
					'</span><select data-p="' +
					p +
					'.type" data-rerender="1">' +
					fieldTypes()
						.map(
							( t ) =>
								'<option value="' +
								t[ 0 ] +
								'"' +
								( t[ 0 ] === ( f.type || 'text' )
									? ' selected'
									: '' ) +
								'>' +
								esc( t[ 1 ] ) +
								'</option>'
						)
						.join( '' ) +
					'</select></label>' +
					'<label class="bkb-id"><span>' +
					__( 'Code', 'shootbook' ) +
					'</span><input type="text" data-p="' +
					p +
					'.id" data-t="formid" value="' +
					esc( f.id ) +
					'" placeholder="' +
					esc( __( 'Latin letters, no spaces', 'shootbook' ) ) +
					'"></label>' +
					'<div class="bkb-sub">' +
					__( 'Label', 'shootbook' ) +
					'</div>' +
					e.labels( p + '.label' ) +
					( f.type === 'check'
						? ''
						: '<div class="bkb-sub">' +
							( f.type === 'choice'
								? __( 'Text before a choice', 'shootbook' )
								: __( 'Placeholder', 'shootbook' ) ) +
							'</div>' +
							e.labels( p + '.placeholder' ) ) +
					'<p>' +
					e.check( p + '.required', __( 'Required', 'shootbook' ) ) +
					'</p>' +
					( f.type === 'choice'
						? '<div class="bkb-sub">' +
							__( 'Choices', 'shootbook' ) +
							'</div>' +
							choices
								.map(
									( c, j ) =>
										'<div class="bkb-choice">' +
										e.idInput(
											p + '.choices.' + j + '.id'
										) +
										e.labels(
											p + '.choices.' + j + '.label',
											c.id
										) +
										listTools(
											p + '.choices',
											j,
											choices.length
										) +
										'</div>'
								)
								.join( '' ) +
							addBtn(
								p + '.choices',
								__( 'Add choice', 'shootbook' )
							)
						: '' ) +
					listTools( path, i, list.length ) +
					'</div>'
				);
			} )
			.join( '' ) + addBtn( path, __( 'Add field', 'shootbook' ) )
	);
}

/** Ticks for the services, locations, packages and options that added form i shows. */
function onlyChecks( e: Editor, i: number ): string {
	const groups: Array< [ string, string ] > = [
		[ 'services', __( 'Services', 'shootbook' ) ],
		[ 'locations', __( 'Locations', 'shootbook' ) ],
		[ 'packages', __( 'Packages', 'shootbook' ) ],
		[ 'options', __( 'Options', 'shootbook' ) ],
	];
	const lang = e.langs()[ 0 ];
	const html = groups
		.map( ( [ k, title ] ) => {
			const items = ( e.S[ k ] as Array< Item > ) || [];
			// A single service or location is always shown; a package or an option can be left out.
			const least = k === 'services' || k === 'locations' ? 2 : 1;
			if ( items.length < least ) {
				return '';
			}
			const path = 'forms.' + i + '.only.' + k;
			const only = ( e.get( path ) as string[] ) || [];
			return (
				'<div class="bkb-only"><strong>' +
				esc( title ) +
				':</strong> ' +
				items
					.map(
						( x ) =>
							'<label class="bkb-inline"><input type="checkbox" data-only="' +
							path +
							'" value="' +
							esc( x.id ) +
							'"' +
							( only.indexOf( x.id ) >= 0 ? ' checked' : '' ) +
							'> ' +
							esc( ( x.label && x.label[ lang ] ) || x.id ) +
							'</label>'
					)
					.join( '' ) +
				'</div>'
			);
		} )
		.join( '' );
	return html
		? html +
				'<p class="description">' +
				__(
					'Nothing ticked in a row: the form shows all of them.',
					'shootbook'
				) +
				'</p>'
		: '';
}

/** The shortcode of a form. */
function shortcode( id: string ): string {
	return '[booking_calendar' + ( id ? ' form="' + id + '"' : '' ) + ']';
}

/** The list of forms: the main one and the added ones, each with its name, code and shortcode. */
export function forms( e: Editor ): string {
	const list = e.S.forms || [];
	return (
		'<p class="description">' +
		__(
			'Each form has its own fields and look. Services, the schedule and texts are shared. Put a form on a page with its shortcode, or choose it on the Site widget page.',
			'shootbook'
		) +
		'</p>' +
		'<table class="widefat striped bkb-forms"><thead><tr><th>' +
		__( 'Form name', 'shootbook' ) +
		'</th><th>' +
		__( 'Code', 'shootbook' ) +
		'</th><th>' +
		__( 'Shortcode', 'shootbook' ) +
		'</th><th></th></tr></thead><tbody>' +
		'<tr><td><strong>' +
		esc( __( 'Main', 'shootbook' ) ) +
		'</strong></td><td><code>main</code></td><td><code>' +
		shortcode( '' ) +
		'</code></td><td></td></tr>' +
		list
			.map(
				( f, i ) =>
					'<tr><td>' +
					e.text( 'forms.' + i + '.name' ) +
					'</td><td><input type="text" class="regular-text" style="width:10em" data-p="forms.' +
					i +
					'.id" data-t="formid" value="' +
					esc( f.id ) +
					'" placeholder="' +
					esc( __( 'Latin letters, no spaces', 'shootbook' ) ) +
					'"></td><td><code>' +
					esc( shortcode( f.id ) ) +
					'</code></td><td>' +
					listTools( 'forms', i, list.length ) +
					'</td></tr><tr class="bkb-form-only"><td colspan="4">' +
					onlyChecks( e, i ) +
					'</td></tr>'
			)
			.join( '' ) +
		'</tbody></table>' +
		addBtn( 'forms', __( 'Add form', 'shootbook' ) ) +
		'<p class="description">' +
		__(
			'A new form starts as a copy of the fields and look of the main form.',
			'shootbook'
		) +
		'</p>'
	);
}

export function fields( e: Editor ): string {
	const b = e.base();
	const sl = ( e.get( b + 'fields.slang.choices' ) as SlangChoice[] ) || [];
	return (
		formPicker( e ) +
		'<table class="form-table">' +
		row(
			__( 'Name and e-mail', 'shootbook' ),
			__( 'always, required', 'shootbook' )
		) +
		row(
			__( 'Phone', 'shootbook' ),
			e.check(
				b + 'fields.phone.on',
				__( 'Show (optional field)', 'shootbook' )
			)
		) +
		row(
			__( 'Details field', 'shootbook' ),
			e.check( b + 'fields.details.on', __( 'Show', 'shootbook' ) ) +
				'<br>' +
				e.check(
					b + 'fields.details.required',
					__( 'Required', 'shootbook' )
				) +
				'<div class="bkb-sub">' +
				__( 'Label', 'shootbook' ) +
				'</div>' +
				e.labels( b + 'fields.details.label' ) +
				'<div class="bkb-sub">' +
				__( 'Placeholder', 'shootbook' ) +
				'</div>' +
				e.labels( b + 'fields.details.placeholder' ),
			__(
				'For example “Guests: height and build of each” or “What needs to be done”.',
				'shootbook'
			)
		) +
		row(
			__( 'Message', 'shootbook' ),
			e.check(
				b + 'fields.message.on',
				__( 'Show the “Anything else” field', 'shootbook' )
			)
		) +
		row(
			__( 'Session language', 'shootbook' ),
			e.check(
				b + 'fields.slang.on',
				__( 'Ask which language the session should be in', 'shootbook' )
			) +
				sl
					.map( ( c, j ) => {
						const cp = b + 'fields.slang.choices.' + j;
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
							listTools(
								b + 'fields.slang.choices',
								j,
								sl.length
							) +
							'</div>'
						);
					} )
					.join( '' ) +
				addBtn(
					b + 'fields.slang.choices',
					__( 'Add language', 'shootbook' )
				)
		) +
		row(
			__( 'Own fields', 'shootbook' ),
			customFields( e, b ),
			__(
				'They come after the fields above, in this order. The answers are in the request and in the e-mail to you.',
				'shootbook'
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
		step_next: __( '“Next” button (one step at a time)', 'shootbook' ),
		step_back: __( '“Back” button (one step at a time)', 'shootbook' ),
		h_when: __(
			'Step 2 heading (request without a calendar)',
			'shootbook'
		),
		pref_date: __( '“Preferred date” label', 'shootbook' ),
		req_note: __(
			'Note under the date (request without a calendar)',
			'shootbook'
		),
		time_open: __(
			'Instead of the time (request without a calendar)',
			'shootbook'
		),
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
	const b = e.base();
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
		formPicker( e ) +
		'<table class="form-table">' +
		row(
			__( 'Layout', 'shootbook' ),
			(
				[
					[ 'all', __( 'All steps at once', 'shootbook' ) ],
					[ 'steps', __( 'One step at a time', 'shootbook' ) ],
					[
						'request',
						__( 'Request without a calendar', 'shootbook' ),
					],
				] as Array< [ string, string ] >
			 )
				.map(
					( [ v, label ] ) =>
						'<label class="bkb-inline"><input type="radio" name="bkb-layout" data-p="' +
						b +
						'layout" value="' +
						v +
						'"' +
						( ( e.get( b + 'layout' ) || 'all' ) === v
							? ' checked'
							: '' ) +
						'> ' +
						esc( label ) +
						'</label>'
				)
				.join( '' ),
			__(
				'One step at a time suits phones and narrow places on a site: “Back” and “Next” below, the price and the button on the last step.',
				'shootbook'
			) +
				'<br>' +
				__(
					'Request without a calendar: the client gives a preferred date instead of a free time. You agree on the time, set it in the request and then confirm it.',
					'shootbook'
				)
		) +
		color( b + 'style.paper', __( 'Form background', 'shootbook' ) ) +
		color(
			b + 'style.ink',
			__( 'Text and selected buttons', 'shootbook' )
		) +
		color(
			b + 'style.accent',
			__( 'Accent (the “Send” button)', 'shootbook' )
		) +
		row(
			__( 'Heading font', 'shootbook' ),
			e.text( b + 'style.heading_font' ),
			__(
				'A font already loaded on the site, for example “Unbounded, sans-serif”. Empty: same as the site.',
				'shootbook'
			)
		) +
		row(
			__( 'Text font', 'shootbook' ),
			e.text( b + 'style.body_font' ),
			__( 'Empty: same as the site.', 'shootbook' )
		) +
		row(
			__( 'Rounded corners', 'shootbook' ),
			e.num( b + 'style.radius', 0, 30 ) + ' px',
			__(
				'Buttons, days and the summary. Empty: almost square, as now.',
				'shootbook'
			)
		) +
		row(
			__( 'Step numbers', 'shootbook' ),
			e.check(
				b + 'style.numbers',
				__( 'Show 01, 02, 03 next to the headings', 'shootbook' )
			)
		) +
		row(
			__( 'Columns', 'shootbook' ),
			e.check(
				b + 'style.onecol',
				__( 'Always one column, also on a wide screen', 'shootbook' )
			)
		) +
		row(
			__( 'Button text', 'shootbook' ),
			e.labels( b + 'style.submit' ),
			__( 'Empty: the text from the Texts tab.', 'shootbook' )
		) +
		row(
			__( 'Own CSS', 'shootbook' ),
			'<textarea class="large-text code" rows="8" data-p="' +
				b +
				'style.css" spellcheck="false" placeholder="' +
				esc(
					cssSelector( e ) +
						' .bkb-submit { text-transform: uppercase; }'
				) +
				'">' +
				esc( e.get( b + 'style.css' ) ) +
				'</textarea>',
			esc(
				__(
					'Works on the page and in the widget on other sites. To change only this form, start the rules with',
					'shootbook'
				)
			) +
				' <code>' +
				esc( cssSelector( e ) ) +
				'</code>'
		) +
		'</table>'
	);
}

/** The CSS selector of the form shown on the tab. */
function cssSelector( e: Editor ): string {
	const f = e.form < 0 ? null : ( e.S.forms || [] )[ e.form ];
	return '.bkb[data-form="' + ( f ? f.id : 'main' ) + '"]';
}
