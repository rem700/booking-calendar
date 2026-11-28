<?php
/**
 * Moving a request to another time.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Booking;

use Closure;
use DateTimeImmutable;
use Shootbook\Core\Clock;
use Shootbook\Core\Hooks;
use Shootbook\Schedule\BusyTimes;
use Shootbook\Schedule\Slots;

/**
 * Gives a request another start; the length stays.
 */
final class MoveBooking {

	private const DAY = 86400;

	/**
	 * Sets up the use case.
	 *
	 * @param BookingRepository $bookings Storage of requests.
	 * @param Slots             $slots    Free times.
	 * @param BusyTimes         $busy     What is taken.
	 * @param Hooks             $hooks    bkb_booking_moved.
	 * @param Clock             $clock    Time zone.
	 * @param Closure           $note     Text for the client's history: fn( int $old_start, int $new_start ): string.
	 * @phpstan-param Closure(int, int): string $note
	 */
	public function __construct(
		private readonly BookingRepository $bookings,
		private readonly Slots $slots,
		private readonly BusyTimes $busy,
		private readonly Hooks $hooks,
		private readonly Clock $clock,
		private readonly Closure $note
	) {
	}

	/**
	 * Moves the request. Busy time is checked without the request itself, unless $force.
	 *
	 * @param int    $id    Request id.
	 * @param string $date  New date, Y-m-d.
	 * @param string $time  New start, H:i.
	 * @param bool   $force Move even if the time is busy.
	 */
	public function move( int $id, string $date, string $time, bool $force = false ): MoveOutcome {
		$start = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $date . ' ' . $time, $this->clock->timezone() );
		if ( ! $start || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) || ! preg_match( '/^\d{2}:\d{2}$/', $time ) ) {
			return MoveOutcome::Bad;
		}
		$old = $this->bookings->get( $id );
		$len = max( 0, (int) $old['end'] - (int) $old['start'] );
		$s   = $start->getTimestamp();
		$e   = $s + $len;
		if ( ! $force ) {
			$busy = $this->busy->between( $s - self::DAY, $e + self::DAY );
			foreach ( $busy as $i => $iv ) {
				// The request's own place in the list.
				if ( isset( $iv['loc'] ) && (int) $iv[0] === (int) $old['start'] && (int) $iv[1] === (int) $old['end'] && (string) $iv['loc'] === (string) $old['location'] ) {
					unset( $busy[ $i ] );
					break;
				}
			}
			if ( ! $this->slots->is_free( $s, $e, array_values( $busy ), (string) $old['location'] ) ) {
				return MoveOutcome::Busy;
			}
		}
		$this->bookings->reschedule( $id, $start->format( 'Y-m-d' ), $start->format( 'H:i' ), $s, $e );
		$this->hooks->action( 'bkb_booking_moved', $id, $old, ( $this->note )( (int) $old['start'], $s ) );
		return MoveOutcome::Moved;
	}
}
