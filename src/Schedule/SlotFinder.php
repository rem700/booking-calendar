<?php
/**
 * Free start times.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Schedule;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Works out the free start times of a month from the schedule and what is taken.
 */
final class SlotFinder {

	/**
	 * Sets up the finder.
	 *
	 * @param Schedule     $schedule Working hours and limits.
	 * @param DateTimeZone $timezone Time zone of the site.
	 */
	public function __construct(
		private readonly Schedule $schedule,
		private readonly DateTimeZone $timezone
	) {
	}

	/**
	 * Free start times for a month.
	 *
	 * @param string                             $month    Month as Y-m.
	 * @param float                              $hours    Session length.
	 * @param Location|null                      $location The location chosen in the form, if any.
	 * @param callable(int, int): list<Interval> $busy     What is taken between two Unix times; asked only when the month can be booked.
	 * @param int                                $now      Current Unix time.
	 * @return array<string, list<string>> Start times as H:i by day as Y-m-d.
	 */
	public function month( string $month, float $hours, ?Location $location, callable $busy, int $now ): array {
		$first = DateTimeImmutable::createFromFormat( '!Y-m-d', $month . '-01', $this->timezone );
		if ( ! $first ) {
			return array();
		}
		$last  = $first->modify( 'last day of this month' )->setTime( 23, 59, 59 );
		$today = ( new DateTimeImmutable( '@' . $now ) )->setTimezone( $this->timezone )->setTime( 0, 0 );
		$min   = $today->modify( '+' . $this->schedule->lead_days . ' days' );
		$max   = $today->modify( '+' . $this->schedule->horizon_days . ' days' )->setTime( 23, 59, 59 );
		if ( $last < $min || $first > $max ) {
			return array();
		}
		$length   = $this->schedule->block_seconds( $hours );
		$step     = $this->schedule->step_seconds();
		$taken    = $busy( $first->getTimestamp(), $last->getTimestamp() + 1 );
		$separate = $this->schedule->parallel ? $location : null;
		$out      = array();
		for ( $d = $first; $d <= $last; $d = $d->modify( '+1 day' ) ) {
			if ( $d < $min || $d > $max ) {
				continue;
			}
			$h = $this->schedule->hours( (int) $d->format( 'N' ), $location );
			if ( ! $h ) {
				continue;
			}
			$open  = self::at( $d, $h[0] );
			$close = self::at( $d, $h[1] );
			$times = array();
			for ( $t = $open; $t + $length <= $close; $t += $step ) {
				if ( $t > $now && Availability::is_free( $t, $t + $length, $taken, $separate ) ) {
					$times[] = ( new DateTimeImmutable( '@' . $t ) )->setTimezone( $this->timezone )->format( 'H:i' );
				}
			}
			if ( $times ) {
				$out[ $d->format( 'Y-m-d' ) ] = $times;
			}
		}
		return $out;
	}

	/**
	 * Unix time of a clock time on a day, like 10.5 for 10:30.
	 *
	 * @param DateTimeImmutable $day   The day, in the site's time zone.
	 * @param float             $hours Hours since midnight.
	 */
	public static function at( DateTimeImmutable $day, float $hours ): int {
		$m = (int) round( $hours * 60 );
		return $day->setTime( intdiv( $m, 60 ), $m % 60 )->getTimestamp();
	}
}
