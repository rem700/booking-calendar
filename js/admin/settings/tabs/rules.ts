/* Price rules: the price changes by the day, the time, the location and the length. */
import { __ } from '@wordpress/i18n';
import { esc } from '../../../shared/html';
import { Editor, addBtn, days, listTools } from '../editor';
import { hm } from '../path';
import type { PriceRuleItem } from '../types';

/** Checkboxes for a list of codes; nothing checked means all. */
function checks(
	path: string,
	values: Array< [ string, string ] >,
	on: unknown[],
	title: string,
	none: string
): string {
	if ( ! values.length ) {
		return '';
	}
	const set = ( on || [] ).map( String );
	return (
		'<div class="bkb-sub">' +
		esc( title ) +
		'</div>' +
		values
			.map(
				( [ v, label ] ) =>
					'<label class="bkb-inline"><input type="checkbox" data-only="' +
					path +
					'" value="' +
					esc( v ) +
					'"' +
					( set.indexOf( v ) >= 0 ? ' checked' : '' ) +
					'> ' +
					esc( label ) +
					'</label>'
			)
			.join( '' ) +
		'<p class="description">' +
		esc( none ) +
		'</p>'
	);
}

/** The select of what the rule changes: the service price or the price of an option or of one choice. */
function target( e: Editor, p: string, x: PriceRuleItem ): string {
	const cur =
		x.target === 'option'
			? 'option:' +
				( x.option || '' ) +
				( x.choice ? ':' + x.choice : '' )
			: 'service';
	const opt = ( v: string, label: string ) =>
		'<option value="' +
		esc( v ) +
		'"' +
		( v === cur ? ' selected' : '' ) +
		'>' +
		esc( label ) +
		'</option>';
	let html = opt(
		'service',
		__( 'Price per hour of the service', 'shootbook' )
	);
	( e.S.options || [] ).forEach( ( o ) => {
		if ( ! o.id ) {
			return;
		}
		if ( o.type === 'choice' ) {
			html += opt(
				'option:' + o.id,
				__( 'Option', 'shootbook' ) +
					' ' +
					o.id +
					': ' +
					__( 'every choice', 'shootbook' )
			);
			( o.choices || [] ).forEach( ( c ) => {
				if ( c.id ) {
					html += opt(
						'option:' + o.id + ':' + c.id,
						__( 'Option', 'shootbook' ) + ' ' + o.id + ': ' + c.id
					);
				}
			} );
		} else {
			html += opt(
				'option:' + o.id,
				__( 'Option', 'shootbook' ) + ' ' + o.id
			);
		}
	} );
	return (
		'<div class="bkb-sub">' +
		__( 'What changes', 'shootbook' ) +
		'</div><select data-ruletarget="' +
		p +
		'">' +
		html +
		'</select>'
	);
}

function change( e: Editor, p: string, x: PriceRuleItem ): string {
	const mode = x.mode || 'percent';
	const opt = ( v: string, label: string ) =>
		'<option value="' +
		v +
		'"' +
		( v === mode ? ' selected' : '' ) +
		'>' +
		esc( label ) +
		'</option>';
	let unit = '%';
	if ( mode !== 'percent' ) {
		unit = ( e.S.price && e.S.price.currency ) || '';
	}
	let help: string = __(
		'For example 20 for 20 percent more, or −10 for a 10 percent discount.',
		'shootbook'
	);
	if ( mode === 'set' ) {
		help = __(
			'The new price instead of the one in the settings. For a service and an option per hour, it is the price per hour.',
			'shootbook'
		);
	} else if ( mode === 'add' ) {
		help = __(
			'Added to the price, or taken off with a minus. For a service and an option per hour, it is per hour.',
			'shootbook'
		);
	}
	return (
		'<div class="bkb-sub">' +
		__( 'How', 'shootbook' ) +
		'</div><select data-p="' +
		p +
		'.mode" data-rerender="1">' +
		opt( 'percent', __( 'change by a percent', 'shootbook' ) ) +
		opt( 'add', __( 'change by a sum', 'shootbook' ) ) +
		opt( 'set', __( 'set the price', 'shootbook' ) ) +
		'</select> <input type="number" class="small-text" style="width:8em" data-p="' +
		p +
		'.value" data-t="num" step="0.01"' +
		( mode === 'set' ? ' min="0"' : '' ) +
		' value="' +
		esc( x.value ?? '' ) +
		'" placeholder="0"> ' +
		esc( unit ) +
		'<p class="description">' +
		help +
		'</p>'
	);
}

function when( e: Editor, p: string, x: PriceRuleItem ): string {
	const names = days();
	return (
		checks(
			p + '.services',
			( e.S.services || [] )
				.filter( ( s ) => s.id )
				.map( ( s ) => [ s.id, s.id ] ),
			x.services || [],
			__( 'Services', 'shootbook' ),
			__( 'Nothing checked: all services.', 'shootbook' )
		) +
		checks(
			p + '.locations',
			( e.S.locations || [] )
				.filter( ( l ) => l.id )
				.map( ( l ) => [ l.id, l.id ] ),
			x.locations || [],
			__( 'Locations', 'shootbook' ),
			__( 'Nothing checked: everywhere.', 'shootbook' )
		) +
		checks(
			p + '.days',
			names.map( ( d, i ) => [ String( i + 1 ), d ] ),
			x.days || [],
			__( 'Days of the week', 'shootbook' ),
			__( 'Nothing checked: every day.', 'shootbook' )
		) +
		'<div class="bkb-sub">' +
		__( 'Time of day', 'shootbook' ) +
		'</div><input type="time" data-p="' +
		p +
		'.from" data-t="time" value="' +
		hm( x.from ) +
		'"> — <input type="time" data-p="' +
		p +
		'.to" data-t="time" value="' +
		hm( x.to ) +
		'"><p class="description">' +
		__(
			'Empty: any time. If a session takes only part of this time, each part is counted at its own price. Not used in a form without a calendar.',
			'shootbook'
		) +
		'</p>' +
		'<div class="bkb-sub">' +
		__( 'Dates', 'shootbook' ) +
		'</div><input type="date" data-p="' +
		p +
		'.date_from" value="' +
		esc( x.date_from || '' ) +
		'"> — <input type="date" data-p="' +
		p +
		'.date_to" value="' +
		esc( x.date_to || '' ) +
		'"><p class="description">' +
		__(
			'For example holidays or a season. Empty: any date.',
			'shootbook'
		) +
		'</p>' +
		'<div class="bkb-sub">' +
		__( 'Session of at least, hours', 'shootbook' ) +
		'</div>' +
		e.num( p + '.min_hours', 0, 24, 0.5 ) +
		'<p class="description">' +
		__( 'Empty or 0: any length.', 'shootbook' ) +
		'</p>'
	);
}

export function rules( e: Editor ): string {
	const list = e.S.price_rules || [];
	return (
		'<p class="description">' +
		__(
			'The price changes when the booking fits the conditions of a rule, for example on weekends, in the evening or from 3 hours. If several rules fit, the price is set by the first of them that sets a price, and their percents and sums are added up. Packages keep their own price.',
			'shootbook'
		) +
		'</p>' +
		list
			.map( ( x, i ) => {
				const p = 'price_rules.' + i;
				return (
					'<div class="bkb-card"><div class="bkb-card-head"><b>' +
					esc(
						x.name || __( 'Rule', 'shootbook' ) + ' ' + ( i + 1 )
					) +
					'</b>' +
					listTools( 'price_rules', i, list.length ) +
					'</div>' +
					'<div class="bkb-sub">' +
					__( 'Name, for yourself', 'shootbook' ) +
					'</div>' +
					e.text( p + '.name' ) +
					target( e, p, x ) +
					change( e, p, x ) +
					when( e, p, x ) +
					'</div>'
				);
			} )
			.join( '' ) +
		addBtn( 'price_rules', __( 'Add rule', 'shootbook' ) )
	);
}
