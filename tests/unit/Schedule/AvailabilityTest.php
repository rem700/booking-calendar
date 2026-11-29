<?php
/**
 * Tests of the availability check.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Schedule;

use PHPUnit\Framework\TestCase;
use Shootbook\Schedule\Availability;
use Shootbook\Schedule\Interval;
use Shootbook\Schedule\Location;

/**
 * Busy time, requests in locations and capacity.
 */
final class AvailabilityTest extends TestCase {

	public function test_free_when_nothing_overlaps_and_ends_may_touch(): void {
		$busy = array( new Interval( 100, 200 ) );

		$this->assertTrue( Availability::is_free( 200, 300, $busy ) );
		$this->assertTrue( Availability::is_free( 0, 100, $busy ) );
		$this->assertFalse( Availability::is_free( 150, 250, $busy ) );
	}

	public function test_without_separate_locations_any_request_blocks(): void {
		$this->assertFalse( Availability::is_free( 0, 100, array( new Interval( 50, 150, 'hall-a' ) ) ) );
	}

	public function test_with_separate_locations_a_request_elsewhere_does_not_block(): void {
		$busy = array( new Interval( 0, 100, 'hall-a' ) );

		$this->assertTrue( Availability::is_free( 0, 100, $busy, new Location( 'hall-b' ) ) );
		$this->assertFalse( Availability::is_free( 0, 100, $busy, new Location( 'hall-a' ) ) );
	}

	public function test_calendar_events_block_every_location(): void {
		$this->assertFalse( Availability::is_free( 0, 100, array( new Interval( 0, 100 ) ), new Location( 'hall-b', 5 ) ) );
	}

	public function test_capacity_counts_requests_at_the_same_moment(): void {
		$hall = new Location( 'hall', 2 );
		$one  = array( new Interval( 0, 100, 'hall' ) );
		$two  = array( new Interval( 0, 50, 'hall' ), new Interval( 40, 100, 'hall' ) );
		$seq  = array( new Interval( 0, 50, 'hall' ), new Interval( 50, 100, 'hall' ) );

		$this->assertTrue( Availability::is_free( 0, 100, $one, $hall ) );
		$this->assertFalse( Availability::is_free( 0, 100, $two, $hall ), 'two requests overlap at 40–50' );
		$this->assertTrue( Availability::is_free( 0, 100, $seq, $hall ), 'one after the other is one at a time' );
	}

	public function test_max_overlap(): void {
		$this->assertSame( 0, Availability::max_overlap( array() ) );
		$this->assertSame( 1, Availability::max_overlap( array( new Interval( 0, 10 ), new Interval( 10, 20 ) ) ) );
		$this->assertSame( 3, Availability::max_overlap( array( new Interval( 0, 10 ), new Interval( 5, 15 ), new Interval( 8, 9 ), new Interval( 14, 20 ) ) ) );
	}

	public function test_interval_from_the_filter_array(): void {
		$i = Interval::from_array(
			array(
				5,
				9,
				'loc' => 'hall',
				'uid' => 'x',
			)
		);

		$this->assertSame( array( 5, 9, 'hall' ), array( $i->start, $i->end, $i->location ) );
		$this->assertFalse( Interval::from_array( array( 1, 2 ) )->has_location() );
	}
}
