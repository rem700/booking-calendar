<?php
/**
 * Tests of the free start times.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Schedule;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Shootbook\Schedule\Interval;
use Shootbook\Schedule\Location;
use Shootbook\Schedule\Schedule;
use Shootbook\Schedule\SlotFinder;

/**
 * Start times of a month in the site's time zone.
 */
final class SlotFinderTest extends TestCase {

	private DateTimeZone $tz;

	protected function setUp(): void {
		$this->tz = new DateTimeZone( 'Europe/Budapest' );
	}

	/**
	 * The same hours on every weekday.
	 *
	 * @param int $open  Opening hour.
	 * @param int $close Closing hour.
	 * @return array<int|string, array{int, int}>
	 */
	private function every_day( int $open, int $close ): array {
		return array_fill_keys( array( '1', '2', '3', '4', '5', '6', '7' ), array( $open, $close ) );
	}

	private function time( string $local ): int {
		return ( new DateTimeImmutable( $local, $this->tz ) )->getTimestamp();
	}

	private function nothing_busy(): callable {
		return static fn () => array();
	}

	public function test_start_times_within_the_working_hours(): void {
		$f     = new SlotFinder( new Schedule( days: $this->every_day( 10, 14 ) ), $this->tz );
		$slots = $f->month( '2026-12', 1, null, $this->nothing_busy(), $this->time( '2026-11-28 12:00' ) );

		$this->assertSame( array( '10:00', '11:00', '12:00', '13:00' ), $slots['2026-12-01'] );
		$this->assertCount( 31, $slots );
	}

	public function test_a_session_with_preparation_must_end_by_closing(): void {
		$f     = new SlotFinder( new Schedule( days: $this->every_day( 10, 14 ), prep_minutes: 30, step: 30 ), $this->tz );
		$slots = $f->month( '2026-12', 1, null, $this->nothing_busy(), $this->time( '2026-11-28 12:00' ) );

		$this->assertSame( array( '10:00', '10:30', '11:00', '11:30', '12:00', '12:30' ), $slots['2026-12-01'] );
	}

	public function test_lead_days_and_horizon(): void {
		$f     = new SlotFinder( new Schedule( days: $this->every_day( 10, 12 ), lead_days: 2, horizon_days: 5 ), $this->tz );
		$slots = $f->month( '2026-12', 1, null, $this->nothing_busy(), $this->time( '2026-11-28 12:00' ) );

		$this->assertSame( array( '2026-12-01', '2026-12-02', '2026-12-03' ), array_keys( $slots ) );
		$this->assertSame( array(), $f->month( '2027-03', 1, null, $this->nothing_busy(), $this->time( '2026-11-28 12:00' ) ) );
	}

	public function test_busy_time_is_asked_only_for_a_bookable_month(): void {
		$f     = new SlotFinder( new Schedule( days: $this->every_day( 10, 12 ) ), $this->tz );
		$asked = 0;
		$busy  = static function () use ( &$asked ) {
			++$asked;
			return array();
		};
		$f->month( '2020-01', 1, null, $busy, $this->time( '2026-11-28 12:00' ) );

		$this->assertSame( 0, $asked );
	}

	public function test_busy_time_removes_overlapping_starts(): void {
		$f     = new SlotFinder( new Schedule( days: $this->every_day( 10, 18 ) ), $this->tz );
		$busy  = fn () => array( new Interval( $this->time( '2026-12-03 12:00' ), $this->time( '2026-12-03 14:00' ) ) );
		$slots = $f->month( '2026-12', 1, null, $busy, $this->time( '2026-11-28 12:00' ) );

		$this->assertSame( array( '10:00', '11:00', '14:00', '15:00', '16:00', '17:00' ), $slots['2026-12-03'] );
	}

	public function test_past_start_times_are_left_out(): void {
		$f     = new SlotFinder( new Schedule( days: $this->every_day( 10, 14 ), lead_days: 0 ), $this->tz );
		$slots = $f->month( '2026-11', 1, null, $this->nothing_busy(), $this->time( '2026-11-30 11:00' ) );

		$this->assertSame( array( '12:00', '13:00' ), $slots['2026-11-30'] );
	}

	public function test_requests_in_another_hall_count_only_when_halls_are_separate(): void {
		$busy = fn () => array( new Interval( $this->time( '2026-12-03 10:00' ), $this->time( '2026-12-03 11:00' ), 'hall-a' ) );
		$now  = $this->time( '2026-11-28 12:00' );
		$b    = new Location( 'hall-b' );

		$together = ( new SlotFinder( new Schedule( days: $this->every_day( 10, 12 ) ), $this->tz ) )->month( '2026-12', 1, $b, $busy, $now );
		$separate = ( new SlotFinder( new Schedule( days: $this->every_day( 10, 12 ), parallel: true ), $this->tz ) )->month( '2026-12', 1, $b, $busy, $now );

		$this->assertSame( array( '11:00' ), $together['2026-12-03'] );
		$this->assertSame( array( '10:00', '11:00' ), $separate['2026-12-03'] );
	}

	public function test_clock_times_follow_daylight_saving(): void {
		$f     = new SlotFinder( new Schedule( days: $this->every_day( 10, 12 ), horizon_days: 400 ), $this->tz );
		$slots = $f->month( '2027-03', 1, null, $this->nothing_busy(), $this->time( '2026-11-28 12:00' ) );

		$this->assertSame( array( '10:00', '11:00' ), $slots['2027-03-28'], 'the day summer time starts' );
		$this->assertSame( $this->time( '2027-03-28 10:30' ), SlotFinder::at( new DateTimeImmutable( '2027-03-28', $this->tz ), 10.5 ) );
	}

	public function test_a_wrong_month_gives_nothing(): void {
		$f = new SlotFinder( new Schedule( days: $this->every_day( 10, 12 ) ), $this->tz );

		$this->assertSame( array(), $f->month( 'soon', 1, null, $this->nothing_busy(), 0 ) );
	}
}
