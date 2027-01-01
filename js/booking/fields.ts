/* The fields of the "Your details" step: their order, their HTML, and which of them are shown. */
import { esc } from '../shared/html';
import type {
	BookingConfig,
	BookingState,
	CustomField,
	FieldView,
} from './types';

/** Kinds of own fields that are a plain input, with the type and the attributes of the input. */
const INPUTS: Record< string, string > = {
	text: 'type="text"',
	number: 'type="text" inputmode="decimal"',
	tel: 'type="tel" autocomplete="tel"',
	url: 'type="text" inputmode="url"',
	date: 'type="date"',
	time: 'type="time"',
};

/** The name of the form control of a field; only the message is called differently. */
export function controlName( name: string ): string {
	return name === 'message' ? 'msg' : name;
}

export function ownField( C: BookingConfig, name: string ): CustomField | null {
	return (
		( C.fields.custom || [] ).find( ( f ) => 'x-' + f.id === name ) || null
	);
}

/** The field is switched on in this form. */
function isOn( C: BookingConfig, name: string ): boolean {
	const F = C.fields;
	switch ( name ) {
		case 'name':
		case 'email':
			return true;
		case 'phone':
			return F.phone;
		case 'message':
			return F.message;
		case 'details':
			return F.details.on;
		case 'slang':
			return F.slang.length > 0;
		default:
			return !! ownField( C, name );
	}
}

/** The fields of the form in their order. A config changed by an add-on may have no list. */
export function fieldList( C: BookingConfig ): FieldView[] {
	const T = C.t;
	const F = C.fields;
	const view = (
		name: string,
		label: string,
		more: Partial< FieldView >
	): FieldView => ( {
		name,
		label,
		placeholder: '',
		help: '',
		width: 'full',
		required: false,
		...more,
	} );
	const list = F.list || [
		view( 'name', T.name, { width: 'half', required: true } ),
		view( 'email', T.email, { width: 'half', required: true } ),
		view( 'phone', T.phone, { width: 'half' } ),
		view( 'slang', T.session_lang, { width: 'half' } ),
		view( 'details', F.details.label, F.details ),
		view( 'message', T.msg, {} ),
		...( F.custom || [] ).map( ( f ) => view( 'x-' + f.id, f.label, f ) ),
	];
	return list.filter( ( v ) => isOn( C, v.name ) );
}

/** An own field may be only for some services or locations. */
export function fieldShown(
	C: BookingConfig,
	st: BookingState,
	name: string
): boolean {
	const f = ownField( C, name );
	if ( ! f ) {
		return true;
	}
	const fits = ( list: string[] | undefined, v: string ) =>
		! list || ! list.length || list.indexOf( v ) >= 0;
	return fits( f.services, st.service ) && fits( f.locations, st.location );
}

/** The label above, the control, the help and the place for the error. */
function wrap( v: FieldView, input: string, group?: boolean ): string {
	const n = esc( controlName( v.name ) );
	const label = esc( v.label ) + ( v.required ? '\u00a0*' : '' );
	return (
		'<div class="bkb-f" data-f="' +
		n +
		'"' +
		( group ? ' role="group" aria-labelledby="bkb-' + n + '-label"' : '' ) +
		'>' +
		( group
			? '<span class="bkb-flabel" id="bkb-' +
				n +
				'-label">' +
				label +
				'</span>'
			: '<label for="bkb-' + n + '">' + label + '</label>' ) +
		input +
		help( v ) +
		'<div class="bkb-ferr" id="bkb-' +
		n +
		'-err"></div></div>'
	);
}

function help( v: FieldView ): string {
	return v.help
		? '<div class="bkb-help" id="bkb-' +
				esc( controlName( v.name ) ) +
				'-help">' +
				esc( v.help ) +
				'</div>'
		: '';
}

/** id, name, required, placeholder and what describes the field. */
function attrs( v: FieldView, noPlaceholder?: boolean ): string {
	const n = esc( controlName( v.name ) );
	return (
		' class="bkb-input" id="bkb-' +
		n +
		'" name="' +
		n +
		'"' +
		( v.required ? ' required' : '' ) +
		( v.placeholder && ! noPlaceholder
			? ' placeholder="' + esc( v.placeholder ) + '"'
			: '' ) +
		' aria-describedby="' +
		( v.help ? 'bkb-' + n + '-help ' : '' ) +
		'bkb-' +
		n +
		'-err"'
	);
}

function textarea( v: FieldView ): string {
	return '<textarea rows="2"' + attrs( v ) + '></textarea>';
}

/** A tick or a round mark with its text. */
function tick(
	type: 'checkbox' | 'radio',
	name: string,
	value: string,
	label: string,
	more: string
): string {
	return (
		'<label class="bkb-check' +
		( type === 'radio' ? ' bkb-check-radio' : '' ) +
		'"><input type="' +
		type +
		'" name="' +
		esc( name ) +
		'" value="' +
		esc( value ) +
		'"' +
		more +
		'><span class="bkb-box" aria-hidden="true"></span><span>' +
		label +
		'</span></label>'
	);
}

function ownFieldHtml( v: FieldView, f: CustomField ): string {
	const n = v.name;
	switch ( f.type ) {
		case 'note':
			return (
				'<div class="bkb-f bkb-f-note" data-f="' +
				esc( n ) +
				'">' +
				( v.label
					? '<div class="bkb-fnote-title">' +
						esc( v.label ) +
						'</div>'
					: '' ) +
				help( v ) +
				'</div>'
			);
		case 'check':
			return (
				'<div class="bkb-f bkb-f-check" data-f="' +
				esc( n ) +
				'">' +
				tick(
					'checkbox',
					n,
					'1',
					esc( v.label ) + ( v.required ? '\u00a0*' : '' ),
					' id="bkb-' +
						esc( n ) +
						'"' +
						( v.required ? ' required' : '' ) +
						' aria-describedby="bkb-' +
						esc( n ) +
						'-err"'
				) +
				help( v ) +
				'<div class="bkb-ferr" id="bkb-' +
				esc( n ) +
				'-err"></div></div>'
			);
		case 'radio':
		case 'multi':
			return wrap(
				v,
				'<div class="bkb-ticks">' +
					f.choices
						.map( ( c ) =>
							tick(
								f.type === 'radio' ? 'radio' : 'checkbox',
								n,
								c.id,
								esc( c.label ),
								''
							)
						)
						.join( '' ) +
					'</div>',
				true
			);
		case 'choice':
			return wrap(
				v,
				'<select' +
					attrs( v, true ) +
					'><option value="">' +
					esc( v.placeholder || '—' ) +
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
					'</select>'
			);
		case 'textarea':
			return wrap( v, textarea( v ) );
		default:
			return wrap(
				v,
				'<input ' +
					( INPUTS[ f.type ] || INPUTS.text ) +
					attrs( v ) +
					'>'
			);
	}
}

function fieldHtml(
	C: BookingConfig,
	v: FieldView,
	slangRow: ( label: string ) => string
): string {
	switch ( v.name ) {
		case 'name':
			return wrap( v, '<input autocomplete="name"' + attrs( v ) + '>' );
		case 'email':
			return wrap(
				v,
				'<input type="email" inputmode="email" autocomplete="email"' +
					attrs( v ) +
					'>'
			);
		case 'phone':
			return wrap( v, '<input autocomplete="tel"' + attrs( v ) + '>' );
		case 'slang':
			return (
				'<div class="bkb-f" data-f="slang">' +
				slangRow( v.label ) +
				help( v ) +
				'</div>'
			);
		case 'details':
		case 'message':
			return wrap( v, textarea( v ) );
		default:
			return ownFieldHtml( v, ownField( C, v.name )! );
	}
}

/** All the fields; neighbours of half width share a grid with two columns. */
export function fieldsHtml(
	C: BookingConfig,
	slangRow: ( label: string ) => string
): string {
	let html = '';
	let open = false;
	fieldList( C ).forEach( ( v ) => {
		const half = v.width === 'half';
		if ( half !== open ) {
			html += half ? '<div class="bkb-grid2">' : '</div>';
			open = half;
		}
		html += fieldHtml( C, v, slangRow );
	} );
	return html + ( open ? '</div>' : '' );
}

/** What is filled in, as the request sends it: the codes of several ticks have commas between them. */
export function fieldValue( form: HTMLFormElement, f: CustomField ): string {
	const name = 'x-' + f.id;
	if ( f.type === 'check' || f.type === 'radio' || f.type === 'multi' ) {
		return Array.from(
			form.querySelectorAll< HTMLInputElement >( 'input:checked' )
		)
			.filter( ( x ) => x.name === name )
			.map( ( x ) => x.value )
			.join( ',' );
	}
	const el = form.elements.namedItem( name ) as HTMLInputElement | null;
	return el ? el.value : '';
}
