/* The HTML of the form, built once from window.BKB. */
import { esc } from '../shared/html';
import { fieldsHtml } from './fields';
import { fill, fmtH, money, pad } from './format';
import type { BookingConfig, Choice } from './types';

type Opt = [ string | number, string ];

interface Card {
	v: string;
	label: string;
	desc?: string;
	image?: string;
	price?: string;
}

/** A label and what is chosen below it. */
function row(
	k: string,
	label: string,
	control: string,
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
		control +
		'</div>'
	);
}

/** A row of buttons; the state key is in data-k and the value in data-v. */
function seg( k: string, label: string, opts: Opt[], extra?: string ): string {
	return row(
		k,
		label,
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
			'</div>',
		extra
	);
}

/** The price of a service for its card, "from …" when price rules can change it; '' without a price. */
function servicePrice( C: BookingConfig, c: Choice ): string {
	if ( ! c.price || C.showPrice === false ) {
		return '';
	}
	const price = fill( C.t.price_h || '{price}', {
		price: money( C.money, c.price ),
	} );
	const changes = ( C.rules || [] ).some(
		( r ) =>
			r.target !== 'option' &&
			( ! r.services.length || r.services.indexOf( c.id ) >= 0 )
	);
	return changes ? fill( C.t.price_from || '{price}', { price } ) : price;
}

/** The choices as cards: a picture, the name, a description and the price. */
function cards( k: string, label: string, list: Card[] ): string {
	return row(
		k,
		label,
		'<div class="bkb-seg bkb-cards" role="group" aria-labelledby="bkb-l-' +
			esc( k ) +
			'">' +
			list
				.map(
					( c ) =>
						'<button type="button" class="bkb-card" data-k="' +
						esc( k ) +
						'" data-v="' +
						esc( c.v ) +
						'" aria-pressed="false">' +
						( c.image
							? '<img class="bkb-card-img" src="' +
								esc( c.image ) +
								'" alt="" loading="lazy">'
							: '' ) +
						'<span class="bkb-card-text"><span class="bkb-card-title">' +
						esc( c.label ) +
						'</span>' +
						( c.desc
							? '<span class="bkb-card-desc">' +
								esc( c.desc ) +
								'</span>'
							: '' ) +
						( c.price
							? '<span class="bkb-card-price">' +
								esc( c.price ) +
								'</span>'
							: '' ) +
						'</span></button>'
				)
				.join( '' ) +
			'</div>'
	);
}

/** The choices as a drop-down list. */
function select(
	k: string,
	label: string,
	opts: Opt[],
	extra?: string
): string {
	return row(
		k,
		label,
		'<select class="bkb-input bkb-select" data-sel="' +
			esc( k ) +
			'" aria-labelledby="bkb-l-' +
			esc( k ) +
			'">' +
			opts
				.map(
					( o ) =>
						'<option value="' +
						esc( o[ 0 ] ) +
						'">' +
						esc( o[ 1 ] ) +
						'</option>'
				)
				.join( '' ) +
			'</select>',
		extra
	);
}

/** The order of names from the settings; a name that is missing there comes last. */
function ordered( saved: string[] | undefined, all: string[] ): string[] {
	const first = ( saved || [] ).filter( ( x ) => all.indexOf( x ) >= 0 );
	return first.concat( all.filter( ( x ) => first.indexOf( x ) < 0 ) );
}

/** The step with the choices: service, location, duration with the packages, options. Empty when there is nothing to choose. */
function sessionRows( C: BookingConfig ): string {
	const T = C.t;
	const P = C.packages || [];
	const look = C.choices || 'buttons';
	const pick = look === 'list' ? select : seg;
	const choices = ( k: string, label: string, list: Choice[] ) => {
		if ( list.length < 2 ) {
			return '';
		}
		return look === 'cards'
			? cards(
					k,
					label,
					list.map( ( c ) => ( {
						v: c.id,
						label: c.label,
						desc: c.desc,
						image: c.image,
						price: servicePrice( C, c ),
					} ) )
				)
			: pick(
					k,
					label,
					list.map( ( c ): Opt => [ c.id, c.label ] )
				);
	};
	const rows: Record< string, () => string > = {
		service: () => choices( 'service', T.service, C.services ),
		location: () => choices( 'location', T.location, C.locations ),
		// Packages sit next to the plain durations: "p:<id>" in the same row.
		hours: () =>
			C.durations.length > 1 || P.length
				? pick(
						'hours',
						T.duration,
						C.durations
							.map( ( h ): Opt => [ h, fmtH( T, h ) ] )
							.concat(
								P.map( ( p ): Opt => [ 'p:' + p.id, p.label ] )
							)
					)
				: '',
		options: () =>
			C.options
				.map( ( o ) =>
					( o.type === 'choice' ? pick : seg )(
						'o:' + o.id,
						o.label,
						o.type === 'choice'
							? o.choices.map( ( c ): Opt => [ c.id, c.label ] )
							: [
									[ '0', T.no ],
									[ '1', T.yes ],
								],
						' bkb-row-opt'
					)
				)
				.join( '' ),
	};
	const html = ordered( C.rows, [
		'service',
		'location',
		'hours',
		'options',
	] )
		.map( ( k ) => rows[ k ]() )
		.join( '' );
	return html ? html + '<div class="bkb-dur"></div>' : '';
}

function details( C: BookingConfig ): string {
	const consent = C.t.consent
		.replace( '%s', esc( C.privacy ) )
		.replace(
			'<a ',
			'<a style="color:inherit;text-decoration:underline" '
		);
	return (
		fieldsHtml( C, ( label ) =>
			seg(
				'slang',
				label,
				C.fields.slang.map( ( c ): Opt => [ c.id, c.label ] ),
				' bkb-row-stack'
			)
		) +
		'<label class="bkb-hp" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>' +
		'<div class="bkb-f bkb-consent" data-f="consent"><label class="bkb-check"><input type="checkbox" name="consent" required aria-describedby="bkb-consent-err"><span class="bkb-box" aria-hidden="true"></span><span>' +
		consent +
		'</span></label><div class="bkb-ferr" id="bkb-consent-err"></div></div>'
	);
}

/** The row of step names above a form that shows one step at a time. */
function stepBar( names: string[] ): string {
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

/** The whole form: the numbered steps in their order and the summary with the price and the button. */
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
	const order = ordered( C.sections, [
		'session',
		'slot',
		'details',
	] ).filter( ( k ) => k !== 'session' || session );
	const names: Record< string, string > = {
		session: T.h_service,
		slot: C.layout === 'request' ? T.h_when : T.h_date,
		details: T.h_details,
	};
	const sections: Record< string, () => string > = {
		session: () =>
			'<section class="bkb-step bkb-session">' +
			head( names.session ) +
			session +
			'</section>',
		slot: () =>
			'<section class="bkb-step bkb-slot" id="bkb-slot">' +
			head( names.slot ) +
			( C.layout === 'request'
				? '<div class="bkb-f" data-f="slot"><label for="bkb-date">' +
					esc( T.pref_date ) +
					'\u00a0*</label><input class="bkb-input" type="date" id="bkb-date" name="date" required' +
					( C.days
						? ' min="' +
							esc( C.days[ 0 ] ) +
							'" max="' +
							esc( C.days[ 1 ] ) +
							'"'
						: '' ) +
					' aria-describedby="bkb-slot-err"></div><div class="bkb-times" hidden></div>'
				: '<div class="bkb-cal"></div><div class="bkb-times" aria-live="polite"></div>' ) +
			( session ? '' : '<div class="bkb-dur"></div>' ) +
			'<div class="bkb-tz">' +
			esc( C.layout === 'request' ? T.req_note : T.tz ) +
			'</div><div class="bkb-ferr" id="bkb-slot-err"></div></section>',
		details: () =>
			'<section class="bkb-step bkb-details">' +
			head( names.details ) +
			details( C ) +
			'</section>',
	};
	let html =
		'<form class="bkb-form' +
		( steps ? ' bkb-steps' : '' ) +
		'" novalidate>' +
		( T.intro_title || T.intro
			? '<div class="bkb-intro">' +
				( T.intro_title
					? '<div class="bkb-intro-title" role="heading" aria-level="2">' +
						esc( T.intro_title ) +
						'</div>'
					: '' ) +
				( T.intro
					? '<p class="bkb-intro-text">' + esc( T.intro ) + '</p>'
					: '' ) +
				'</div>'
			: '' ) +
		( steps ? stepBar( order.map( ( k ) => names[ k ] ) ) : '' );
	// The choices and the calendar share a box with two columns when they are neighbours.
	const pair =
		session &&
		Math.abs( order.indexOf( 'session' ) - order.indexOf( 'slot' ) ) === 1;
	let inTop = false;
	order.forEach( ( k ) => {
		const top = k !== 'details';
		if ( top && ! inTop ) {
			html +=
				'<div class="bkb-top' +
				( pair ? '' : ' bkb-top-single' ) +
				'">';
		} else if ( ! top && inTop ) {
			html += '</div>';
		}
		inTop = top;
		html += sections[ k ]();
	} );
	html += inTop ? '</div>' : '';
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
