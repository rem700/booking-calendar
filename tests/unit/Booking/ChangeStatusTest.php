<?php
/**
 * Tests of answering a request.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Booking;

use Shootbook\Booking\BookingStatus;
use Shootbook\Booking\ChangeStatus;

/**
 * Confirming or declining saves the status, writes to the client and runs the hook.
 */
final class ChangeStatusTest extends BookingTestCase {

	public function test_confirm(): void {
		$id   = (int) $this->bookings->create( $this->request(), 1, 2, 'standard' );
		$sent = ( new ChangeStatus( $this->bookings, $this->notifier, $this->hooks ) )->change( $id, BookingStatus::Confirmed );

		$this->assertTrue( $sent );
		$this->assertSame( 'confirmed', $this->bookings->rows[ $id ]['status'] );
		$this->assertSame( array( 'confirmed ' . $id ), $this->notifier->sent );
		$this->assertSame( array( 'bkb_status_changed', array( $id, 'confirmed' ) ), $this->hooks->actions[0] );
	}

	public function test_a_client_without_e_mail(): void {
		$id                     = (int) $this->bookings->create( $this->request(), 1, 2, 'standard' );
		$this->notifier->answer = null;

		$this->assertNull( ( new ChangeStatus( $this->bookings, $this->notifier, $this->hooks ) )->change( $id, BookingStatus::Declined ) );
		$this->assertSame( 'declined', $this->bookings->rows[ $id ]['status'] );
	}

	public function test_a_declined_request_frees_its_time(): void {
		$this->assertFalse( BookingStatus::Declined->takes_time() );
		$this->assertTrue( BookingStatus::Pending->takes_time() );
		$this->assertTrue( BookingStatus::Confirmed->takes_time() );
	}
}
