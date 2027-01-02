<?php
/**
 * Busy time of the site.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Booking\BookingRepository;
use Shootbook\Core\Hooks;
use Shootbook\Schedule\BusyTimes;
use Shootbook\WordPress\Booking\BookingIcs;

/**
 * Confirmed requests, iCal feeds and what the bkb_busy filter adds, such as Google Calendar.
 */
final class SiteBusyTimes implements BusyTimes {

	/**
	 * Sets up the service.
	 *
	 * @param IcsFeeds          $feeds    Calendars of the site owner.
	 * @param BookingIcs        $ics      Bookings as iCal events.
	 * @param BookingRepository $bookings The requests.
	 * @param Hooks             $hooks    The public hooks.
	 */
	public function __construct(
		private readonly IcsFeeds $feeds,
		private readonly BookingIcs $ics,
		private readonly BookingRepository $bookings,
		private readonly Hooks $hooks
	) {
	}

	/**
	 * Busy intervals between two Unix times.
	 *
	 * @param int $from Start, Unix time.
	 * @param int $to   End, Unix time.
	 * @return array<int, array<int|string, mixed>>
	 */
	public function between( int $from, int $to ): array {
		$busy = array();
		foreach ( $this->feeds->urls() as $url ) {
			if ( $this->hooks->filter( 'bkb_skip_ics', false, $url ) ) {
				continue;
			}
			$busy = array_merge( $busy, IcsFeeds::busy( $this->feeds->fetch( $url ), $from, $to ) );
		}
		// The site's own bookings may come back through a calendar that shows them: they are counted as requests below.
		$busy = array_values( array_filter( $busy, fn( $b ) => ! $this->ics->is_own( (string) ( $b['uid'] ?? '' ) ) ) );
		return array_values( (array) $this->hooks->filter( 'bkb_busy', array_merge( $busy, $this->bookings->busy_between( $from, $to ) ), $from, $to ) );
	}
}
