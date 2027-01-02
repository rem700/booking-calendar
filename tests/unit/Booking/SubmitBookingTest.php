<?php
/**
 * Tests of sending a request.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Booking;

use Shootbook\Booking\BookingStatus;
use Shootbook\Booking\SubmitBooking;
use Shootbook\Booking\SubmitOutcome;
use Shootbook\Tests\Fakes\FakeLock;
use Shootbook\Tests\Fakes\PlainMoney;

/**
 * A request is saved only while its time is free, with the price from the settings.
 */
final class SubmitBookingTest extends BookingTestCase {

	private FakeLock $lock;

	private function submit(): SubmitBooking {
		$this->lock = $this->lock ?? new FakeLock();
		return new SubmitBooking( $this->bookings, $this->slots, $this->prices(), new PlainMoney(), $this->lock, $this->notifier, $this->hooks, $this->clock );
	}

	protected function setUp(): void {
		parent::setUp();
		$this->lock = new FakeLock();
	}

	public function test_a_free_time_is_saved_with_the_price_and_the_length_with_preparation(): void {
		[ $outcome, $id ] = $this->submit()->submit( $this->request(), array() );

		$this->assertSame( SubmitOutcome::Saved, $outcome );
		$this->assertNotNull( $id );
		$row = $this->bookings->rows[ $id ];
		$this->assertSame( '€ 100', $row['price'], 'the price is worked out, not taken from the browser' );
		$this->assertSame( $this->at( '2026-12-03 12:00' ), $row['start'] );
		$this->assertSame( $this->at( '2026-12-03 14:30' ), $row['end'] );
		$this->assertSame( 'pending', $row['status'] );
	}

	public function test_after_saving_the_team_and_client_hear_and_the_hook_runs(): void {
		[ , $id ] = $this->submit()->submit( $this->request(), array() );

		$this->assertSame( array( 'new ' . $id ), $this->notifier->sent );
		$this->assertSame( array( 'bkb_request_saved' ), $this->hooks->action_names() );
		$this->assertSame( $id, $this->hooks->actions[0][1][0] );
		$this->assertSame( 'Anna', $this->hooks->actions[0][1][1]['name'] );
		$this->assertSame( 1, $this->lock->held );
		$this->assertSame( 1, $this->lock->released );
	}

	public function test_a_request_waiting_for_an_answer_does_not_take_the_time(): void {
		$this->submit()->submit( $this->request(), array() );
		[ $outcome ] = $this->submit()->submit( $this->request( array( 'time' => '13:00' ) ), array() );

		$this->assertSame( SubmitOutcome::Saved, $outcome );
		$this->assertCount( 2, $this->bookings->rows );
	}

	public function test_a_time_that_is_taken_is_refused(): void {
		[ , $first ] = $this->submit()->submit( $this->request(), array() );
		$this->bookings->set_status( (int) $first, BookingStatus::Confirmed );
		[ $outcome, $id ] = $this->submit()->submit( $this->request( array( 'time' => '13:00' ) ), array() );

		$this->assertSame( SubmitOutcome::Taken, $outcome );
		$this->assertNull( $id );
		$this->assertCount( 1, $this->bookings->rows );
		$this->assertSame( $this->lock->held, $this->lock->released, 'the lock is given back' );
	}

	public function test_the_other_hall_is_still_free(): void {
		[ , $first ] = $this->submit()->submit( $this->request(), array() );
		$this->bookings->set_status( (int) $first, BookingStatus::Confirmed );
		[ $outcome ] = $this->submit()->submit( $this->request( array( 'location' => 'hall-b' ) ), array() );

		$this->assertSame( SubmitOutcome::Saved, $outcome );
	}

	public function test_a_time_not_offered_is_refused(): void {
		[ $outcome ] = $this->submit()->submit( $this->request( array( 'time' => '17:00' ) ), array() );

		$this->assertSame( SubmitOutcome::Taken, $outcome, 'two hours from 17:00 end after closing' );
	}

	public function test_when_the_lock_is_held_the_form_hears_busy(): void {
		$this->lock->refuse = true;
		[ $outcome ]        = $this->submit()->submit( $this->request(), array() );

		$this->assertSame( SubmitOutcome::Busy, $outcome );
		$this->assertSame( 503, $outcome->http_status() );
		$this->assertSame( array(), $this->bookings->rows );
	}

	public function test_a_failed_save_sends_nothing(): void {
		$this->bookings->fail = true;
		[ $outcome ]          = $this->submit()->submit( $this->request(), array() );

		$this->assertSame( SubmitOutcome::NotSaved, $outcome );
		$this->assertSame( array(), $this->notifier->sent );
		$this->assertSame( 1, $this->lock->released );
	}

	public function test_the_data_filter_sees_the_form_and_may_change_the_request(): void {
		$seen                                     = null;
		$this->hooks->filters['bkb_request_data'] = static function ( array $d, array $p ) use ( &$seen ) {
			$seen        = $p;
			$d['source'] = 'instagram';
			return $d;
		};
		[ , $id ]                                 = $this->submit()->submit( $this->request(), array( 'el' => 9000 ) );

		$this->assertNotNull( $id );
		$this->assertSame( array( 'el' => 9000 ), $seen );
		$this->assertSame( 'instagram', $this->bookings->rows[ (int) $id ]['source'] );
	}

	public function test_a_price_filter_returning_null_keeps_the_browser_text(): void {
		$this->hooks->filters['bkb_price'] = static fn () => null;
		[ , $id ]                          = $this->submit()->submit( $this->request(), array() );

		$this->assertSame( 'from the browser', $this->bookings->rows[ (int) $id ]['price'] );
	}
}
