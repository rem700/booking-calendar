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
	}

	/**
	 * Forgets the event of a booking.
	 *
	 * @param int $id Booking ID.
	 */
	public function forget( int $id ): void {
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
}
