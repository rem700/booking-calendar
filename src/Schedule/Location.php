<?php
/**
 * Location for booking.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Schedule;

/**
 * A hall or place with its own capacity and, if set, its own working hours.
 */
final class Location {

	/**
	 * Makes a location.
	 *
	 * @param string                   $id       Id from the settings.
	 * @param int                      $capacity Bookings it can take at the same time, at least 1.
	 * @param array<int|string, mixed> $days     Own working hours by ISO weekday, like the schedule's.
	 */
	public function __construct(
		public readonly string $id,
		public readonly int $capacity = 1,
		public readonly array $days = array()
	) {
	}

	/**
	 * From a location in the settings.
	 *
	 * @param array<string, mixed> $loc One item of the locations setting.
	 */
	public static function from_array( array $loc ): self {
		return new self( (string) ( $loc['id'] ?? '' ), max( 1, (int) ( $loc['capacity'] ?? 1 ) ), (array) ( $loc['days'] ?? array() ) );
	}
}
