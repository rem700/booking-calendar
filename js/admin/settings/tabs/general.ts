import { __, sprintf } from '@wordpress/i18n';
import { esc } from '../../../shared/html';
import { Editor, row } from '../editor';

/** Whether each iCal address answers: the number of events, or that it could not be loaded. */
function icsStatus( e: Editor ): string {
	return ( e.A.icsStatus || [] )
		.map(
			( n, i ) =>
				sprintf(
					/* translators: %d: number of the calendar */ __(
						'Calendar %d:',
						'shootbook'
					),
					i + 1
				) +
				' ' +
				( n < 0
					? '<b style="color:#b32d2e">' +
						__( 'could not be loaded', 'shootbook' ) +
						'</b>'
					: '<b style="color:#1a7f37">' +
						sprintf(
							/* translators: %d: number of events */ __(
								'connected, events: %d',
								'shootbook'
							),
							n
						) +
						'</b>' )
		)
		.join( '<br>' );
}

export function general( e: Editor ): string {
	const S = e.S;
	const st = icsStatus( e );
	const adminLangs: Array< [ string, string ] > = [
		[ '', __( 'From the user profile', 'shootbook' ) ],
		[ 'en', 'English' ],
		[ 'ru', 'Русский' ],
	];
	return (
		'<table class="form-table">' +
		row(
			__( 'Name in e-mails', 'shootbook' ),
			e.text( 'site_name' ),
			__(
				'Used in e-mail subjects and in the calendar. Empty: the site title.',
				'shootbook'
			)
		) +
		row(
			__( 'Sender address', 'shootbook' ),
			e.text( 'from', ' placeholder="booking@example.com"' ),
			__(
				'Site e-mails to clients and to you are sent from this address. Client replies also come to it. An address on the site domain works best. Empty: the default WordPress address.',
				'shootbook'
			)
		) +
		row(
			__( 'Send requests to', 'shootbook' ),
			e.text(
				'notify',
				' placeholder="name@example.com, second@example.com"'
			),
			__(
				'Several addresses can be separated by commas. If no sender address is set, clients reply to the first one.',
				'shootbook'
			)
		) +
		row(
			__( 'Calendars (iCal)', 'shootbook' ),
			e.area(
				'ics',
				3,
				'https://calendar.google.com/calendar/ical/…/basic.ics'
			),
			__(
				'Secret iCal addresses, one per line. Time that is busy in them cannot be booked on the site. Visitors never see these addresses.',
				'shootbook'
			) + ( st ? '<br>' + st : '' )
		) +
		row(
			__( 'Contacts for the client', 'shootbook' ),
			e.text( 'contact' ),
			__(
				'For example “Instagram: @name”. Added to the client’s calendar event.',
				'shootbook'
			)
		) +
		row(
			__( 'E-mail signature', 'shootbook' ),
			e.area( 'signature', 3 ),
			__(
				'The last lines of e-mails to the client. Empty: the name.',
				'shootbook'
			)
		) +
		row(
			__( 'Form languages', 'shootbook' ),
			Object.keys( e.A.langs )
				.map(
					( l ) =>
						'<label class="bkb-inline"><input type="checkbox" data-lang="' +
						l +
						'"' +
						( e.langs().indexOf( l ) >= 0 ? ' checked' : '' ) +
						'> ' +
						esc( e.A.langs[ l ] ) +
						'</label>'
				)
				.join( '' ),
			__(
				'Service names, options and texts are filled in for these languages. The form language follows the page language.',
				'shootbook'
			)
		) +
		row(
			__( 'Privacy policy', 'shootbook' ),
			e.labels( 'privacy', __( 'link', 'shootbook' ) ),
			__(
				'Link in the consent checkbox. Empty: the privacy policy page from the WordPress settings.',
				'shootbook'
			)
		) +
		row(
			__( 'Keep requests', 'shootbook' ),
			sprintf(
				/* translators: %s: field with the number of days */ __(
					'%s days after the booking date',
					'shootbook'
				),
				e.num( 'retention_days', 30, 3650 )
			)
		) +
		row(
			__( 'Client reminder', 'shootbook' ),
			e.check(
				'reminder',
				__(
					'Send an e-mail the day before a confirmed booking',
					'shootbook'
				)
			)
		) +
		row(
			__( 'Morning digest', 'shootbook' ),
			e.check(
				'crm.digest',
				__(
					'Send a digest to the request address: new requests, who is waiting for a reply, bookings for today and tomorrow, tasks',
					'shootbook'
				)
			) +
				' ' +
				sprintf(
					/* translators: %s: field with the hour */ __(
						'at %s:00',
						'shootbook'
					),
					e.num( 'crm.digest_hour', 0, 23 )
				),
			__(
				'If there is nothing to report, no e-mail is sent.',
				'shootbook'
			)
		) +
		row(
			__( 'Admin language', 'shootbook' ),
			'<select data-p="admin_lang">' +
				adminLangs
					.map(
						( o ) =>
							'<option value="' +
							o[ 0 ] +
							'"' +
							( ( S.admin_lang || '' ) === o[ 0 ]
								? ' selected'
								: '' ) +
							'>' +
							esc( o[ 1 ] ) +
							'</option>'
					)
					.join( '' ) +
				'</select>',
			__(
				'Language of these screens, summaries and e-mails to you. Applies after saving.',
				'shootbook'
			)
		) +
		row(
			__( 'Request source', 'shootbook' ),
			e.check(
				'crm.source',
				__(
					'Remember where the visitor came to the site from',
					'shootbook'
				)
			),
			__(
				'UTM tags in the link or the site the visitor came from (Instagram, Google…). Shown in the client card and in the report. No personal data is stored until the person sends a request.',
				'shootbook'
			)
		) +
		row(
			__( 'Own sources', 'shootbook' ),
			e.area( 'crm.sources', 3 ),
			__(
				'One per line. Added to the list of sources when you add a client by hand, next to Instagram, Facebook, phone and the others.',
				'shootbook'
			)
		) +
		'</table>'
	);
}
