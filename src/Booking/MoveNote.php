<?php
/**
 * Port: the note about a moved booking.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Booking;

/**
 * Words the line about a moved booking for the client's history.
 */
interface MoveNote {

	/**
	 * The line.
	 *
	 * @param int $from Old start, Unix time.
	 * @param int $to   New start, Unix time.
	 */
	public function text( int $from, int $to ): string;
}
