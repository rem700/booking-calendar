<?php
/**
 * Schedule settings.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Schedule;

/**
 * Working hours, session lengths and the limits of booking, from the schedule part of the settings.
 */
final class Schedule {

	/**
	 * Makes a schedule.
	 *
	 * @param array<int|string, mixed> $days         Working hours by ISO weekday (1 = Mon … 7 = Sun): array( open, close ) in hours, or null.
	 * @param int                      $step         Minutes between start times.
	 * @param int                      $lead_days    Days from today before the first bookable day.
	 * @param int                      $horizon_days Days from today after which nothing can be booked.
	 * @param int                      $prep_minutes Time to prepare after each session.
	 * @param list<mixed>              $durations    Session lengths offered, in hours.
	 * @param bool                     $parallel     Whether locations are booked separately.
	 */
	public function __construct(
		public readonly array $days = array(),
		public readonly int $step = 60,
		public readonly int $lead_days = 1,
		public readonly int $horizon_days = 90,
		public readonly int $prep_minutes = 0,
		public readonly array $durations = array( 1 ),
		public readonly bool $parallel = false
	) {
	}

	/**
	 * From the schedule part of the settings.
	 *
	 * @param array<string, mixed> $s The schedule setting.
	 */
	public static function from_array( array $s ): self {
		return new self(
			(array) ( $s['days'] ?? array() ),
			(int) ( $s['step'] ?? 60 ),
			(int) ( $s['lead_days'] ?? 1 ),
			(int) ( $s['horizon_days'] ?? 90 ),
			(int) ( $s['prep'] ?? 0 ),
			array_values( (array) ( $s['durations'] ?? array( 1 ) ) ),
			! empty( $s['parallel'] )
		);
	}

	/**
	 * Durations offered, in hours; one hour when none is valid.
	 *
	 * @return non-empty-list<float>
	 */
	public function durations(): array {
		$d = array_values( array_filter( array_map( 'floatval', $this->durations ), static fn ( float $x ) => $x > 0 && $x <= 24 ) );
		return $d ? $d : array( 1.0 );
	}

	/**
	 * The offered duration that matches, or null.
	 *
	 * @param mixed $hours Hours asked for.
	 */
	public function valid_duration( mixed $hours ): ?float {
		$h = (float) $hours;
		foreach ( $this->durations() as $d ) {
			if ( abs( $d - $h ) < 0.01 ) {
				return $d;
			}
		}
		return null;
	}

	/**
	 * Total blocked time in seconds: the duration plus preparation.
	 *
	 * @param float $hours Session length.
	 */
	public function block_seconds( float $hours ): int {
		return (int) round( $hours * 3600 ) + 60 * max( 0, $this->prep_minutes );
	}

	/**
	 * Seconds between start times, at least 15 minutes.
	 */
	public function step_seconds(): int {
		return max( 15, $this->step ) * 60;
	}

	/**
	 * Working hours for a weekday, where the location's own hours win.
	 *
	 * @param int           $weekday  ISO weekday, 1 = Mon … 7 = Sun.
	 * @param Location|null $location The location, if any.
	 * @return array{0: float, 1: float}|null Open and close in hours, or null when closed.
	 */
	public function hours( int $weekday, ?Location $location = null ): ?array {
		$key = (string) $weekday;
		$h   = $this->days[ $key ] ?? null;
		if ( $location && $location->days && array_key_exists( $key, $location->days ) ) {
			$h = $location->days[ $key ];
		}
		if ( ! is_array( $h ) || count( $h ) < 2 || (float) $h[1] <= (float) $h[0] ) {
			return null;
		}
		return array( (float) $h[0], (float) $h[1] );
	}
}
