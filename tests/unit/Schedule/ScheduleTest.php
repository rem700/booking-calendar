<?php
/**
 * Tests of the schedule settings.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Schedule;

use PHPUnit\Framework\TestCase;
use Shootbook\Schedule\Location;
use Shootbook\Schedule\Schedule;

/**
 * Durations, blocked time and working hours.
 */
final class ScheduleTest extends TestCase {

	public function test_durations_keep_only_lengths_from_a_minute_to_a_day(): void {
		$s = new Schedule( durations: array( '2', 0, -1, 25, '1.5' ) );

		$this->assertSame( array( 2.0, 1.5 ), $s->durations() );
	}

	public function test_no_valid_duration_means_one_hour(): void {
		$this->assertSame( array( 1.0 ), ( new Schedule( durations: array( 0 ) ) )->durations() );
	}

	public function test_valid_duration_matches_within_a_hundredth(): void {
		$s = new Schedule( durations: array( 1, 1.5 ) );

		$this->assertSame( 1.5, $s->valid_duration( '1.505' ) );
		$this->assertNull( $s->valid_duration( 3 ) );
	}

	public function test_blocked_time_adds_preparation(): void {
		$this->assertSame( 2 * 3600 + 30 * 60, ( new Schedule( prep_minutes: 30 ) )->block_seconds( 2 ) );
		$this->assertSame( 3600, ( new Schedule( prep_minutes: -5 ) )->block_seconds( 1 ) );
	}

	public function test_step_is_at_least_15_minutes(): void {
		$this->assertSame( 900, ( new Schedule( step: 5 ) )->step_seconds() );
		$this->assertSame( 1800, ( new Schedule( step: 30 ) )->step_seconds() );
	}

	public function test_hours_of_a_weekday(): void {
		$s = new Schedule(
			days: array(
				'1' => array( 10, 18 ),
				'6' => null,
				'7' => array( 12, 12 ),
			)
		);

		$this->assertSame( array( 10.0, 18.0 ), $s->hours( 1 ) );
		$this->assertNull( $s->hours( 6 ), 'closed' );
		$this->assertNull( $s->hours( 7 ), 'closing at the opening time is closed' );
		$this->assertNull( $s->hours( 2 ), 'not set' );
	}

	public function test_a_location_s_own_hours_win(): void {
		$s   = new Schedule(
			days: array(
				'1' => array( 10, 18 ),
				'2' => array( 10, 18 ),
			)
		);
		$loc = new Location(
			'hall',
			1,
			array(
				'1' => array( 8.5, 12 ),
				'2' => null,
			)
		);

		$this->assertSame( array( 8.5, 12.0 ), $s->hours( 1, $loc ) );
		$this->assertNull( $s->hours( 2, $loc ), 'closed in that hall' );
		$this->assertSame( array( 10.0, 18.0 ), $s->hours( 1, new Location( 'other' ) ) );
	}

	public function test_from_settings(): void {
		$s = Schedule::from_array(
			array(
				'step'      => '30',
				'prep'      => '15',
				'parallel'  => 1,
				'durations' => array( 'a' => 2 ),
			)
		);

		$this->assertSame( 30, $s->step );
		$this->assertSame( 15, $s->prep_minutes );
		$this->assertTrue( $s->parallel );
		$this->assertSame( array( 2.0 ), $s->durations() );
		$this->assertSame( 1, $s->lead_days );
		$this->assertSame( 90, $s->horizon_days );
	}
}
