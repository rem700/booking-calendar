<?php
/**
 * Clients made from requests.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Crm;

use Shootbook\Booking\BookingRepository;
use Shootbook\Core\Clock;
use Shootbook\Core\EmailCheck;
use Shootbook\Core\Hooks;
use Shootbook\Core\Settings;

/**
 * Keeps the client list in step with the requests: finds or makes the client of each
 * request, notes answers and new times in the history and moves the client's stage.
 */
final class CrmJournal {

	/**
	 * Sets up the journal.
	 *
	 * @param ClientRepository  $clients  Clients and their history.
	 * @param BookingRepository $bookings Requests.
	 * @param CrmTexts          $texts    Texts of the history.
	 * @param Settings          $settings Settings (crm.source).
	 * @param Hooks             $hooks    bkb_crm_event_added.
	 * @param Clock             $clock    Current time.
	 * @param EmailCheck        $emails   Whether an e-mail address is valid.
	 */
	public function __construct(
		private readonly ClientRepository $clients,
		private readonly BookingRepository $bookings,
		private readonly CrmTexts $texts,
		private readonly Settings $settings,
		private readonly Hooks $hooks,
		private readonly Clock $clock,
		private readonly EmailCheck $emails
	) {
	}

	/**
	 * Current time as the tables keep it.
	 */
	public function now(): string {
		return gmdate( 'Y-m-d H:i:s', $this->clock->now() );
	}

	/**
	 * Adds an event to a client's history and runs bkb_crm_event_added.
	 *
	 * @param int                  $client_id Client id.
	 * @param string               $type      request, status, stage, note, task, message, ig_in or ig_out.
	 * @param string               $body      Text.
	 * @param array<string, mixed> $extra     More columns: booking_id, source, created, due, done.
	 */
	public function add_event( int $client_id, string $type, string $body, array $extra = array() ): int {
		$row = array_merge(
			array(
				'client_id'  => $client_id,
				'booking_id' => 0,
				'type'       => $type,
				'body'       => $body,
				'source'     => '',
				'created'    => $this->now(),
			),
			$extra
		);
		$id  = $this->clients->add_event( $row );
		$this->hooks->action( 'bkb_crm_event_added', $id, $row );
		return $id;
	}

	/**
	 * Changes the stage and notes it in the history when it is a new one.
	 *
	 * @param int    $client_id  Client id.
	 * @param string $stage      Stage value.
	 * @param string $reason     Why the client was lost.
	 * @param int    $booking_id Request it is about.
	 */
	public function set_stage( int $client_id, string $stage, string $reason = '', int $booking_id = 0 ): void {
		$c  = $this->clients->find( $client_id );
		$to = Stage::tryFrom( $stage );
		if ( ! $c || ! $to ) {
			return;
		}
		$data = array( 'stage' => $to->value );
		if ( Stage::Lost === $to ) {
			$data['lost_reason'] = $reason;
		}
		$this->clients->update( $client_id, $data );
		if ( $c['stage'] !== $to->value ) {
			$this->add_event( $client_id, 'stage', $this->texts->stage( $to ) . ( '' !== $reason ? ': ' . $reason : '' ), array( 'booking_id' => $booking_id ) );
		}
	}

	/**
	 * Finds or makes the client of a request and adds the request to the history.
	 *
	 * @param int  $id       Request id.
	 * @param bool $backfill Whether this is an older request: its own date and a stage from its status.
	 * @return int Client id, or 0 when the request has no valid e-mail address.
	 */
	public function from_booking( int $id, bool $backfill = false ): int {
		$b     = $this->bookings->get( $id );
		$email = strtolower( trim( (string) $b['email'] ) );
		if ( ! $this->emails->valid( $email ) ) {
			return 0;
		}
		$created = $backfill ? $this->bookings->created( $id ) : null;
		$when    = null !== $created ? $created : $this->now();
		$src     = $this->bookings->source( $id );
		$label   = $src ? ( VisitSource::label( $src ) ?? $this->texts->text( 'direct_visit' ) ) : ( ! $backfill && ! empty( ( (array) $this->settings->get( 'crm' ) )['source'] ) ? $this->texts->text( 'direct_visit' ) : '' );
		$c       = $this->clients->find_by_email( $email );
		$lang    = $b['slang'] ? $b['slang'] : $b['ui'];
		$stage   = $backfill ? Stage::from_old_request( (string) $b['status'], (int) $b['end'] < $this->clock->now() ) : Stage::New;
		$lost    = Stage::Lost === $stage ? $this->texts->text( 'declined' ) : '';
		if ( ! $c ) {
			$cid = $this->clients->insert(
				array(
					'email'        => $email,
					'name'         => (string) $b['name'],
					'phone'        => (string) $b['phone'],
					'lang'         => (string) $lang,
					'source'       => $label,
					'stage'        => $stage->value,
					'lost_reason'  => $lost,
					'notes'        => '',
					'created'      => $when,
					'last_contact' => $when,
				)
			);
		} else {
			$cid  = (int) $c['id'];
			$data = array(
				'name'         => (string) $b['name'],
				'last_contact' => $when,
				'stage'        => $stage->value,
				'lost_reason'  => $lost,
			);
			if ( $b['phone'] ) {
				$data['phone'] = (string) $b['phone'];
			}
			if ( $lang ) {
				$data['lang'] = (string) $lang;
			}
			if ( '' === $c['source'] && '' !== $label ) {
				$data['source'] = $label;
			}
			$this->clients->update( $cid, $data );
		}
		if ( ! $cid ) {
			return 0;
		}
		$this->bookings->set_client( $id, $cid );
		$this->add_event(
			$cid,
			'request',
			$this->texts->request( $b ),
			array(
				'booking_id' => $id,
				'source'     => $label,
				'created'    => $when,
			)
		);
		return $cid;
	}

	/**
	 * Notes a confirmed or declined request and moves the client's stage.
	 *
	 * @param int    $id     Request id.
	 * @param string $status confirmed or declined.
	 */
	public function status_changed( int $id, string $status ): void {
		$cid = $this->bookings->client( $id );
		if ( ! $cid ) {
			$cid = $this->from_booking( $id );
		}
		if ( ! $cid ) {
			return;
		}
		$b    = $this->bookings->get( $id );
		$ok   = 'confirmed' === $status;
		$mail = $this->emails->valid( (string) $b['email'] ) ? $this->texts->text( 'client_mailed' ) : '';
		$this->add_event( $cid, 'status', $this->texts->text( $ok ? 'confirmed_event' : 'declined_event' ) . $mail, array( 'booking_id' => $id ) );
		$this->set_stage( $cid, $ok ? Stage::Confirmed->value : Stage::Lost->value, $ok ? '' : $this->texts->text( 'declined' ), $id );
		$this->clients->update( $cid, array( 'last_contact' => $this->now() ) );
	}

	/**
	 * Notes a new time in the history.
	 *
	 * @param int    $id   Request id.
	 * @param string $note What changed.
	 */
	public function moved( int $id, string $note ): void {
		$cid = $this->bookings->client( $id );
		if ( $cid ) {
			$this->add_event( $cid, 'status', $note, array( 'booking_id' => $id ) );
		}
	}
}
