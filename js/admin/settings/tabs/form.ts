/* The list of forms, the form fields, and the texts of the form and e-mails. */
import { __ } from '@wordpress/i18n';
import { esc } from '../../../shared/html';
import { Editor, addBtn, listTools, orderTools, row } from '../editor';
import type { CustomField, Item, SlangChoice } from '../types';

/** Which form the tab changes, when there is more than one. */
export function formPicker( e: Editor ): string {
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
		[ 'radio', __( 'One of several', 'shootbook' ) ],
		[ 'multi', __( 'Several ticks', 'shootbook' ) ],
		[ 'check', __( 'Tick box', 'shootbook' ) ],
		[ 'number', __( 'Number', 'shootbook' ) ],
		[ 'tel', __( 'Phone number', 'shootbook' ) ],
		[ 'url', __( 'Link', 'shootbook' ) ],
		[ 'date', __( 'Date', 'shootbook' ) ],
		[ 'time', __( 'Time', 'shootbook' ) ],
		[ 'note', __( 'Text between the fields', 'shootbook' ) ],
	];
}

/** Label, placeholder, help and width: what every field has. */
function commonParts(
	e: Editor,
	p: string,
	o: { half: boolean; placeholder?: string; usual?: string }
): string {
	return (
		'<div class="bkb-sub">' +
		__( 'Label', 'shootbook' ) +
		'</div>' +
		e.labels( p + '.label', o.usual ) +
		( o.placeholder
			? '<div class="bkb-sub">' +
				o.placeholder +
				'</div>' +
				e.labels( p + '.placeholder' )
			: '' ) +
		'<div class="bkb-sub">' +
		__( 'Help below the field', 'shootbook' ) +
		'</div>' +
		e.areas( p + '.help' ) +
		'<div class="bkb-sub">' +
		__( 'Width', 'shootbook' ) +
		'</div>' +
		widths( e, p, o.half )
	);
}

function widths( e: Editor, p: string, half: boolean ): string {
	const v = String( e.get( p + '.width' ) || ( half ? 'half' : 'full' ) );
	return (
		[
			[ 'full', __( 'Full', 'shootbook' ) ],
			[ 'half', __( 'Half, next to another field', 'shootbook' ) ],
		] as Array< [ string, string ] >
	 )
		.map(
			( [ k, label ] ) =>
				'<label class="bkb-inline"><input type="radio" name="bkb-' +
				p +
				'.width" data-p="' +
				p +
				'.width" value="' +
				k +
				'"' +
				( k === v ? ' checked' : '' ) +
				'> ' +
				esc( label ) +
				'</label>'
		)
		.join( '' );
}

/** "Only for these services / locations" of an own field. */
function conditions( e: Editor, p: string ): string {
	const lang = e.langs()[ 0 ];
	return (
		[
			[ 'services', __( 'Only for the services', 'shootbook' ) ],
			[ 'locations', __( 'Only for the locations', 'shootbook' ) ],
		] as Array< [ string, string ] >
	 )
		.map( ( [ k, title ] ) => {
			const items = ( e.S[ k ] as Item[] ) || [];
			if ( items.length < 2 ) {
				return '';
			}
			const only = ( e.get( p + '.' + k ) as string[] ) || [];
			return (
				'<div class="bkb-sub">' +
				title +
				'</div>' +
				items
					.map(
						( x ) =>
							'<label class="bkb-inline"><input type="checkbox" data-only="' +
							p +
							'.' +
							k +
							'" value="' +
							esc( x.id ) +
							'"' +
							( only.indexOf( x.id ) >= 0 ? ' checked' : '' ) +
							'> ' +
							esc( ( x.label && x.label[ lang ] ) || x.id ) +
							'</label>'
					)
					.join( '' ) +
				'<p class="description">' +
				__(
					'Nothing ticked: the field is always shown.',
					'shootbook'
				) +
				'</p>'
			);
		} )
		.join( '' );
}

/** The settings of an own field: kind, code, label, help, conditions, and the choices of a list. */
function ownField( e: Editor, path: string, i: number ): string {
	const p = path + '.' + i;
	const f = ( e.get( path ) as CustomField[] )[ i ];
	const choices = f.choices || [];
	const type = f.type || 'text';
	const note = type === 'note';
	let placeholder = '';
	if ( type === 'choice' ) {
		placeholder = __( 'Text before a choice', 'shootbook' );
	} else if (
		[ 'text', 'textarea', 'number', 'tel', 'url' ].indexOf( type ) >= 0
	) {
		placeholder = __( 'Placeholder', 'shootbook' );
	}
	return (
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
					( t[ 0 ] === type ? ' selected' : '' ) +
					'>' +
					esc( t[ 1 ] ) +
					'</option>'
			)
			.join( '' ) +
		'</select></label> ' +
		'<label class="bkb-id"><span>' +
		__( 'Code', 'shootbook' ) +
		'</span><input type="text" data-p="' +
		p +
		'.id" data-t="formid" value="' +
		esc( f.id ) +
		'" placeholder="' +
		esc( __( 'Latin letters, no spaces', 'shootbook' ) ) +
		'"></label>' +
		( note
			? '<div class="bkb-sub">' +
				__( 'Heading', 'shootbook' ) +
				'</div>' +
				e.labels( p + '.label' ) +
				'<div class="bkb-sub">' +
				__( 'Text', 'shootbook' ) +
				'</div>' +
				e.areas( p + '.help' )
			: commonParts( e, p, { half: false, placeholder } ) +
				'<p>' +
				e.check( p + '.required', __( 'Required', 'shootbook' ) ) +
				'</p>' ) +
		( [ 'choice', 'radio', 'multi' ].indexOf( type ) >= 0
			? '<div class="bkb-sub">' +
				__( 'Choices', 'shootbook' ) +
				'</div>' +
				choices
					.map(
						( c, j ) =>
							'<div class="bkb-choice">' +
							e.idInput( p + '.choices.' + j + '.id' ) +
							e.labels( p + '.choices.' + j + '.label', c.id ) +
							listTools( p + '.choices', j, choices.length ) +
							'</div>'
					)
					.join( '' ) +
				addBtn( p + '.choices', __( 'Add choice', 'shootbook' ) )
			: '' ) +
		conditions( e, p ) +
		'<p><button type="button" class="button-link bkb-del" data-act="del" data-path="' +
		path +
		'" data-i="' +
		i +
		'">' +
		__( 'Delete the field', 'shootbook' ) +
		'</button></p>'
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
			'Each form has its own structure, fields, texts and look. Services, prices, the schedule and e-mails are shared. Put a form on a page with its shortcode.',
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
			'A new form starts as a copy of the structure, fields and look of the main form.',
			'shootbook'
		) +
		'</p>'
	);
}

/** The choices of the session language. */
function slangChoices( e: Editor, b: string ): string {
	const sl = ( e.get( b + 'fields.slang.choices' ) as SlangChoice[] ) || [];
	return (
		'<div class="bkb-sub">' +
		__( 'Choices', 'shootbook' ) +
		'</div>' +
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
					listTools( b + 'fields.slang.choices', j, sl.length ) +
					'</div>'
				);
			} )
			.join( '' ) +
		addBtn( b + 'fields.slang.choices', __( 'Add language', 'shootbook' ) )
	);
}

/** The fields every form knows, besides the owner's own ones. */
function usualFields(): Record< string, string > {
	return {
		name: __( 'Name', 'shootbook' ),
		email: __( 'E-mail address', 'shootbook' ),
		phone: __( 'Phone', 'shootbook' ),
		slang: __( 'Session language', 'shootbook' ),
		details: __( 'Details', 'shootbook' ),
		message: __( 'Message', 'shootbook' ),
	};
}

/** The names of all the fields of the shown form; the own ones are "x-" and their code. */
export function fieldNames( e: Editor ): string[] {
	const own = ( e.get( e.base() + 'fields.custom' ) as CustomField[] ) || [];
	return Object.keys( usualFields() ).concat(
		own.map( ( f ) => 'x-' + f.id )
	);
}

export function fields( e: Editor ): string {
	const b = e.base();
	const usual = usualFields();
	const own = ( e.get( b + 'fields.custom' ) as CustomField[] ) || [];
	const known = fieldNames( e );
	const kinds = fieldTypes();
	const lang = e.langs()[ 0 ];
	const card = ( name: string, i: number ): string => {
		const p = b + 'fields.' + name;
		const n = own.findIndex( ( f ) => 'x-' + f.id === name );
		let title = usual[ name ];
		let kind = '';
		let body: string;
		let onOff = '';
		if ( n >= 0 ) {
			const f = own[ n ];
			title = ( f.label && f.label[ lang ] ) || f.id;
			kind = ( kinds.find( ( k ) => k[ 0 ] === f.type ) ||
				kinds[ 0 ] )[ 1 ];
			body = ownField( e, b + 'fields.custom', n );
		} else {
			const always = name === 'name' || name === 'email';
			if ( always ) {
				kind = __( 'always, required', 'shootbook' );
			} else {
				onOff = e.check( p + '.on', __( 'Show', 'shootbook' ) );
			}
			body =
				commonParts( e, p, {
					half: [ 'details', 'message' ].indexOf( name ) < 0,
					placeholder:
						name === 'slang'
							? ''
							: __( 'Placeholder', 'shootbook' ),
				} ) +
				'<p class="description">' +
				( name === 'details'
					? __(
							'For example “Guests: height and build of each” or “What needs to be done”.',
							'shootbook'
						)
					: __(
							'An empty label uses the text from the Texts tab.',
							'shootbook'
						) ) +
				'</p>' +
				( [ 'phone', 'details', 'message' ].indexOf( name ) >= 0
					? '<p>' +
						e.check(
							p + '.required',
							__( 'Required', 'shootbook' )
						) +
						'</p>'
					: '' ) +
				( name === 'slang' ? slangChoices( e, b ) : '' );
		}
		return (
			'<div class="bkb-fcard"><div class="bkb-fcard-tools">' +
			onOff +
			orderTools( b + 'fields.order', known, name, i ) +
			'</div><details data-field="' +
			esc( name ) +
			'"' +
			( e.open.has( name ) ? ' open' : '' ) +
			'><summary><b>' +
			esc( title ) +
			'</b>' +
			( kind ? ' <span>' + esc( kind ) + '</span>' : '' ) +
			'</summary>' +
			body +
			'</details></div>'
		);
	};
	return (
		formPicker( e ) +
		'<p class="description">' +
		__(
			'The fields of the “Details of the client” step in their order. Click a field to change its label, help, width and conditions. Answers to own fields are in the request and in the e-mail to you.',
			'shootbook'
		) +
		'</p>' +
		e
			.order( b + 'fields.order', known )
			.map( card )
			.join( '' ) +
		addBtn( b + 'fields.custom', __( 'Add field', 'shootbook' ) )
	);
}

/** The names of the texts on the Texts tab; a text without a name shows its key. */
function textNames(): Record< string, string > {
	return {
		intro_title: __( 'Heading above the form', 'shootbook' ),
		intro: __( 'Text above the form', 'shootbook' ),
		h_service: __( '“What is booked” step: heading', 'shootbook' ),
		price_h: __( 'Price on a card ({price})', 'shootbook' ),
		price_from: __(
			'Price on a card when price rules can change it ({price})',
			'shootbook'
		),
		h_date: __( '“Date and time” step: heading', 'shootbook' ),
		h_details: __( '“Details” step: heading', 'shootbook' ),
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
			'“Date and time” step: heading (request without a calendar)',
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
	const b = e.base();
	const shared = ( e.S.texts && e.S.texts[ lang ] ) || {};
	// An added form changes only its own texts: without them it has those of the main form.
	const def = {
		...( e.A.texts[ lang ] || e.A.texts.en ),
		...( b ? shared : {} ),
	};
	const names = textNames();
	return (
		formPicker( e ) +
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
		( b
			? __(
					'An empty field uses the text of the main form, shown in grey. E-mails are the same for all forms.',
					'shootbook'
				)
			: __(
					'An empty field uses the default text, shown in grey. E-mails can use {name}, {summary}, {where}, {calendar}, {book_url}, {site}, {signature}.',
					'shootbook'
				) ) +
		'</p>' +
		'<table class="form-table bkb-texts">' +
		Object.keys( def )
			.filter( ( k ) => ! b || k.indexOf( 'm_' ) !== 0 )
			.map( ( k ) => {
				const long =
					/^m_(ack|conf|decl|rem)$/.test( k ) ||
					k === 'consent' ||
					k === 'intro';
				const p = b + 'texts.' + lang + '.' + k;
				const v = esc( e.get( p ) );
				return row(
					names[ k ] || k,
					long
						? '<textarea class="large-text" rows="' +
								( k === 'intro' ? 3 : 6 ) +
								'" data-p="' +
								p +
								'" placeholder="' +
								esc( def[ k ] ) +
								'">' +
								v +
								'</textarea>'
						: '<input type="text" class="large-text" data-p="' +
								p +
								'" placeholder="' +
								esc( def[ k ] ) +
								'" value="' +
								v +
								'">'
				);
			} )
			.join( '' ) +
		'</table>'
	);
}
