/* Checks of the fields next to them, as the visitor fills them in and when the form is sent. */
import type { BookingConfig, BookingState } from './types';

export type FieldName = 'slot' | 'name' | 'email' | 'details' | 'consent';

/** The order of the checks when the form is sent: the first wrong field gets the focus. */
export const ORDER: FieldName[] = [
	'slot',
	'name',
	'email',
	'details',
	'consent',
];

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
			const inp = box.querySelector( 'input,textarea' );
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
		const F = this.C.fields;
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
		if ( name === 'details' ) {
			return F.details.on && F.details.required
				? this.setErr(
						'details',
						this.value( 'details' ).trim() ? '' : T.f_req
					)
				: true;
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
		if ( name === 'slot' ) {
			const ok = !! ( this.st.date ? this.st.time : '' );
			document.getElementById( 'bkb-slot-err' )!.textContent = ok
				? ''
				: T.f_slot;
			return ok;
		}
		return true;
	}

	/** The fields that are wrong, in the order of ORDER. */
	wrong(): FieldName[] {
		return ORDER.filter( ( n ) => ! this.check( n ) );
	}
}
