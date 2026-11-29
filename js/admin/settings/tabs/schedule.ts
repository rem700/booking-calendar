import { __, sprintf } from '@wordpress/i18n';
import { esc } from '../../../shared/html';
import { Editor, days, row } from '../editor';
import { hm } from '../path';
import type { Day } from '../types';

const STEPS = [ 15, 20, 30, 45, 60, 90, 120 ];

export function schedule( e: Editor ): string {
	const s = e.S.schedule;
	const week = days()
		.map( ( d, i ) => {
			const k = 'schedule.days.' + ( i + 1 );
			const v = e.get( k ) as Day | undefined;
			const open = Array.isArray( v );
			return (
				'<tr><td>' +
				d +
				'</td><td><label><input type="checkbox" data-day="' +
				k +
				'"' +
				( open ? ' checked' : '' ) +
				'> ' +
				__( 'open', 'shootbook' ) +
				'</label></td>' +
				'<td><input type="time" data-p="' +
				k +
				'.0" data-t="time" value="' +
				( open ? hm( v[ 0 ] ) : '' ) +
				'"' +
				( open ? '' : ' disabled' ) +
				'> — ' +
				'<input type="time" data-p="' +
				k +
				'.1" data-t="time" value="' +
				( open ? hm( v[ 1 ] ) : '' ) +
				'"' +
				( open ? '' : ' disabled' ) +
				'></td></tr>'
			);
		} )
		.join( '' );
	return (
		'<table class="form-table">' +
		row(
			__( 'Opening hours', 'shootbook' ),
			'<table class="bkb-days">' + week + '</table>',
			__(
				'A booking, including preparation, must end before closing time. Hours of a single location can be changed on the Locations tab.',
				'shootbook'
			)
		) +
		row(
			__( 'Start times', 'shootbook' ),
			'<select data-p="schedule.step" data-t="num">' +
				STEPS.map(
					( m ) =>
						'<option value="' +
						m +
						'"' +
						( +s.step === m ? ' selected' : '' ) +
						'>' +
						( m < 60
							? sprintf(
									/* translators: %d: minutes */ __(
										'every %d min',
										'shootbook'
									),
									m
								)
							: sprintf(
									/* translators: %s: hours */ __(
										'every %s h',
										'shootbook'
									),
									String( m / 60 )
								) ) +
						'</option>'
				).join( '' ) +
				'</select>'
		) +
		row(
			__( 'Durations to choose from', 'shootbook' ),
			'<input type="text" class="regular-text" data-p="schedule.durations" data-t="list" value="' +
				esc( ( s.durations || [] ).join( ', ' ) ) +
				'">',
			__(
				'In hours, separated by commas, for example “1, 2, 3” or “0.5, 1”.',
				'shootbook'
			)
		) +
		row(
			__( 'Default duration', 'shootbook' ),
			sprintf(
				/* translators: %s: field with the hours */ __(
					'%s h',
					'shootbook'
				),
				e.num( 'schedule.default_duration', 0.25, 24, 0.25 )
			)
		) +
		row(
			__( 'Preparation', 'shootbook' ),
			sprintf(
				/* translators: %s: field with the minutes */ __(
					'%s min',
					'shootbook'
				),
				e.num( 'schedule.prep', 0, 480, 5 )
			),
			__(
				'Added to the chosen duration and also takes up time (changing, setting up the light and so on). 0: no preparation.',
				'shootbook'
			)
		) +
		row(
			__( 'Booking window', 'shootbook' ),
			sprintf(
				/* translators: %1$s: field with the days before the booking, %2$s: field with the days ahead */ __(
					'no sooner than in %1$s days and no further than %2$s days ahead',
					'shootbook'
				),
				e.num( 'schedule.lead_days', 0, 60 ),
				e.num( 'schedule.horizon_days', 7, 730 )
			)
		) +
		'</table>'
	);
}
