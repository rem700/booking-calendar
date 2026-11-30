<?php
/**
 * Port: bookings as Google events.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Calendar\Google;

/**
 * Whether a booking belongs in Google, and how its event looks.
 */
interface EventSource {

	/**
	 * Whether the booking should be in Google now.
	 *
	 * @param int $id Booking ID.
	 */
	public function wants( int $id ): bool;

	/**
	 * The event of the booking for the Calendar API.
	 *
	 * @param int $id Booking ID.
	 * @return array<string, mixed>
	 */
	public function body( int $id ): array;
}
