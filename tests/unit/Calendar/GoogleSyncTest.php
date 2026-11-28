<?php
/**
 * Tests of sending bookings to Google.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Calendar;

use PHPUnit\Framework\TestCase;
use Shootbook\Calendar\Google\GoogleError;
use Shootbook\Calendar\Google\GoogleSync;
use Shootbook\Tests\Fakes\FakeGoogle;

/**
 * Adding, changing, moving and removing events, and what happens when Google fails.
 */
final class GoogleSyncTest extends TestCase {

	private FakeGoogle $g;

	private GoogleSync $sync;

	protected function setUp(): void {
		$this->g    = new FakeGoogle();
		$this->sync = new GoogleSync( $this->g, $this->g, $this->g, $this->g );
	}

	public function test_a_new_booking_becomes_an_event(): void {
		$this->g->wanted[7] = true;
		$this->sync->push( 7 );
		$this->assertSame( array( 'POST calendars/main/events' ), $this->g->calls );
		$this->assertSame( array( 'ev1', 'main', 'ev1@google.com' ), $this->g->links[7] );
		$this->assertSame( 1, $this->g->pushes );
	}

	public function test_a_known_event_is_changed(): void {
		$this->g->wanted[7] = true;
		$this->g->links[7]  = array( 'ev9', 'main', 'ev9@google.com' );
		$this->sync->push( 7 );
		$this->assertSame( array( 'PATCH calendars/main/events/ev9' ), $this->g->calls );
		$this->assertSame( 'ev9', $this->g->links[7][0] );
	}

	public function test_an_event_deleted_in_google_is_made_again(): void {
		$this->g->wanted[7]                                 = true;
		$this->g->links[7]                                  = array( 'ev9', 'main', '' );
		$this->g->errors['PATCH calendars/main/events/ev9'] = new GoogleError( '410', 'Gone' );
		$this->sync->push( 7 );
		$this->assertSame( array( 'PATCH calendars/main/events/ev9', 'POST calendars/main/events' ), $this->g->calls );
		$this->assertSame( 'ev1', $this->g->links[7][0] );
	}

	public function test_a_declined_booking_loses_its_event(): void {
		$this->g->links[7] = array( 'ev9', 'main', '' );
		$this->sync->push( 7 );
		$this->assertSame( array( 'DELETE calendars/main/events/ev9' ), $this->g->calls );
		$this->assertArrayNotHasKey( 7, $this->g->links );
	}

	public function test_an_event_already_gone_is_forgotten(): void {
		$this->g->links[7]                                   = array( 'ev9', 'main', '' );
		$this->g->errors['DELETE calendars/main/events/ev9'] = new GoogleError( '404', 'Not Found' );
		$this->sync->push( 7 );
		$this->assertArrayNotHasKey( 7, $this->g->links );
		$this->assertSame( array(), $this->g->dirty );
	}

	public function test_a_new_calendar_moves_the_event(): void {
		$this->g->wanted[7] = true;
		$this->g->links[7]  = array( 'ev9', 'old@x', '' );
		$this->sync->push( 7 );
		$this->assertSame( array( 'DELETE calendars/old%40x/events/ev9', 'POST calendars/main/events' ), $this->g->calls );
		$this->assertSame( array( 'ev1', 'main', 'ev1@google.com' ), $this->g->links[7] );
	}

	public function test_a_failed_change_is_marked_to_send_again(): void {
		$this->g->wanted[7]                            = true;
		$this->g->dirty[7]                             = 'old';
		$this->g->errors['POST calendars/main/events'] = new GoogleError( '500', 'Backend Error' );
		try {
			$this->sync->push( 7 );
			$this->fail( 'No error.' );
		} catch ( GoogleError $e ) {
			$this->assertSame( '500', $e->error_code );
		}
		$this->assertSame( 'Backend Error', $this->g->dirty[7] );
		$this->assertSame( 'Backend Error', $this->g->last_error );
		$this->assertSame( 0, $this->g->pushes );
	}

	public function test_nothing_is_sent_without_a_connection(): void {
		$this->g->on        = false;
		$this->g->wanted[7] = true;
		$this->sync->push( 7 );
		$this->assertSame( 0, $this->sync->push_all( array( 7 ) ) );
		$this->assertSame( array(), $this->g->calls );
	}

	public function test_push_all_goes_on_after_an_answer_and_stops_without_network(): void {
		$this->g->wanted                                  = array(
			1 => true,
			2 => true,
			3 => true,
		);
		$this->g->links                                   = array(
			1 => array( 'a', 'main', '' ),
			2 => array( 'b', 'main', '' ),
			3 => array( 'c', 'main', '' ),
		);
		$this->g->errors['PATCH calendars/main/events/a'] = new GoogleError( '403', 'Forbidden' );
		$this->g->errors['PATCH calendars/main/events/b'] = new GoogleError( 'http_request_failed', 'Timeout' );
		$this->assertSame( 0, $this->sync->push_all( array( 1, 2, 3 ) ) );
		$this->assertSame( array( 'PATCH calendars/main/events/a', 'PATCH calendars/main/events/b' ), $this->g->calls );

		unset( $this->g->errors['PATCH calendars/main/events/b'] );
		$this->g->calls = array();
		$this->assertSame( 2, $this->sync->push_all( array( 1, 2, 3 ) ) );
	}
}
