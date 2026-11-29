<?php
/**
 * Whether a time can be booked.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Schedule;

/**
 * Checks a time against what is already taken.
 */
final class Availability {

	/**
	 * Whether [start, end) can take one more booking.
	 *
	 * Intervals without a location block every location. Requests block every location too,
	 * unless locations are booked separately ($location given): then only requests in that
	 * location count, up to its capacity.
	 *
	 * @param int            $start    Start, Unix time.
	 * @param int            $end      End, Unix time, not included.
	 * @param list<Interval> $busy    What is taken.
	 * @param Location|null  $location The location when locations are booked separately, otherwise null.
	 */
	public static function is_free( int $start, int $end, array $busy, ?Location $location = null ): bool {
		$in = array();
		foreach ( $busy as $b ) {
			if ( ! $b->overlaps( $start, $end ) ) {
				continue;
			}
			if ( ! $location || ! $b->has_location() ) {
				return false;
			}
			if ( $b->location === $location->id ) {
				$in[] = new Interval( max( $start, $b->start ), min( $end, $b->end ) );
			}
		}
		return self::max_overlap( $in ) < ( $location ? $location->capacity : 1 );
	}

	/**
	 * The largest number of intervals that overlap at one moment. Touching ends do not overlap.
	 *
	 * @param list<Interval> $intervals Intervals.
	 */
	public static function max_overlap( array $intervals ): int {
		$points = array();
		foreach ( $intervals as $i ) {
			$points[] = array( $i->start, 1 );
			$points[] = array( $i->end, -1 );
		}
		usort( $points, static fn ( array $a, array $b ) => $a[0] === $b[0] ? $a[1] <=> $b[1] : $a[0] <=> $b[0] );
		$n   = 0;
		$max = 0;
		foreach ( $points as $p ) {
			$n  += $p[1];
			$max = max( $max, $n );
		}
		return $max;
	}
}
