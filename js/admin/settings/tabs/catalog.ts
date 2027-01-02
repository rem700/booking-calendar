/* What can be booked: services, packages, locations and options. Each item is a card. */
import { __ } from '@wordpress/i18n';
import { esc } from '../../../shared/html';
import {
	Editor,
	addBtn,
	days,
	listTools,
	locationChecks,
	row,
} from '../editor';
import { hm } from '../path';
import type { Day } from '../types';

function cardHead( title: string, path: string, i: number, n: number ): string {
	return (
		'<div class="bkb-card"><div class="bkb-card-head"><b>' +
		esc( title ) +
		'</b>' +
		listTools( path, i, n ) +
		'</div>'
	);
}

/** What the form shows on the card of a service or a location: a picture and a description. */
function cardFields( e: Editor, p: string ): string {
	const src = String( e.get( p + '.image' ) || '' );
	return (
		'<details><summary>' +
		__( 'Picture and description for a card', 'shootbook' ) +
		'</summary><p class="description">' +
		__(
			'Shown when “Form structure → How to choose” is set to cards.',
			'shootbook'
		) +
		'</p><div class="bkb-sub">' +
		__( 'Picture', 'shootbook' ) +
		'</div><div class="bkb-pic">' +
		( src ? '<img src="' + esc( src ) + '" alt="">' : '' ) +
		e.text( p + '.image', ' placeholder="https://"' ) +
		' <button type="button" class="button" data-act="picture" data-path="' +
		p +
		'.image">' +
		__( 'Choose a picture', 'shootbook' ) +
		'</button></div><div class="bkb-sub">' +
		__( 'Description', 'shootbook' ) +
		'</div>' +
		e.areas( p + '.desc' ) +
		'</details>'
	);
}

function locationIds( e: Editor ): string[] {
	return ( e.S.locations || [] ).map( ( l ) => l.id );
}

export function services( e: Editor ): string {
	const list = e.S.services || [];
	return (
		'<p class="description">' +
		__(
			'What can be booked. If there is only one service or no choice is needed, leave the list empty.',
			'shootbook'
		) +
		'</p>' +
		'<table class="form-table">' +
		row(
			__( 'Currency', 'shootbook' ),
			e.text( 'price.currency', ' placeholder="€" style="width:6em"' ) +
				' ' +
				e.check(
					'price.before',
					__( 'before the amount', 'shootbook' )
				),
			__(
				'With a price per hour, the form shows the price and it is saved with the request. Without one, the form shows no price, or the price from a script on your site.',
				'shootbook'
			)
		) +
		'</table>' +
		list
			.map( ( x, i ) => {
				const p = 'services.' + i;
				return (
					cardHead(
						x.id || __( 'New service', 'shootbook' ),
						'services',
						i,
						list.length
					) +
					e.idInput( p + '.id' ) +
					'<div class="bkb-sub">' +
					__( 'Title', 'shootbook' ) +
					'</div>' +
					e.labels( p + '.label', x.id ) +
					'<div class="bkb-sub">' +
					__( 'Price per hour', 'shootbook' ) +
					'</div>' +
					e.money( p + '.price' ) +
					cardFields( e, p ) +
					'</div>'
				);
			} )
			.join( '' ) +
		addBtn( 'services', __( 'Add service', 'shootbook' ) )
	);
}

export function packages( e: Editor ): string {
	const list = e.S.packages || [];
	const locs = locationIds( e );
	return (
		'<p class="description">' +
		__(
			'A set number of hours at its own price, for example 5 or 10 hours. In the form, packages are offered next to the durations, and the client books all the hours in one go.',
			'shootbook'
		) +
		'</p>' +
		list
			.map( ( x, i ) => {
				const p = 'packages.' + i;
				return (
					cardHead(
						x.id || __( 'New package', 'shootbook' ),
						'packages',
						i,
						list.length
					) +
					e.idInput( p + '.id' ) +
					'<div class="bkb-sub">' +
					__( 'Title', 'shootbook' ) +
					'</div>' +
					e.labels( p + '.label', x.id ) +
					'<div class="bkb-sub">' +
					__( 'Hours', 'shootbook' ) +
					'</div>' +
					e.num( p + '.hours', 0.5, 24, 0.5 ) +
					'<div class="bkb-sub">' +
					__( 'Package price', 'shootbook' ) +
					'</div>' +
					e.money( p + '.price' ) +
					'<p class="description">' +
					__(
						'Replaces the price per hour. Options are added on top. Empty: the hours are counted at the price of the service.',
						'shootbook'
					) +
					'</p>' +
					locationChecks(
						p,
						locs,
						x.locations || [],
						__( 'Package available at', 'shootbook' )
					) +
					'</div>'
				);
			} )
			.join( '' ) +
		addBtn( 'packages', __( 'Add package', 'shootbook' ) )
	);
}

/** The week of one location: as in the schedule, its own hours, or closed. */
function locationWeek( e: Editor, p: string ): string {
	return days()
		.map( ( d, j ) => {
			const k = p + '.days.' + ( j + 1 );
			const v = e.get( k ) as Day | undefined;
			let mode = 'off';
			if ( v === undefined ) {
				mode = 'gen';
			} else if ( Array.isArray( v ) ) {
				mode = 'own';
			}
			const opt = ( value: string, label: string ) =>
				'<option value="' +
				value +
				'"' +
				( mode === value ? ' selected' : '' ) +
				'>' +
				label +
				'</option>';
			return (
				'<tr><td>' +
				d +
				'</td><td><select data-locday="' +
				k +
				'">' +
				opt( 'gen', __( 'as in the schedule', 'shootbook' ) ) +
				opt( 'own', __( 'own hours', 'shootbook' ) ) +
				opt( 'off', __( 'closed', 'shootbook' ) ) +
				'</select></td>' +
				'<td>' +
				( Array.isArray( v )
					? '<input type="time" data-p="' +
						k +
						'.0" data-t="time" value="' +
						hm( v[ 0 ] ) +
						'"> — <input type="time" data-p="' +
						k +
						'.1" data-t="time" value="' +
						hm( v[ 1 ] ) +
						'">'
					: '' ) +
				'</td></tr>'
			);
		} )
		.join( '' );
}

export function locations( e: Editor ): string {
	const list = e.S.locations || [];
	const parallel = !! ( e.S.schedule && e.S.schedule.parallel );
	return (
		'<p class="description">' +
		__(
			'Where the booking takes place. If there is only one location, leave the list empty. A location can have its own hours, for example the hours of a partner studio.',
			'shootbook'
		) +
		'</p>' +
		( list.length > 1
			? '<p><label><input type="checkbox" data-p="schedule.parallel" data-t="bool" data-rerender="1"' +
				( e.get( 'schedule.parallel' ) ? ' checked' : '' ) +
				'> ' +
				esc( __( 'Locations are booked separately', 'shootbook' ) ) +
				'</label></p><p class="description">' +
				__(
					'On: a request takes up time only in its own location, so two halls can be booked for the same hour. Off: a request takes up the time in all locations, for example when one photographer works everywhere.',
					'shootbook'
				) +
				'</p>'
			: '' ) +
		list
			.map( ( x, i ) => {
				const p = 'locations.' + i;
				return (
					cardHead(
						x.id || __( 'New location', 'shootbook' ),
						'locations',
						i,
						list.length
					) +
					e.idInput( p + '.id' ) +
					'<div class="bkb-sub">' +
					__( 'Title', 'shootbook' ) +
					'</div>' +
					e.labels( p + '.label', x.id ) +
					( parallel
						? '<div class="bkb-sub">' +
							__( 'Bookings at the same time', 'shootbook' ) +
							'</div>' +
							'<input type="number" class="small-text" data-p="' +
							p +
							'.capacity" data-t="num" min="1" max="50" value="' +
							esc( e.get( p + '.capacity' ) || 1 ) +
							'">' +
							'<p class="description">' +
							__(
								'For example, 2 if two shoots can run in this location at once.',
								'shootbook'
							) +
							'</p>'
						: '' ) +
					'<div class="bkb-sub">' +
					__( 'Address', 'shootbook' ) +
					'</div>' +
					e.text( p + '.address' ) +
					'<p class="description">' +
					__(
						'Added to the confirmation e-mail and to the calendar event. Empty: no address.',
						'shootbook'
					) +
					'</p>' +
					cardFields( e, p ) +
					'<details><summary>' +
					__( 'Opening hours of this location', 'shootbook' ) +
					'</summary><table class="bkb-days">' +
					locationWeek( e, p ) +
					'</table></details></div>'
				);
			} )
			.join( '' ) +
		addBtn( 'locations', __( 'Add location', 'shootbook' ) )
	);
}

function optionDefault(
	e: Editor,
	p: string,
	x: NonNullable< typeof e.S.options >[ number ]
): string {
	if ( x.type === 'choice' ) {
		return (
			'<div class="bkb-sub">' +
			__( 'Default', 'shootbook' ) +
			'</div><select data-p="' +
			p +
			'.default">' +
			( x.choices || [] )
				.map(
					( c ) =>
						'<option value="' +
						esc( c.id ) +
						'"' +
						( c.id === x.default ? ' selected' : '' ) +
						'>' +
						esc( c.id ) +
						'</option>'
				)
				.join( '' ) +
			'</select>'
		);
	}
	return (
		'<div class="bkb-sub">' +
		__( 'Default', 'shootbook' ) +
		'</div><select data-p="' +
		p +
		'.default"><option value="0"' +
		( x.default !== '1' ? ' selected' : '' ) +
		'>' +
		__( 'no', 'shootbook' ) +
		'</option><option value="1"' +
		( x.default === '1' ? ' selected' : '' ) +
		'>' +
		__( 'yes', 'shootbook' ) +
		'</option></select>' +
		'<div class="bkb-sub">' +
		__( 'Extra price', 'shootbook' ) +
		'</div>' +
		e.money( p + '.price' )
	);
}

export function options( e: Editor ): string {
	const list = e.S.options || [];
	const locs = locationIds( e );
	return (
		'<p class="description">' +
		__(
			'An extra choice in the form: “yes or no” (for example, video) or one of several options (for example, your own photographer or ours).',
			'shootbook'
		) +
		'</p>' +
		list
			.map( ( x, i ) => {
				const p = 'options.' + i;
				const choices = x.choices || [];
				const ch = choices
					.map( ( c, j ) => {
						const cp = p + '.choices.' + j;
						return (
							'<div class="bkb-choice">' +
							e.idInput( cp + '.id' ) +
							e.labels( cp + '.label', c.id ) +
							'<label class="bkb-inline">' +
							__( 'Extra price', 'shootbook' ) +
							' ' +
							e.money( cp + '.price' ) +
							'</label>' +
							listTools( p + '.choices', j, choices.length ) +
							'</div>'
						);
					} )
					.join( '' );
				return (
					cardHead(
						x.id || __( 'New option', 'shootbook' ),
						'options',
						i,
						list.length
					) +
					e.idInput( p + '.id' ) +
					'<div class="bkb-sub">' +
					__( 'Type', 'shootbook' ) +
					'</div><select data-p="' +
					p +
					'.type" data-rerender="1"><option value="yesno"' +
					( x.type !== 'choice' ? ' selected' : '' ) +
					'>' +
					__( 'yes / no', 'shootbook' ) +
					'</option><option value="choice"' +
					( x.type === 'choice' ? ' selected' : '' ) +
					'>' +
					__( 'one of several', 'shootbook' ) +
					'</option></select>' +
					'<div class="bkb-sub">' +
					__( 'Title', 'shootbook' ) +
					'</div>' +
					e.labels( p + '.label', x.id ) +
					'<div class="bkb-sub">' +
					__( 'Note (optional)', 'shootbook' ) +
					'</div>' +
					e.labels( p + '.note' ) +
					( x.type === 'choice'
						? '<div class="bkb-sub">' +
							__( 'Choices', 'shootbook' ) +
							'</div>' +
							ch +
							addBtn(
								p + '.choices',
								__( 'Add choice', 'shootbook' )
							)
						: '' ) +
					optionDefault( e, p, x ) +
					'<p>' +
					e.check(
						p + '.per_hour',
						__( 'Extra price is per hour', 'shootbook' )
					) +
					'</p>' +
					locationChecks(
						p,
						locs,
						x.locations || [],
						__( 'Available at', 'shootbook' )
					) +
					'</div>'
				);
			} )
			.join( '' ) +
		addBtn( 'options', __( 'Add option', 'shootbook' ) )
	);
}
