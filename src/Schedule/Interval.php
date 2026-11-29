<?php
/**
 * Busy interval.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Schedule;

/**
 * A stretch of time [start, end) that is taken.
 *
 * An interval with a location is a request in that location. One without a location
 * (a calendar event, an interval from the bkb_busy filter, a request with no location)
 * takes the time in every location.
 */
final class Interval {

	/**
	 * Makes an interval.
	 *
	 * @param int    $start    Start, Unix time.
	 * @param int    $end      End, Unix time, not included.
	 * @param string $location Id of the location of a request, or '' for every location.
	 */
	public function __construct(
		public readonly int $start,
		public readonly int $end,
		public readonly string $location = ''
	) {
	}

	/**
	 * From the array form used by the bkb_busy filter: array( start, end, 'loc' => id ).
	 *
	 * @param array<int|string, mixed> $busy One busy interval.
	 */
	public static function from_array( array $busy ): self {
		return new self( (int) ( $busy[0] ?? 0 ), (int) ( $busy[1] ?? 0 ), (string) ( $busy['loc'] ?? '' ) );
	}

	/**
	 * Whether this interval and [start, end) share some time.
	 *
	 * @param int $start Start, Unix time.
	 * @param int $end   End, Unix time, not included.
	 */
	public function overlaps( int $start, int $end ): bool {
		return $start < $this->end && $end > $this->start;
	}

	/**
	 * Whether this is a request in a location rather than time taken everywhere.
	 */
	public function has_location(): bool {
		return '' !== $this->location;
	}
}
