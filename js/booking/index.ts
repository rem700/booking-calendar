/*
 * Booking Calendar form.
 * Public API for site add-ons (window.bkb):
 *   bkb.setPrice(fn)   fn(state) returns the price text, or '' to hide the price block
 *   bkb.state          current choices: service, location, hours, pack (package id or ''), opts{}, slang, date, time
 *   bkb.config         window.BKB as printed by the plugin
 *   bkb.refresh()      redraw after changing something from outside
 * Events on document: bkb:change and bkb:submitted, with detail = { state: … }.
 * window.BKB_PREFILL (object or query string) set before this script preselects choices.
 */
import { esc } from '../shared/html';
import { apiUrl, dateLabel, endTime, fill, fmtMin, money } from './format';
import { controlName, fieldList, fieldShown, fieldValue } from './fields';
import { doneHtml, formHtml } from './markup';
import { priceAmount, recapParts } from './price';
import { byId, initialState, optOn, packOn, preselection } from './state';
import { Calendar } from './calendar';
import { Validator } from './validate';
import type { BookingConfig, BookingState, PriceFn } from './types';

function emit( name: string, st: BookingState ): void {
	try {
		document.dispatchEvent(
			new CustomEvent( name, { detail: { state: st } } )
		);
	} catch {}
}

function storedSource(): string {
	try {
		return localStorage.getItem( 'bkb_src' ) || '';
	} catch {
		return '';
	}
}

function start( C: BookingConfig, root: HTMLElement ): void {
	const T = C.t;
	const P = C.packages || [];
	document.body.classList.add( 'bk-has-booking' );
	const opened = Date.now();
	const RM =
		typeof window.matchMedia === 'function'
			? matchMedia( '(prefers-reduced-motion: reduce)' ).matches
			: false;
	const smooth = (): ScrollBehavior => ( RM ? 'auto' : 'smooth' );
	let priceFn: PriceFn | null = null;

	const st = initialState(
		C,
		preselection( location.search, window.BKB_PREFILL )
	);

	root.innerHTML = formHtml( C );
	const form = root.querySelector( 'form' )!;
	const q = < E extends HTMLElement >( sel: string ) =>
		root.querySelector< E >( sel )!;
	const timesEl = q( '.bkb-times' );
	const errEl = q( '.bkb-err' );
	const priceEl = q( '.bkb-price' );
	const priceBox = q( '.bkb-price-box' );
	const durEl = root.querySelector< HTMLElement >( '.bkb-dur' );
	const recapEl = q( '.bkb-recap' );
	// Layout "request" asks for a day in a date field, without the calendar of free times.
	const calendar =
		C.layout === 'request'
			? null
			: new Calendar( C, st, q( '.bkb-cal' ), timesEl, () => update() );
	const validator = new Validator( C, st, root, form );
	const fields = form.elements as unknown as Record<
		string,
		HTMLInputElement | undefined
	>;

	const label = ( ds: string ) => dateLabel( T, ds );
	const end = ( t: string ) => endTime( t, st.hours, C.prep );
	const recap = () => recapParts( C, st );

	function stateValue( k: string ): unknown {
		if ( k.indexOf( 'o:' ) === 0 ) {
			return st.opts[ k.slice( 2 ) ];
		}
		if ( k === 'hours' && st.pack ) {
			return 'p:' + st.pack;
		}
		return st[ k as keyof BookingState ];
	}

	function syncSeg(): void {
		root.querySelectorAll< HTMLButtonElement >( '.bkb-seg button' ).forEach(
			( b ) => {
				b.setAttribute(
					'aria-pressed',
					String( stateValue( b.getAttribute( 'data-k' )! ) ) ===
						b.getAttribute( 'data-v' )
						? 'true'
						: 'false'
				);
				const v = b.getAttribute( 'data-v' )!;
				if (
					b.getAttribute( 'data-k' ) === 'hours' &&
					v.indexOf( 'p:' ) === 0
				) {
					b.hidden = ! packOn( st, byId( P, v.slice( 2 ) )! );
				}
			}
		);
		root.querySelectorAll< HTMLSelectElement >( '[data-sel]' ).forEach(
			( s ) => {
				const k = s.getAttribute( 'data-sel' )!;
				s.value = String( stateValue( k ) );
				if ( k === 'hours' ) {
					Array.from( s.options ).forEach( ( o ) => {
						if ( o.value.indexOf( 'p:' ) === 0 ) {
							const on = packOn(
								st,
								byId( P, o.value.slice( 2 ) )!
							);
							o.hidden = ! on;
							o.disabled = ! on;
						}
					} );
				}
			}
		);
		( C.fields.custom || [] ).forEach( ( f ) => {
			const el = root.querySelector< HTMLElement >(
				'[data-f="x-' + f.id + '"]'
			);
			if ( el ) {
				el.hidden = ! fieldShown( C, st, 'x-' + f.id );
			}
		} );
		C.options.forEach( ( o ) => {
			const row = root.querySelector( '[data-row="o:' + o.id + '"]' );
			if ( row ) {
				row.classList.toggle( 'is-off', ! optOn( st, o ) );
			}
		} );
	}

	// The same sum the server saves with the request, unless a site script sets its own price.
	function priceText(): string {
		if ( ! priceFn ) {
			const a = priceAmount( C, st );
			return a === null ? '' : money( C.money, a );
		}
		try {
			return String( priceFn( st ) || '' );
		} catch {
			return '';
		}
	}

	function update(): void {
		syncSeg();
		const p = priceText();
		priceBox.hidden = ! p || C.showPrice === false;
		if ( priceEl.textContent !== p ) {
			priceEl.textContent = p;
			if ( ! RM ) {
				priceEl.classList.remove( 'bkb-pop' );
				void priceEl.offsetWidth;
				priceEl.classList.add( 'bkb-pop' );
			}
		}
		if ( durEl ) {
			durEl.textContent = C.prep
				? fill( T.dur_note, {
						prep: fmtMin( T, C.prep ),
						total: fmtMin(
							T,
							Math.round( st.hours * 60 ) + C.prep
						),
					} )
				: '';
		}
		let when = '';
		if ( st.date && st.time ) {
			when = label( st.date ) + ', ' + st.time + '–' + end( st.time );
		} else if ( st.date ) {
			when =
				label( st.date ) +
				( C.layout === 'request' ? ', ' + T.time_open : '' );
		}
		const svc = byId( C.services, st.service );
		recapEl.innerHTML =
			( svc
				? '<div class="bkb-recap-pkg">' + esc( svc.label ) + '</div>'
				: '' ) +
			'<div class="bkb-recap-when' +
			( when ? '' : ' is-empty' ) +
			'">' +
			esc( when || T.f_slot ) +
			'</div>' +
			'<div class="bkb-recap-opts">' +
			esc( recap().join( ' · ' ) ) +
			'</div>';
		emit( 'bkb:change', st );
	}

	/* ---------- choices ---------- */
	let touched = false;
	const slotFirst =
		( C.sections || [] ).indexOf( 'slot' ) >= 0 &&
		( C.sections || [] ).indexOf( 'slot' ) <
			( C.sections || [] ).indexOf( 'session' );

	function choose( k: string, v: string ): void {
		if ( k.indexOf( 'o:' ) === 0 ) {
			st.opts[ k.slice( 2 ) ] = v;
		} else if ( k === 'hours' ) {
			const pk = v.indexOf( 'p:' ) === 0 ? byId( P, v.slice( 2 ) ) : null;
			st.pack = pk ? String( pk.id ) : '';
			st.hours = pk ? pk.hours : parseFloat( v );
		} else {
			( st as unknown as Record< string, string > )[ k ] = v;
		}
		// A package that is not offered at the new location gives way to the usual length.
		if (
			k === 'location' &&
			st.pack &&
			! packOn( st, byId( P, st.pack )! )
		) {
			st.pack = '';
			st.hours = C.duration;
		}
		if ( k === 'hours' || k === 'location' ) {
			// With the calendar before the choices, the time stays if it is free for the new choice too.
			const keep = slotFirst
				? st.time || calendar?.keep || ''
				: '';
			st.time = '';
			calendar?.load( keep );
		}
		update();
	}

	/* ---------- one step at a time ---------- */
	const stepEls = Array.from(
		root.querySelectorAll< HTMLElement >( '.bkb-step' )
	);
	let cur = 0;

	function showStep( i: number, scroll: boolean ): void {
		if ( C.layout !== 'steps' ) {
			return;
		}
		cur = Math.max( 0, Math.min( i, stepEls.length - 1 ) );
		stepEls.forEach( ( el, j ) =>
			el.classList.toggle( 'is-cur', j === cur )
		);
		root.querySelectorAll( '.bkb-bar button' ).forEach( ( b, j ) => {
			b.classList.toggle( 'is-done', j < cur );
			if ( j === cur ) {
				b.setAttribute( 'aria-current', 'step' );
			} else {
				b.removeAttribute( 'aria-current' );
			}
		} );
		form.classList.toggle( 'is-first', cur === 0 );
		form.classList.toggle( 'is-last', cur === stepEls.length - 1 );
		if ( scroll && form.getBoundingClientRect().top < 0 ) {
			form.scrollIntoView( { behavior: smooth(), block: 'start' } );
		}
	}

	/** The current step is filled in well enough to go on. */
	function stepOk(): boolean {
		touched = true;
		if ( stepEls[ cur ].id === 'bkb-slot' ) {
			return validator.check( 'slot' );
		}
		if ( stepEls[ cur ].classList.contains( 'bkb-details' ) ) {
			const bad = validator.wrong().filter( ( n ) => n !== 'slot' );
			document.getElementById( 'bkb-slot-err' )!.textContent = '';
			if ( bad.length ) {
				focusField( bad[ 0 ] );
			}
			return ! bad.length;
		}
		return true;
	}

	/** Scrolls to a wrong field and puts the cursor in it. */
	function focusField( name: string ): void {
		const el =
			name === 'slot'
				? document.getElementById( 'bkb-slot' )!
				: root.querySelector< HTMLElement >(
						'[data-f="' + name + '"] :is(input, textarea, select)'
					)!;
		el.scrollIntoView( { behavior: smooth(), block: 'center' } );
		if ( name !== 'slot' ) {
			setTimeout( () => el.focus( { preventScroll: true } ), 300 );
		}
	}

	root.addEventListener( 'click', ( e ) => {
		const t = e.target as HTMLElement;
		const b = t.closest ? t.closest( 'button' ) : null;
		if ( ! b || ! root.contains( b ) || b.type === 'submit' ) {
			return;
		}
		if ( b.classList.contains( 'bkb-next' ) ) {
			if ( stepOk() ) {
				showStep( cur + 1, true );
			}
			return;
		}
		if ( b.classList.contains( 'bkb-back' ) ) {
			showStep( cur - 1, true );
			return;
		}
		if ( b.hasAttribute( 'data-step' ) ) {
			const to = parseInt( b.getAttribute( 'data-step' )!, 10 );
			if ( to <= cur || ( to === cur + 1 && stepOk() ) ) {
				showStep( to, true );
			}
			return;
		}
		const k = b.getAttribute( 'data-k' );
		if ( k ) {
			choose( k, b.getAttribute( 'data-v' )! );
		} else if ( b.classList.contains( 'bkb-nav' ) ) {
			calendar?.step( parseInt( b.getAttribute( 'data-d' )!, 10 ) );
		} else if ( b.classList.contains( 'bkb-day' ) ) {
			st.date = b.getAttribute( 'data-date' )!;
			st.time = '';
			calendar?.render();
			update();
			const tl = timesEl.querySelector( '.bkb-tlist' );
			if (
				tl &&
				tl.getBoundingClientRect().top > window.innerHeight - 80
			) {
				timesEl.scrollIntoView( {
					behavior: smooth(),
					block: 'center',
				} );
			}
		} else if ( b.classList.contains( 'bkb-time' ) ) {
			st.time = b.getAttribute( 'data-time' )!;
			calendar?.renderTimes();
			update();
			if ( touched ) {
				validator.check( 'slot' );
			}
			errEl.textContent = '';
		}
	} );

	/* ---------- fields ---------- */
	const dateEl = fields.date;
	if ( dateEl ) {
		dateEl.addEventListener( 'change', () => {
			st.date = dateEl.value;
			st.time = '';
			update();
			if ( touched ) {
				validator.check( 'slot' );
			}
		} );
	}
	form.addEventListener( 'change', ( e ) => {
		const sel = ( e.target as HTMLElement ).getAttribute( 'data-sel' );
		if ( sel ) {
			choose( sel, ( e.target as HTMLSelectElement ).value );
			return;
		}
		const n = ( e.target as HTMLInputElement ).name;
		if ( ( n === 'consent' || n.indexOf( 'x-' ) === 0 ) && touched ) {
			validator.check( n );
		}
	} );
	const TICKS = [ 'check', 'radio', 'multi', 'note' ];
	fieldList( C )
		.filter(
			( v ) =>
				v.name !== 'slang' &&
				! ( C.fields.custom || [] ).some(
					( f ) =>
						'x-' + f.id === v.name && TICKS.indexOf( f.type ) >= 0
				)
		)
		.map( ( v ) => controlName( v.name ) )
		.forEach( ( n ) => {
			const el = fields[ n ];
			if ( ! el ) {
				return;
			}
			el.addEventListener( 'blur', () => {
				if ( el.value.trim() || touched ) {
					validator.check( n );
				}
			} );
			el.addEventListener( 'input', () => {
				if ( el.getAttribute( 'aria-invalid' ) === 'true' ) {
					validator.check( n );
				}
			} );
		} );
	[ 'name', 'phone', 'details', 'msg' ].forEach( ( n ) => {
		const el = fields[ n ];
		if ( el ) {
			el.addEventListener( 'input', () => emit( 'bkb:change', st ) );
		}
	} );

	/* ---------- sending ---------- */
	function requestBody() {
		const f = fields as Record< string, HTMLInputElement >;
		const opts: Record< string, string > = {};
		C.options.forEach( ( o ) => {
			if ( optOn( st, o ) ) {
				opts[ o.id ] = st.opts[ o.id ];
			}
		} );
		return {
			date: st.date,
			time: st.time,
			service: st.service,
			location: st.location,
			hours: st.hours,
			pack: st.pack,
			opts,
			price: priceText().replace( /\u00a0/g, ' ' ),
			name: f.name.value,
			email: f.email.value.trim(),
			phone: fields.phone ? fields.phone.value : '',
			details: fields.details ? fields.details.value : '',
			msg: fields.msg ? fields.msg.value : '',
			slang: st.slang,
			consent: f.consent.checked ? 1 : 0,
			website: f.website.value,
			el: Date.now() - opened,
			ui: C.lang,
			form: C.form || '',
			extra: extraValues(),
			page: location.origin + location.pathname,
			src: storedSource(),
		};
	}

	/** Answers to the form's own fields, by field code. */
	function extraValues(): Record< string, string > {
		const out: Record< string, string > = {};
		( C.fields.custom || [] ).forEach( ( f ) => {
			if ( f.type !== 'note' && fieldShown( C, st, 'x-' + f.id ) ) {
				out[ f.id ] = fieldValue( form, f );
			}
		} );
		return out;
	}

	function sent( email: string ): void {
		emit( 'bkb:submitted', st );
		if ( C.thanks && ! C.preview ) {
			location.assign( C.thanks );
			return;
		}
		root.innerHTML = doneHtml( C, recapEl.innerHTML, priceText(), email );
		const ok = q( '.bkb-ok' );
		ok.scrollIntoView( { block: 'start' } );
		ok.focus( { preventScroll: true } );
	}

	function failed( btn: HTMLButtonElement, status: number ): void {
		btn.disabled = false;
		btn.textContent = T.submit;
		if ( status === 409 ) {
			errEl.textContent = T.err_taken;
			calendar?.forget();
			st.time = '';
			calendar?.load();
			update();
			document
				.getElementById( 'bkb-slot' )!
				.scrollIntoView( { behavior: smooth(), block: 'start' } );
		} else if ( status === 422 ) {
			errEl.textContent = T.err_fields;
		} else {
			errEl.textContent = T.err;
		}
	}

	form.addEventListener( 'submit', ( e ) => {
		e.preventDefault();
		touched = true;
		errEl.textContent = '';
		const bad = validator.wrong();
		if ( bad.length ) {
			const step = stepEls.find(
				( el ) =>
					el.classList.contains( 'bkb-details' ) ===
					( bad[ 0 ] !== 'slot' )
			);
			showStep(
				bad[ 0 ] === 'slot'
					? stepEls.indexOf( q( '#bkb-slot' ) )
					: stepEls.indexOf( step! ),
				false
			);
			focusField( bad[ 0 ] );
			return;
		}
		if ( C.preview ) {
			return;
		}
		const body = requestBody();
		const btn = q< HTMLButtonElement >( '.bkb-submit' );
		btn.disabled = true;
		btn.textContent = T.sending;
		fetch( apiUrl( C.api, 'request' ), {
			method: 'POST',
			credentials: 'omit',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify( body ),
		} )
			.then( ( r ) => r.json().then( ( j ) => ( { s: r.status, j } ) ) )
			.then( ( res ) => {
				if ( res.s === 200 && res.j && res.j.ok ) {
					sent( body.email );
					return;
				}
				failed( btn, res.s );
			} )
			.catch( () => {
				btn.disabled = false;
				btn.textContent = T.submit;
				errEl.textContent = T.err;
			} );
	} );

	// "After sending" in the preview of the settings page.
	if ( C.preview ) {
		document.addEventListener( 'bkb:preview-done', () =>
			sent( 'name@example.com' )
		);
	}

	window.bkb = {
		state: st,
		config: C,
		form,
		setPrice( fn ) {
			priceFn = typeof fn === 'function' ? fn : null;
			update();
		},
		refresh() {
			update();
		},
		recap,
		dateLabel: label,
		endTime: end,
	};

	showStep( 0, false );
	update();
	calendar?.load();
}

const config = window.BKB;
const box = document.getElementById( 'bkb' );
if ( config && box ) {
	start( config, box );
}
