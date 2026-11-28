<?php
/**
 * Bookings of the site as Google events.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Calendar\Google\EventSource;

/**
 * Uses bkb_gcal_wants() and bkb_gcal_event_body(), so the bkb_gcal_event filter still works.
 */
final class SiteEventSource implements EventSource {

	/**
	 * Whether the booking should be in Google now.
	 *
	 * @param int $id Booking ID.
	 */
	public function wants( int $id ): bool {
		return bkb_gcal_wants( $id );
	}

	/**
	 * The event of the booking, after the bkb_gcal_event filter.
	 *
	 * @param int $id Booking ID.
	 * @return array<string, mixed>
	 */
	public function body( int $id ): array {
		return (array) bkb_gcal_event_body( $id );
	}
}
