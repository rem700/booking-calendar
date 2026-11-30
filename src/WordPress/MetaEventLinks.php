<?php
/**
 * Google events of bookings in post meta.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Calendar\Google\EventLinks;

/**
 * The event, its calendar and UID, and the "send again" mark, as meta of the request.
 */
final class MetaEventLinks implements EventLinks {

	/** Option with the UIDs of events the site made: UID => when it was last seen. */
	public const UIDS = 'bkb_gcal_uids';

	/** How many UIDs are kept: far more than the requests of a few months. */
	private const KEEP = 3000;

	/**
	 * Event ID and calendar of a booking.
	 *
	 * @param int $id Booking ID.
	 */
	public function get( int $id ): array {
		return array( (string) get_post_meta( $id, '_bkb_gcal_id', true ), (string) get_post_meta( $id, '_bkb_gcal_cal', true ) );
	}

	/**
	 * Remembers the event of a booking.
	 *
	 * @param int    $id       Booking ID.
	 * @param string $event    Event ID.
	 * @param string $calendar Calendar ID.
	 * @param string $uid      iCal UID of the event.
	 */
	public function save( int $id, string $event, string $calendar, string $uid ): void {
		update_post_meta( $id, '_bkb_gcal_id', $event );
		update_post_meta( $id, '_bkb_gcal_cal', $calendar );
		update_post_meta( $id, '_bkb_gcal_uid', $uid );
		self::remember( $uid );
	}

	/**
	 * Forgets the event of a booking.
	 *
	 * @param int $id Booking ID.
	 */
	public function forget( int $id ): void {
		self::remember( (string) get_post_meta( $id, '_bkb_gcal_uid', true ) );
		delete_post_meta( $id, '_bkb_gcal_id' );
		delete_post_meta( $id, '_bkb_gcal_cal' );
		delete_post_meta( $id, '_bkb_gcal_uid' );
	}

	/**
	 * Marks a booking to be sent again in the hourly run.
	 *
	 * @param int    $id      Booking ID.
	 * @param string $message Why it did not work.
	 */
	public function failed( int $id, string $message ): void {
		update_post_meta( $id, '_bkb_gcal_dirty', time() );
		update_post_meta( $id, '_bkb_gcal_error', $message );
	}

	/**
	 * Marks a booking as sent.
	 *
	 * @param int $id Booking ID.
	 */
	public function sent( int $id ): void {
		delete_post_meta( $id, '_bkb_gcal_dirty' );
		delete_post_meta( $id, '_bkb_gcal_error' );
	}

	/**
	 * Keeps the UID of an event the site made, also after the event or the request is gone.
	 * Google gives the calendar's iCal address with a delay of up to a day, so a removed
	 * event can still come back through it and must not be taken for busy time.
	 *
	 * @param string $uid iCal UID of the event.
	 */
	public static function remember( string $uid ): void {
		if ( '' === $uid ) {
			return;
		}
		$uids = (array) get_option( self::UIDS, array() );
		unset( $uids[ $uid ] );
		$uids[ $uid ] = time();
		update_option( self::UIDS, array_slice( $uids, -self::KEEP, null, true ), false );
	}

	/**
	 * Whether the site made the event with this UID, now or before.
	 *
	 * @param string $uid iCal UID of the event.
	 */
	public static function known( string $uid ): bool {
		return '' !== $uid && isset( ( (array) get_option( self::UIDS, array() ) )[ $uid ] );
	}
}
