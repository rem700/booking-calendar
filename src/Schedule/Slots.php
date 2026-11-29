<?php
/**
 * Free times of the site.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Schedule;

use Shootbook\Core\Clock;
use Shootbook\Core\Settings;

/**
 * Free start times and free intervals with the site's settings, busy time and clock.
 */
final class Slots {

	/**
	 * Sets up the service.
	 *
	 * @param Settings  $settings Settings of the site.
	 * @param BusyTimes $busy     What is taken.
	 * @param Clock     $clock    Time and time zone.
	 */
	public function __construct(
		private readonly Settings $settings,
		private readonly BusyTimes $busy,
		private readonly Clock $clock
	) {
	}

	/**
	 * The schedule part of the settings.
	 */
	public function schedule(): Schedule {
		return Schedule::from_array( (array) $this->settings->get( 'schedule' ) );
	}

	/**
	 * A location of the settings, or null.
	 *
	 * @param string $id Location id.
	 */
	public function location( string $id ): ?Location {
		$l = $this->settings->location( $id );
		return $l ? Location::from_array( $l ) : null;
	}

	/**
	 * Free start times for a month: array( 'Y-m-d' => array( 'H:i', … ) ).
	 *
	 * @param string $month    Month as Y-m.
	 * @param float  $hours    Session length.
	 * @param string $location Location id, or ''.
	 * @return array<string, list<string>>
	 */
	public function month( string $month, float $hours, string $location = '' ): array {
		$finder = new SlotFinder( $this->schedule(), $this->clock->timezone() );
		return $finder->month(
			$month,
			$hours,
			$this->location( $location ),
			fn ( int $from, int $to ) => self::intervals( $this->busy->between( $from, $to ) ),
			$this->clock->now()
		);
	}

	/**
	 * Whether [start, end) can take one more booking in a location.
	 *
	 * @param int                                  $start    Start, Unix time.
	 * @param int                                  $end      End, Unix time.
	 * @param array<int, array<int|string, mixed>> $busy    Busy intervals in the filter's array form.
	 * @param string                               $location Location id, or ''.
	 */
	public function is_free( int $start, int $end, array $busy, string $location = '' ): bool {
		$own = '' !== $location && $this->schedule()->parallel ? $this->location( $location ) : null;
		return Availability::is_free( $start, $end, self::intervals( $busy ), $own );
	}

	/**
	 * Busy intervals in the filter's array form as objects.
	 *
	 * @param array<int, array<int|string, mixed>> $busy Busy intervals.
	 * @return list<Interval>
	 */
	public static function intervals( array $busy ): array {
		return array_values( array_map( array( Interval::class, 'from_array' ), $busy ) );
	}
}
