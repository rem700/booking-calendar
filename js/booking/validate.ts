/* Checks of the fields next to them, as the visitor fills them in and when the form is sent. */
import {
	controlName,
	fieldList,
	fieldShown,
	fieldValue,
	ownField,
} from './fields';
import type { BookingConfig, BookingState } from './types';

/** A field to check; the form's own fields are "x-" and the field code. */
export type FieldName = string;

const EMAIL = /^[^@\s]+@[^@\s]+\.[^@\s]+$/;

export class Validator {
	constructor(
		private readonly C: BookingConfig,
		private readonly st: BookingState,
		private readonly root: HTMLElement,
		private readonly form: HTMLFormElement
	) {}

	/** Shows the message under the field, or clears it. Returns true when the field is right. */
	private setErr( name: string, msg: string ): boolean {
		const box = this.root.querySelector( '[data-f="' + name + '"]' );
		const p = document.getElementById( 'bkb-' + name + '-err' );
		if ( p ) {
			p.textContent = msg || '';
		}
		if ( box ) {
			box.classList.toggle( 'is-bad', !! msg );
			const inp = box.querySelector( 'input,textarea,select' );
			if ( inp ) {
				inp.setAttribute( 'aria-invalid', msg ? 'true' : 'false' );
			}
		}
		return ! msg;
	}

	private value( name: string ): string {
		return ( this.form.elements.namedItem( name ) as HTMLInputElement )
			.value;
	}

	check( name: string ): boolean {
		const T = this.C.t;
		if ( name === 'name' ) {
			return this.setErr(
				'name',
				this.value( 'name' ).trim() ? '' : T.f_req
			);
		}
		if ( name === 'email' ) {
			const v = this.value( 'email' ).trim();
			let msg = '';
			if ( ! v ) {
				msg = T.f_req;
			} else if ( ! EMAIL.test( v ) ) {
				msg = T.f_email;
			}
			return this.setErr( 'email', msg );
		}
		if ( name === 'details' || name === 'phone' || name === 'msg' ) {
			const need = fieldList( this.C ).some(
				( v ) => controlName( v.name ) === name && v.required
			);
			return need
				? this.setErr( name, this.value( name ).trim() ? '' : T.f_req )
				: true;
		}
		if ( name.indexOf( 'x-' ) === 0 ) {
			const f = ownField( this.C, name );
			if (
				! f ||
				! f.required ||
				f.type === 'note' ||
				! fieldShown( this.C, this.st, name )
			) {
				return true;
			}
			const msg = f.type === 'check' ? T.f_consent : T.f_req;
			return this.setErr(
				name,
				fieldValue( this.form, f ).trim() ? '' : msg
			);
		}
		if ( name === 'consent' ) {
			return this.setErr(
				'consent',
				(
					this.form.elements.namedItem(
						'consent'
					) as HTMLInputElement
				 ).checked
					? ''
					: T.f_consent
			);
		}
		if ( name === 'slot' && this.C.layout === 'request' ) {
			return this.setErr( 'slot', this.st.date ? '' : T.f_req );
		}
		if ( name === 'slot' ) {
			const ok = !! ( this.st.date ? this.st.time : '' );
			document.getElementById( 'bkb-slot-err' )!.textContent = ok
				? ''
				: T.f_slot;
			return ok;
		}
		return true;
	}

	/**
	 * The fields that are wrong, in the order of the form; the consent is the last one of the
	 * details. The first wrong one gets the focus.
	 */
	wrong(): FieldName[] {
		const fields = fieldList( this.C )
			.map( ( v ) => controlName( v.name ) )
			.concat( [ 'consent' ] );
		const sections = this.C.sections || [];
		const detailsFirst =
			sections.indexOf( 'details' ) >= 0 &&
			sections.indexOf( 'details' ) < sections.indexOf( 'slot' );
		const order = detailsFirst
			? fields.concat( [ 'slot' ] )
			: [ 'slot' ].concat( fields );
		return order.filter( ( n ) => ! this.check( n ) );
	}
}
