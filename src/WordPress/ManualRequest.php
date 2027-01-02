<?php
/**
 * A request added by hand.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Booking\BookingRepository;
use Shootbook\Catalog\Catalog;
use Shootbook\Crm\ClientRepository;
use Shootbook\Crm\CrmJournal;
use Shootbook\Crm\InstagramHandle;
use Shootbook\Crm\StageLabels;
use Shootbook\Schedule\Slots;
use Shootbook\WordPress\Admin\CrmMarkup;
use Shootbook\WordPress\Booking\BookingSummary;

/**
 * A request that did not come through the site: from Instagram, by phone, in person.
 * The client is the one it was added from, the one with the same Instagram or e-mail, or a new one.
 * With a date it also goes to the list of requests and can hold the time in the calendar.
 * No e-mails are sent to the client.
 */
final class ManualRequest {

	/**
	 * Sets up the service.
	 *
	 * @param ClientRepository  $clients Clients and their history.
	 * @param CrmMarkup         $markup Parts of the client pages.
	 * @param StageLabels       $stages Names of the stages.
	 * @param Catalog           $catalog Services, locations, packages and options.
	 * @param Slots             $slots Free times.
	 * @param CrmJournal        $journal The history of the clients.
	 * @param SiteProfile       $site Name, languages and addresses of the site.
	 * @param BookingSummary    $summary A request as text.
	 * @param BookingRepository $bookings Requests.
	 */
	public function __construct(
		private readonly ClientRepository $clients,
		private readonly CrmMarkup $markup,
		private readonly StageLabels $stages,
		private readonly Catalog $catalog,
		private readonly Slots $slots,
		private readonly CrmJournal $journal,
		private readonly SiteProfile $site,
		private readonly BookingSummary $summary,
		private readonly BookingRepository $bookings
	) {
	}

	/**
	 * Saves the request from the posted form.
	 *
	 * @param array<string, mixed> $p The form, unslashed.
	 * @return array{0: int, 1: string} The client, and '' or what to fix: contact or date.
	 */
	public function add( array $p ): array {
		$cid   = (int) ( $p['client'] ?? 0 );
		$name  = sanitize_text_field( (string) ( $p['name'] ?? '' ) );
		$ig    = InstagramHandle::normalize( (string) ( $p['instagram'] ?? '' ) );
		$email = strtolower( sanitize_email( (string) ( $p['email'] ?? '' ) ) );
		$phone = sanitize_text_field( (string) ( $p['phone'] ?? '' ) );
		$src   = in_array( $p['source'] ?? '', $this->markup->manual_sources(), true ) ? $p['source'] : __( 'Other', 'shootbook' );
		$lang  = sanitize_key( (string) ( $p['lang'] ?? '' ) );
		$stage = isset( $this->stages->all()[ $p['stage'] ?? '' ] ) ? $p['stage'] : 'new';
		if ( '' === $name || ( '' === $ig && '' === $email && '' === $phone ) ) {
			return array( $cid, 'contact' );
		}
		$svc   = $this->catalog->service( (string) ( $p['service'] ?? '' ) ) ? (string) $p['service'] : '';
		$loc   = $this->catalog->location( (string) ( $p['location'] ?? '' ) ) ? (string) $p['location'] : '';
		$hours = $this->slots->schedule()->valid_duration( $p['hours'] ?? 0 ) ?? $this->slots->schedule()->durations()[0];
		$pk    = 0 === strpos( (string) ( $p['hours'] ?? '' ), 'p:' ) ? $this->catalog->package( substr( (string) $p['hours'], 2 ) ) : null;
		if ( $pk ) {
			$hours = (float) $pk['hours'];
		}
		$date  = (string) ( $p['date'] ?? '' );
		$time  = (string) ( $p['time'] ?? '' );
		$start = null;
		if ( '' !== $date || '' !== $time ) {
			$start = \DateTime::createFromFormat( 'Y-m-d H:i', $date . ' ' . ( '' !== $time ? substr( $time, 0, 5 ) : '10:00' ), wp_timezone() );
			if ( ! $start || '' === $date ) {
				return array( $cid, 'date' );
			}
		}

		// The client: the one we came from, or the same Instagram / e-mail, or a new one.
		$c = $cid ? $this->clients->find( (int) $cid ) : null;
		if ( ! $c && $ig ) {
			$c = $this->clients->find_by_instagram( (string) $ig );
		}
		if ( ! $c && $email ) {
			$c = $this->clients->find_by_email( (string) $email );
		}
		$now = $this->journal->now();
		if ( $c ) {
			$cid  = (int) $c['id'];
			$data = array(
				'name'         => $name,
				'last_contact' => $now,
			);
			foreach ( array(
				'instagram' => $ig,
				'email'     => $email,
				'phone'     => $phone,
				'lang'      => $lang,
			) as $k => $val ) {
				if ( '' !== $val ) {
					$data[ $k ] = $val;
				}
			}
			if ( '' === $c['source'] ) {
				$data['source'] = $src;
			}
			$this->clients->update( (int) $cid, (array) $data );
		} else {
			$cid = $this->clients->insert(
				array(
					'email'        => $email,
					'instagram'    => $ig,
					'name'         => $name,
					'phone'        => $phone,
					'lang'         => $lang,
					'source'       => $src,
					'stage'        => 'new',
					'lost_reason'  => '',
					'notes'        => '',
					'created'      => $now,
					'last_contact' => $now,
				)
			);
		}

		// A request with a date also goes to the requests list and can hold the time in the calendar.
		$bid = 0;
		$msg = sanitize_textarea_field( (string) ( $p['msg'] ?? '' ) );
		if ( $start && ! empty( $p['block'] ) ) {
			$status = in_array( $stage, array( 'confirmed', 'prepaid', 'done', 'photos', 'review' ), true ) ? 'confirmed' : ( 'lost' === $stage ? 'declined' : 'pending' );
			$bid    = wp_insert_post(
				array(
					'post_type'   => 'bk_booking',
					'post_status' => 'publish',
					'post_title'  => trim( sprintf( '%s — %s — %s (%s)', $start->format( 'Y-m-d H:i' ), $svc ? $this->catalog->service_label( $svc, 'en' ) : $this->site->name(), $name, $src ) ),
				)
			);
			if ( $bid && ! is_wp_error( $bid ) ) {
				$meta = array(
					'date'     => $start->format( 'Y-m-d' ),
					'time'     => $start->format( 'H:i' ),
					'service'  => $svc,
					'location' => $loc,
					'hours'    => $hours,
					'pack'     => $pk ? (string) $pk['id'] : '',
					'opts'     => array(),
					'price'    => sanitize_text_field( (string) ( $p['price'] ?? '' ) ),
					'name'     => $name,
					'email'    => $email,
					'phone'    => trim( ( $ig ? '@' . $ig . ' ' : '' ) . $phone ),
					'details'  => '',
					'slang'    => $lang,
					'msg'      => $msg,
					'ui'       => in_array( $lang, $this->site->languages(), true ) ? $lang : $this->site->languages()[0],
					'page'     => '',
					'start'    => $start->getTimestamp(),
					'end'      => $start->getTimestamp() + $this->slots->schedule()->block_seconds( (float) $hours ),
					'status'   => $status,
					'manual'   => $src,
					'client'   => $cid,
				);
				foreach ( $meta as $k => $val ) {
					update_post_meta( $bid, '_bkb_' . $k, $val );
				}
			} else {
				$bid = 0;
			}
		}
		if ( $bid ) {
			$body = $this->summary->text( (array) $this->bookings->get( (int) $bid ), (string) $this->site->admin_language(), (bool) false );
		} else {
			$lines = array();
			if ( $start ) {
				/* translators: %s: date and time */
				$lines[] = sprintf( __( 'Date: %s (the time is not held in the calendar)', 'shootbook' ), $start->format( 'd.m.Y H:i' ) );
			}
			if ( $svc ) {
				$lines[] = __( 'Service:', 'shootbook' ) . ' ' . $this->catalog->service_label( $svc, (string) $this->site->admin_language() );
			}
			if ( $loc && ( $start || $svc ) ) {
				$lines[] = __( 'Location:', 'shootbook' ) . ' ' . $this->catalog->location_label( $loc, (string) $this->site->admin_language() );
			}
			if ( $pk ) {
				$lines[] = __( 'Package:', 'shootbook' ) . ' ' . $this->catalog->package_label( $pk['id'], (string) $this->site->admin_language() );
			}
			if ( $start || $svc ) {
				/* translators: %s: number of hours */
				$lines[] = sprintf( __( 'Duration: %s h', 'shootbook' ), $hours );
			}
			if ( '' !== (string) ( $p['price'] ?? '' ) ) {
				$lines[] = __( 'Price:', 'shootbook' ) . ' ' . sanitize_text_field( (string) $p['price'] );
			}
			$body = implode( "\n", $lines );
		}
		$body = trim( $body . ( $msg ? "\n\n" . $msg : '' ) );
		$body = '' === $body ? __( 'Request without details', 'shootbook' ) : $body;
		$this->journal->add_event(
			(int) $cid,
			'request',
			(string) $body,
			array(
				'booking_id' => (int) $bid,
				'source'     => $src,
			)
		);
		$this->journal->set_stage( (int) $cid, (string) $stage );
		$task = sanitize_text_field( (string) ( $p['task'] ?? '' ) );
		if ( '' !== $task ) {
			$extra = array();
			$due   = (string) ( $p['task_due'] ?? '' );
			$day   = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $due ) ? \DateTime::createFromFormat( '!Y-m-d', $due, wp_timezone() ) : false;
			if ( $day ) {
				$extra['due'] = gmdate( 'Y-m-d H:i:s', $day->setTime( 9, 0 )->getTimestamp() );
			}
			$this->journal->add_event( (int) $cid, 'task', (string) $task, (array) $extra );
		}
		return array( $cid, '' );
	}
}
