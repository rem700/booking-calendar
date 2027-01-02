<?php
/**
 * Tests of moving a request.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Booking;

use Shootbook\Booking\BookingStatus;
use Shootbook\Booking\MoveBooking;
use Shootbook\Booking\MoveNote;
use Shootbook\Booking\MoveOutcome;

/**
 * A request gets another start, keeps its length and does not block itself.
 */
final class MoveBookingTest extends BookingTestCase {

	private function mover(): MoveBooking {
		return new MoveBooking(
			$this->bookings,
			$this->slots,
			$this->bookings,
			$this->hooks,
			$this->clock,
			new class() implements MoveNote {
				public function text( int $from, int $to ): string {
					return "moved $from $to";
				}
			}
		);
	}

	private function booked( string $local, string $hall = 'hall-a', int $hours = 2 ): int {
		$s  = $this->at( $local );
		$id = (int) $this->bookings->create( $this->request( array( 'location' => $hall ) ), $s, $s + $hours * 3600, 'standard' );
		$this->bookings->set_status( $id, BookingStatus::Confirmed );
		return $id;
	}

	public function test_moves_and_keeps_the_length(): void {
		$id = $this->booked( '2026-12-03 12:00' );

		$this->assertSame( MoveOutcome::Moved, $this->mover()->move( $id, '2026-12-04', '10:00' ) );
		$row = $this->bookings->rows[ $id ];
		$this->assertSame( array( '2026-12-04', '10:00' ), array( $row['date'], $row['time'] ) );
		$this->assertSame( 2 * 3600, $row['end'] - $row['start'] );
		$this->assertSame( 'bkb_booking_moved', $this->hooks->actions[0][0] );
		$this->assertSame( 'moved ' . $this->at( '2026-12-03 12:00' ) . ' ' . $this->at( '2026-12-04 10:00' ), $this->hooks->actions[0][1][2] );
	}

	public function test_a_request_does_not_block_its_own_new_time(): void {
		$id = $this->booked( '2026-12-03 12:00' );

		$this->assertSame( MoveOutcome::Moved, $this->mover()->move( $id, '2026-12-03', '13:00' ) );
	}

	public function test_another_request_blocks_unless_forced(): void {
		$this->booked( '2026-12-03 15:00' );
		$id = $this->booked( '2026-12-03 10:00' );

		$this->assertSame( MoveOutcome::Busy, $this->mover()->move( $id, '2026-12-03', '14:00' ) );
		$this->assertSame( array(), $this->hooks->actions );
		$this->assertSame( MoveOutcome::Moved, $this->mover()->move( $id, '2026-12-03', '14:00', true ) );
	}

	public function test_a_request_in_the_other_hall_does_not_block(): void {
		$this->booked( '2026-12-03 15:00', 'hall-b' );
		$id = $this->booked( '2026-12-03 10:00' );

		$this->assertSame( MoveOutcome::Moved, $this->mover()->move( $id, '2026-12-03', '14:00' ) );
	}

	public function test_calendar_events_block(): void {
		$this->bookings->events[] = array( $this->at( '2026-12-05 09:00' ), $this->at( '2026-12-05 11:00' ) );
		$id                       = $this->booked( '2026-12-03 10:00' );

		$this->assertSame( MoveOutcome::Busy, $this->mover()->move( $id, '2026-12-05', '10:00' ) );
	}

	public function test_a_wrong_date_or_time(): void {
		$id = $this->booked( '2026-12-03 10:00' );

		$this->assertSame( MoveOutcome::Bad, $this->mover()->move( $id, '3.12.2026', '10:00' ) );
		$this->assertSame( MoveOutcome::Bad, $this->mover()->move( $id, '2026-12-03', '10' ) );
	}
}
