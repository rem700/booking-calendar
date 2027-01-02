/* How the form is built: the steps, the order of the choices, what comes after sending. */
import { __ } from '@wordpress/i18n';
import { esc } from '../../../shared/html';
import { Editor, orderTools, row } from '../editor';
import { formPicker } from './form';

/** A list of names with buttons that move them up and down. */
function orderList(
	e: Editor,
	path: string,
	names: Record< string, string >
): string {
	const known = Object.keys( names );
	const list = e.order( path, known );
	return (
		'<ol class="bkb-order">' +
		list
			.map(
				( k, i ) =>
					'<li><span>' +
					esc( names[ k ] ) +
					'</span>' +
					orderTools( path, known, k, i ) +
					'</li>'
			)
			.join( '' ) +
		'</ol>'
	);
}

export function structure( e: Editor ): string {
	const b = e.base();
	const classic = ( e.get( b + 'style.theme' ) || 'classic' ) === 'classic';
	return (
		formPicker( e ) +
		'<table class="form-table">' +
		row(
			__( 'Layout', 'shootbook' ),
			e.radios( b + 'layout', [
				[ 'all', __( 'All steps at once', 'shootbook' ) ],
				[ 'steps', __( 'One step at a time', 'shootbook' ) ],
				[ 'request', __( 'Request without a calendar', 'shootbook' ) ],
			] ),
			__(
				'One step at a time suits phones and narrow places on a site: “Back” and “Next” below, the price and the button on the last step.',
				'shootbook'
			) +
				'<br>' +
				__(
					'Request without a calendar: the client gives a preferred date instead of a free time. You agree on the time, set it in the request and then confirm it.',
					'shootbook'
				)
		) +
		row(
			__( 'Order of the steps', 'shootbook' ),
			orderList( e, b + 'sections', {
				session: __( 'What is booked', 'shootbook' ),
				slot: __( 'Date and time', 'shootbook' ),
				details: __( 'Details of the client', 'shootbook' ),
			} ),
			__(
				'The names of the steps are on the Texts tab. The summary with the button always comes last.',
				'shootbook'
			)
		) +
		row(
			__( 'Order of the choices', 'shootbook' ),
			orderList( e, b + 'rows', {
				service: __( 'Services', 'shootbook' ),
				location: __( 'Locations', 'shootbook' ),
				hours: __( 'Duration and packages', 'shootbook' ),
				options: __( 'Options', 'shootbook' ),
			} ),
			__(
				'Inside the “What is booked” step. A choice with a single item is not shown.',
				'shootbook'
			)
		) +
		row(
			__( 'How to choose', 'shootbook' ),
			e.radios( b + 'style.choices', [
				[ 'buttons', __( 'Buttons', 'shootbook' ) ],
				[
					'cards',
					__( 'Cards with a picture and a description', 'shootbook' ),
				],
				[ 'list', __( 'Drop-down lists', 'shootbook' ) ],
			] ),
			__(
				'Cards are for services and locations. Pictures and descriptions are added on the Services and Locations tabs.',
				'shootbook'
			)
		) +
		( classic
			? ''
			: row(
					__( 'Summary', 'shootbook' ),
					e.radios( b + 'style.summary', [
						[ 'bottom', __( 'At the bottom', 'shootbook' ) ],
						[
							'side',
							__( 'At the side, always in view', 'shootbook' ),
						],
						[
							'off',
							__( 'Only the price and the button', 'shootbook' ),
						],
					] ),
					__(
						'At the side only when the form is at least 900 pixels wide, otherwise at the bottom.',
						'shootbook'
					)
				) ) +
		row(
			__( 'Price', 'shootbook' ),
			e.check(
				b + 'style.price',
				__( 'Show the price in the form', 'shootbook' )
			),
			__(
				'Without the tick visitors do not see the price, but it is still saved with the request.',
				'shootbook'
			)
		) +
		row(
			__( 'Page after sending', 'shootbook' ),
			e.labels( b + 'thanks', 'https://' ),
			__(
				'The visitor goes to this page after sending, for example to count requests in advertising. Empty: a message in place of the form.',
				'shootbook'
			)
		) +
		'</table>'
	);
}
