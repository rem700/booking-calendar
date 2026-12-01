/* The HTML of the form, built once from window.BKB. */
import { esc } from '../shared/html';
import { fmtH, pad } from './format';
import type { BookingConfig, CustomField } from './types';

/** A row of buttons; the state key is in data-k and the value in data-v. */
function seg(
	k: string,
	label: string,
	opts: Array< [ string | number, string ] >,
	extra?: string
): string {
	return (
		'<div class="bkb-row' +
		( extra || '' ) +
		'" data-row="' +
		esc( k ) +
		'"><span class="bkb-lbl" id="bkb-l-' +
		esc( k ) +
		'">' +
		esc( label ) +
		'</span>' +
		'<div class="bkb-seg" role="group" aria-labelledby="bkb-l-' +
		esc( k ) +
		'">' +
		opts
			.map(
				( o ) =>
					'<button type="button" data-k="' +
					esc( k ) +
					'" data-v="' +
					esc( o[ 0 ] ) +
					'" aria-pressed="false">' +
					esc( o[ 1 ] ) +
					'</button>'
			)
			.join( '' ) +
		'</div></div>'
	);
}

function field(
	name: string,
	label: string,
	input: string,
	req: boolean
): string {
	return (
		'<div class="bkb-f" data-f="' +
		esc( name ) +
		'"><label for="bkb-' +
		esc( name ) +
		'">' +
		esc( label ) +
		( req ? '\u00a0*' : '' ) +
		'</label>' +
		input +
		'<div class="bkb-ferr" id="bkb-' +
		esc( name ) +
		'-err"></div></div>'
	);
}

/** One of the form's own fields; its name is "x-" and the field code. */
function customField( f: CustomField ): string {
	const n = 'x-' + f.id;
	const attrs =
		' id="bkb-' +
		esc( n ) +
		'" name="' +
		esc( n ) +
		'"' +
		( f.required ? ' required' : '' ) +
		' aria-describedby="bkb-' +
		esc( n ) +
		'-err"';
	const ph = f.placeholder
		? ' placeholder="' + esc( f.placeholder ) + '"'
		: '';
	if ( f.type === 'check' ) {
		return (
			'<div class="bkb-f bkb-f-check" data-f="' +
			esc( n ) +
			'"><label class="bkb-check"><input type="checkbox" value="1"' +
			attrs +
			'><span class="bkb-box" aria-hidden="true"></span><span>' +
			esc( f.label ) +
			( f.required ? '\u00a0*' : '' ) +
			'</span></label><div class="bkb-ferr" id="bkb-' +
			esc( n ) +
			'-err"></div></div>'
		);
	}
	let input: string;
	if ( f.type === 'textarea' ) {
		input = '<textarea rows="2"' + attrs + ph + '></textarea>';
	} else if ( f.type === 'choice' ) {
		input =
			'<select' +
			attrs +
			'><option value="">' +
			esc( f.placeholder || '—' ) +
			'</option>' +
			f.choices
				.map(
					( c ) =>
						'<option value="' +
						esc( c.id ) +
						'">' +
						esc( c.label ) +
						'</option>'
				)
				.join( '' ) +
			'</select>';
	} else if ( f.type === 'number' ) {
		input = '<input type="text" inputmode="decimal"' + attrs + ph + '>';
	} else {
		input = '<input type="text"' + attrs + ph + '>';
	}
	return field( n, f.label, input, f.required );
}

/** Step 1: service, location, duration with the packages, options. Empty when there is nothing to choose. */
function sessionRows( C: BookingConfig ): string {
	const T = C.t;
	const P = C.packages || [];
	const yn: Array< [ string, string ] > = [
		[ '0', T.no ],
		[ '1', T.yes ],
	];
	let html = '';
	if ( C.services.length > 1 ) {
		html += seg(
			'service',
			T.service,
			C.services.map( ( s ) => [ s.id, s.label ] )
		);
	}
	if ( C.locations.length > 1 ) {
		html += seg(
			'location',
			T.location,
			C.locations.map( ( s ) => [ s.id, s.label ] )
		);
	}
	// Packages sit next to the plain durations: "p:<id>" in the same row.
	if ( C.durations.length > 1 || P.length ) {
		const durations: Array< [ string | number, string ] > = C.durations.map(
			( h ) => [ h, fmtH( T, h ) ]
		);
		html += seg(
			'hours',
			T.duration,
			durations.concat( P.map( ( p ) => [ 'p:' + p.id, p.label ] ) )
		);
	}
	C.options.forEach( ( o ) => {
		html += seg(
			'o:' + o.id,
			o.label,
			o.type === 'choice'
				? o.choices.map( ( c ) => [ c.id, c.label ] )
				: yn,
			' bkb-row-opt'
		);
	} );
	if ( html ) {
		html += '<div class="bkb-dur"></div>';
	}
	return html;
}

function details( C: BookingConfig ): string {
	const T = C.t;
	const F = C.fields;
	const consent = T.consent
		.replace( '%s', esc( C.privacy ) )
		.replace(
			'<a ',
			'<a style="color:inherit;text-decoration:underline" '
		);
	return (
		'<div class="bkb-grid2">' +
		field(
			'name',
			T.name,
			'<input id="bkb-name" name="name" autocomplete="name" required aria-describedby="bkb-name-err">',
			true
		) +
		field(
			'email',
			T.email,
			'<input id="bkb-email" name="email" type="email" inputmode="email" autocomplete="email" required aria-describedby="bkb-email-err">',
			true
		) +
		( F.phone
			? field(
					'phone',
					T.phone,
					'<input id="bkb-phone" name="phone" autocomplete="tel">',
					false
				)
			: '' ) +
		( F.slang.length
			? '<div class="bkb-f">' +
				seg(
					'slang',
					T.session_lang,
					F.slang.map( ( c ) => [ c.id, c.label ] ),
					' bkb-row-stack'
				) +
				'</div>'
			: '' ) +
		'</div>' +
		( F.details.on
			? field(
					'details',
					F.details.label,
					'<textarea id="bkb-details" name="details" rows="2" placeholder="' +
						esc( F.details.placeholder ) +
						'"' +
						( F.details.required ? ' required' : '' ) +
						' aria-describedby="bkb-details-err"></textarea>',
					F.details.required
				)
			: '' ) +
		( F.message
			? field(
					'msg',
					T.msg,
					'<textarea id="bkb-msg" name="msg" rows="2"></textarea>',
					false
				)
			: '' ) +
		( F.custom || [] ).map( customField ).join( '' ) +
		'<label class="bkb-hp" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>' +
		'<div class="bkb-f" data-f="consent"><label class="bkb-check"><input type="checkbox" name="consent" required aria-describedby="bkb-consent-err"><span class="bkb-box" aria-hidden="true"></span><span>' +
		consent +
		'</span></label><div class="bkb-ferr" id="bkb-consent-err"></div></div>'
	);
}

/** The row of step names above a form that shows one step at a time. */
function stepBar( C: BookingConfig, session: boolean ): string {
	const T = C.t;
	const names = ( session ? [ T.h_service ] : [] ).concat( [
		T.h_date,
		T.h_details,
	] );
	return (
		'<ol class="bkb-bar">' +
		names
			.map(
				( t, i ) =>
					'<li><button type="button" data-step="' +
					i +
					'"><span class="bkb-n">' +
					pad( i + 1 ) +
					'</span>' +
					esc( t ) +
					'</button></li>'
			)
			.join( '' ) +
		'</ol>'
	);
}

/** The whole form: three numbered steps and the summary with the price and the button. */
export function formHtml( C: BookingConfig ): string {
	const T = C.t;
	let n = 0;
	const head = ( title: string ) => {
		n++;
		return (
			'<div class="bkb-h" role="heading" aria-level="3"><span class="bkb-n">' +
			pad( n ) +
			'</span>' +
			esc( title ) +
			'</div>'
		);
	};
	const session = sessionRows( C );
	const steps = C.layout === 'steps';
	let html =
		'<form class="bkb-form' +
		( steps ? ' bkb-steps' : '' ) +
		'" novalidate>' +
		( steps ? stepBar( C, !! session ) : '' ) +
		'<div class="bkb-top' +
		( session ? '' : ' bkb-top-single' ) +
		'">';
	if ( session ) {
		html +=
			'<section class="bkb-step bkb-session">' +
			head( T.h_service ) +
			session +
			'</section>';
	}
	html +=
		'<section class="bkb-step" id="bkb-slot">' +
		( C.layout === 'request'
			? head( T.h_when ) +
				'<div class="bkb-f" data-f="slot"><label for="bkb-date">' +
				esc( T.pref_date ) +
				'\u00a0*</label><input type="date" id="bkb-date" name="date" required' +
				( C.days
					? ' min="' +
						esc( C.days[ 0 ] ) +
						'" max="' +
						esc( C.days[ 1 ] ) +
						'"'
					: '' ) +
				' aria-describedby="bkb-slot-err"></div><div class="bkb-times" hidden></div>'
			: head( T.h_date ) +
				'<div class="bkb-cal"></div><div class="bkb-times" aria-live="polite"></div>' ) +
		( session ? '' : '<div class="bkb-dur"></div>' ) +
		'<div class="bkb-tz">' +
		esc( C.layout === 'request' ? T.req_note : T.tz ) +
		'</div><div class="bkb-ferr" id="bkb-slot-err"></div></section></div>';
	html +=
		'<section class="bkb-step bkb-details">' +
		head( T.h_details ) +
		details( C ) +
		'</section>';
	if ( steps ) {
		html +=
			'<div class="bkb-stepnav"><button type="button" class="bkb-back">' +
			esc( T.step_back ) +
			'</button><button type="button" class="bkb-next">' +
			esc( T.step_next ) +
			'</button></div>';
	}
	html +=
		'<div class="bkb-stub"><div class="bkb-stub-main"><div class="bkb-lbl">' +
		esc( T.recap ) +
		'</div><div class="bkb-recap" aria-live="polite"></div></div>' +
		'<div class="bkb-stub-side"><div class="bkb-price-box"><div class="bkb-lbl">' +
		esc( T.price ) +
		'</div><div class="bkb-price"></div></div>' +
		'<button type="submit" class="bkb-submit">' +
		esc( T.submit ) +
		'</button></div></div>' +
		'<div class="bkb-err" role="alert"></div><div class="bkb-note">' +
		esc( T.note ) +
		'</div></form>';
	return html;
}

/** The message after sending, with the same summary and price. */
export function doneHtml(
	C: BookingConfig,
	recap: string,
	price: string,
	email: string
): string {
	const T = C.t;
	return (
		'<div class="bkb-ok" tabindex="-1">' +
		'<div class="bkb-ok-mark" aria-hidden="true">✓</div><div class="bkb-ok-title" role="heading" aria-level="3">' +
		esc( T.ok_title ) +
		'</div>' +
		'<div class="bkb-stub bkb-stub-ok"><div class="bkb-stub-main"><div class="bkb-recap">' +
		recap +
		'</div></div>' +
		( price
			? '<div class="bkb-stub-side"><div class="bkb-lbl">' +
				esc( T.price ) +
				'</div><div class="bkb-price">' +
				esc( price ) +
				'</div></div>'
			: '' ) +
		'</div>' +
		'<div>' +
		esc( T.ok_mail.replace( '%s', email ) ) +
		'</div><div>' +
		esc( T.ok_next ) +
		'</div></div>'
	);
}
