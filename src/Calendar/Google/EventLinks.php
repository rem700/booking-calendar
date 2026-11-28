<?php
/**
 * Port: links between bookings and Google events.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Calendar\Google;

/**
 * Which Google event belongs to a booking, and whether a change still has to be sent.
 */
interface EventLinks {

	/**
	 * Event ID and calendar of a booking; empty strings when it has no event.
	 *
	 * @param int $id Booking ID.
	 * @return array{0: string, 1: string}
	 */
	public function get( int $id ): array;

	/**
	 * Remembers the event of a booking.
	 *
	 * @param int    $id       Booking ID.
	 * @param string $event    Event ID.
	 * @param string $calendar Calendar ID.
	 * @param string $uid      iCal UID of the event.
	 */
	public function save( int $id, string $event, string $calendar, string $uid ): void;

	/**
	 * Forgets the event of a booking.
	 *
	 * @param int $id Booking ID.
	 */
	public function forget( int $id ): void;

	/**
	 * Marks a booking to be sent again later.
	 *
	 * @param int    $id      Booking ID.
	 * @param string $message Why it did not work.
	 */
	public function failed( int $id, string $message ): void;

	/**
	 * Marks a booking as sent.
	 *
	 * @param int $id Booking ID.
	 */
	public function sent( int $id ): void;
}
