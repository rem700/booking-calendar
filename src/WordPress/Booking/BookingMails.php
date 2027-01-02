<?php
/**
 * E-mails about requests.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Booking;

use Shootbook\Booking\BookingRepository;
use Shootbook\Booking\BookingStatus;
use Shootbook\Booking\Notifier;
use Shootbook\Catalog\Catalog;
use Shootbook\Core\Mail\Outbox;
use Shootbook\Core\Settings;
use Shootbook\Texts\FormTexts;
use Shootbook\WordPress\SiteProfile;

/**
 * The notice to the team and the e-mails to the client: received, confirmed, declined, a reminder.
 */
final class BookingMails implements Notifier {

	/**
	 * Sets up the service.
	 *
	 * @param Settings          $settings The settings.
	 * @param BookingSummary    $summary  Bookings as text.
	 * @param BookingIcs        $ics      Bookings as iCal events.
	 * @param FormTexts         $texts    Texts of the form and the e-mails.
	 * @param Catalog           $catalog  Services, locations, packages and options.
	 * @param SiteProfile       $site     Name, addresses and languages of the site.
	 * @param BookingRepository $bookings The requests.
	 * @param Outbox            $outbox   E-mails of the plugin.
	 */
	public function __construct(
		private readonly Settings $settings,
		private readonly BookingSummary $summary,
		private readonly BookingIcs $ics,
		private readonly FormTexts $texts,
		private readonly Catalog $catalog,
		private readonly SiteProfile $site,
		private readonly BookingRepository $bookings,
		private readonly Outbox $outbox
	) {
	}

	/**
	 * A notice to the team and a receipt to the client.
	 *
	 * @param int $id Request id.
	 */
	public function new_request( int $id ): void {
		$this->to_team( $id );
		$this->to_client( $id, 'ack' );
	}

	/**
	 * Writes to the client about a new status.
	 *
	 * @param int           $id     Request id.
	 * @param BookingStatus $status New status.
	 */
	public function status_changed( int $id, BookingStatus $status ): ?bool {
		if ( ! is_email( (string) get_post_meta( $id, '_bkb_email', true ) ) ) {
			return null;
		}
		return $this->to_client( $id, $status->value );
	}

	/**
	 * Tells the team about a new request.
	 *
	 * @param int $id Request id.
	 */
	public function to_team( int $id ): bool {
		$b    = $this->bookings->get( (int) $id );
		$tz   = wp_timezone();
		$body = __( 'New request', 'shootbook' ) . "\n\n"
			. $this->summary->text( $b, $this->site->admin_language(), true ) . "\n\n"
			. ( $b['msg'] ? __( 'Message:', 'shootbook' ) . "\n" . $b['msg'] . "\n\n" : '' )
			. __( 'Confirm or decline:', 'shootbook' ) . ' ' . admin_url( 'post.php?post=' . $id . '&action=edit' ) . "\n"
			. __( 'Add to Google Calendar:', 'shootbook' ) . ' ' . $this->summary->team_link( $b ) . "\n\n"
			. __( 'The time is shown as busy on the site until the request is declined.', 'shootbook' ) . "\n";
		$svc  = $b['service'] ? $this->catalog->service_label( $b['service'], $this->site->admin_language() ) . ', ' : '';
		return $this->outbox->send(
			$this->site->notify_emails(),
			__( 'New request:', 'shootbook' ) . ' ' . $svc . wp_date( 'j.m H:i', (int) $b['start'], $tz ) . ' — ' . $b['name'],
			$body,
			array( 'Reply-To: ' . $b['name'] . ' <' . $b['email'] . '>' )
		);
	}

	/**
	 * Writes to the client.
	 *
	 * @param int    $id   Request id.
	 * @param string $type ack, confirmed, declined or reminder.
	 */
	public function to_client( int $id, string $type ): bool {
		$b    = $this->bookings->get( (int) $id );
		$lang = in_array( $b['ui'], $this->site->languages(), true ) ? $b['ui'] : $this->site->languages()[0];
		$t    = $this->texts->in( $lang );
		$loc  = $this->catalog->location( $b['location'] );
		$vars = array(
			'name'      => $b['name'],
			'summary'   => $this->summary->text( $b, $lang ),
			'where'     => ! empty( $loc['address'] ) ? FormTexts::fill( $t['m_where'], array( 'address' => $loc['address'] ) ) : '',
			'calendar'  => FormTexts::fill( $t['m_gcal'], array( 'url' => $this->summary->client_link( $b, $lang ) ) ),
			'book_url'  => $b['page'] ? $b['page'] : home_url( '/' ),
			'site'      => $this->site->name(),
			'signature' => '' !== trim( (string) $this->settings->get( 'signature' ) ) ? (string) $this->settings->get( 'signature' ) : $this->site->name(),
		);
		$map  = array(
			'ack'       => 'm_ack',
			'confirmed' => 'm_conf',
			'declined'  => 'm_decl',
			'reminder'  => 'm_rem',
		);
		$k    = $map[ $type ] ?? 'm_ack';
		$subj = FormTexts::fill( $t[ $k . '_subj' ], $vars );
		$body = FormTexts::fill( $t[ $k ], $vars );
		$file = $this->ics->client_file( $id, $type, $lang );
		$ok   = $this->outbox->send( $b['email'], $subj, $body, array( 'Reply-To: ' . $this->site->name() . ' <' . $this->site->reply_to() . '>' ), $file ? array( $file ) : array() );
		BookingIcs::remove_file( $file );
		return $ok;
	}
}
