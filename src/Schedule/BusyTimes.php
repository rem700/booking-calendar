<?php
/**
 * Source of busy time.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Schedule;

/**
 * Everything that takes time: requests, calendar events, intervals from the bkb_busy filter.
 */
interface BusyTimes {

	/**
	 * Busy intervals between two Unix times, in the array form of the bkb_busy filter:
	 * array( start, end, 'loc' => id ) for a request, array( start, end ) for the rest.
	 *
	 * @param int $from Start.
	 * @param int $to   End.
	 * @return array<int, array<int|string, mixed>>
	 */
	public function between( int $from, int $to ): array;
}
