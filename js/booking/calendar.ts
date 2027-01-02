/* The month with the free days and the start times of the chosen day, from GET /slots. */
import { esc } from '../shared/html';
import { apiUrl, pad } from './format';
import type { BookingConfig, BookingState } from './types';

export class Calendar {
	private readonly now = new Date();
	private view = { y: this.now.getFullYear(), m: this.now.getMonth() };
	/** Free start times by "date|hours|location|package". */
	private slots: Record< string, string[] > = {};
	/** Months already asked, by "YYYY-MM|hours|location|package". */
	private loaded: Record< string, boolean > = {};
	/** How many empty months in a row are skipped when the form opens. */
	private autoAdvance = 3;

	constructor(
		private readonly C: BookingConfig,
		private readonly st: BookingState,
		private readonly cal: HTMLElement,
		private readonly timesEl: HTMLElement,
		/** Called when the time kept by load() is free and chosen again. */
		private readonly onKept: () => void = () => {}
	) {}

	private sk(): string {
		return this.st.hours + '|' + this.st.location + '|' + this.st.pack;
	}

	private key(): string {
		return this.view.y + '-' + pad( this.view.m + 1 ) + '|' + this.sk();
	}

	/** The time to choose again when it is among the new free times. */
	keep = '';

	/**
	 * Shows the month, asking for its free times when they are not known yet.
	 *
	 * @param keep The chosen time to keep if it is free for the new choice as well.
	 */
	load( keep = '' ): void {
		this.keep = keep;
		const T = this.C.t;
		const st = this.st;
		const k = this.key();
		if ( this.loaded[ k ] ) {
			this.render();
			return;
		}
		this.cal.innerHTML =
			'<div class="bkb-loading">' + esc( T.loading ) + '</div>';
		const query =
			'month=' +
			this.view.y +
			'-' +
			pad( this.view.m + 1 ) +
			'&h=' +
			st.hours +
			'&loc=' +
			encodeURIComponent( st.location ) +
			( st.pack ? '&pack=' + encodeURIComponent( st.pack ) : '' );
		fetch( apiUrl( this.C.api, 'slots', query ), { credentials: 'omit' } )
			.then( ( r ) => r.json() )
			.then( ( j ) => {
				this.loaded[ k ] = true;
				const s: Record< string, string[] > =
					( j ? j.slots : null ) || {};
				const kk = this.sk();
				Object.keys( s ).forEach( ( d ) => {
					this.slots[ d + '|' + kk ] = s[ d ];
				} );
				if ( ! Object.keys( s ).length && this.autoAdvance > 0 ) {
					this.autoAdvance--;
					this.step( 1 );
					return;
				}
				this.autoAdvance = 0;
				this.render();
			} )
			.catch( () => {
				this.cal.innerHTML =
					'<div class="bkb-ferr">' + esc( T.err ) + '</div>';
			} );
	}

	/** Forgets every free time: after a "taken" answer the times are asked again. */
	forget(): void {
		Object.keys( this.loaded ).forEach( ( k ) => delete this.loaded[ k ] );
		this.slots = {};
	}

	step( d: number ): void {
		this.view.m += d;
		if ( this.view.m < 0 ) {
			this.view.m = 11;
			this.view.y--;
		}
		if ( this.view.m > 11 ) {
			this.view.m = 0;
			this.view.y++;
		}
		this.load();
	}

	private restore(): void {
		const free = this.slots[ this.st.date + '|' + this.sk() ] || [];
		if ( this.keep && free.indexOf( this.keep ) >= 0 ) {
			this.st.time = this.keep;
			this.keep = '';
			this.onKept();
		}
	}

	render(): void {
		this.restore();
		const T = this.C.t;
		const { y, m } = this.view;
		const first = new Date( y, m, 1 );
		const lead = ( first.getDay() + 6 ) % 7;
		const days = new Date( y, m + 1, 0 ).getDate();
		const isCurrent =
			y === this.now.getFullYear() && m === this.now.getMonth();
		let h =
			'<div class="bkb-cal-head"><button type="button" class="bkb-nav" data-d="-1" aria-label="' +
			esc( T.prev ) +
			'"' +
			( isCurrent ? ' disabled' : '' ) +
			'>‹</button>' +
			'<span class="bkb-month">' +
			esc( T.months[ m ] ) +
			' ' +
			y +
			'</span>' +
			'<button type="button" class="bkb-nav" data-d="1" aria-label="' +
			esc( T.next ) +
			'">›</button></div>' +
			'<div class="bkb-days">' +
			T.wd
				.map( ( w ) => '<span class="bkb-wd">' + esc( w ) + '</span>' )
				.join( '' );
		for ( let i = 0; i < lead; i++ ) {
			h += '<span></span>';
		}
		for ( let d = 1; d <= days; d++ ) {
			const ds = y + '-' + pad( m + 1 ) + '-' + pad( d );
			const free = this.slots[ ds + '|' + this.sk() ];
			h += free
				? '<button type="button" class="bkb-day" data-date="' +
					ds +
					'" aria-pressed="' +
					( this.st.date === ds ) +
					'">' +
					d +
					'</button>'
				: '<span class="bkb-day is-off">' + d + '</span>';
		}
		h += '</div>';
		this.cal.innerHTML = h;
		this.renderTimes();
	}

	renderTimes(): void {
		const T = this.C.t;
		const st = this.st;
		const list = st.date ? this.slots[ st.date + '|' + this.sk() ] : null;
		if ( ! st.date ) {
			this.timesEl.innerHTML =
				'<div class="bkb-hint">' + esc( T.pick_day ) + '</div>';
			return;
		}
		if ( ! list || ! list.length ) {
			this.timesEl.innerHTML =
				'<div class="bkb-hint">' + esc( T.no_times ) + '</div>';
			return;
		}
		this.timesEl.innerHTML =
			'<div class="bkb-lbl">' +
			esc( T.pick_time ) +
			'</div><div class="bkb-tlist">' +
			list
				.map(
					( t ) =>
						'<button type="button" class="bkb-time" data-time="' +
						t +
						'" aria-pressed="' +
						( st.time === t ) +
						'">' +
						t +
						'</button>'
				)
				.join( '' ) +
			'</div>';
	}
}
