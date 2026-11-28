<?php
/**
 * Busy time of the site.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Schedule\BusyTimes;

/**
 * Requests, iCal feeds, Google Calendar and the bkb_busy filter, through bkb_busy().
 */
final class SiteBusyTimes implements BusyTimes {

	/**
	 * Busy intervals between two Unix times.
	 *
	 * @param int $from Start.
	 * @param int $to   End.
	 * @return array<int, array<int|string, mixed>>
	 */
	public function between( int $from, int $to ): array {
		return array_values( (array) bkb_busy( $from, $to ) );
	}
}
