<?php
/**
 * Tests of the iCal reader.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Calendar;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Shootbook\Calendar\IcsReader;

/**
 * Busy times from calendars, dates, durations and repeats.
 */
final class IcsReaderTest extends TestCase {

	private DateTimeZone $tz;

	protected function setUp(): void {
		$this->tz = new DateTimeZone( 'Europe/Budapest' );
	}

	private function at( string $time ): int {
		return ( new DateTimeImmutable( $time, $this->tz ) )->getTimestamp();
	}

	/**
	 * A calendar with the given VEVENT bodies.
	 *
	 * @param string ...$events Lines of each event.
	 */
	private function ics( string ...$events ): string {
		$out = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\n";
		foreach ( $events as $e ) {
			$out .= "BEGIN:VEVENT\r\n" . $e . "END:VEVENT\r\n";
		}
		return $out . "END:VCALENDAR\r\n";
	}

	/**
	 * Busy intervals between two local times.
	 *
	 * @param string $ics  The calendar.
	 * @param string $from Start of the window.
	 * @param string $to   End of the window.
	 * @return list<array{0: int, 1: int, uid: string}>
	 */
	private function busy( string $ics, string $from = '2026-12-01 00:00', string $to = '2027-01-01 00:00' ): array {
		return ( new IcsReader( $this->tz ) )->busy( $ics, $this->at( $from ), $this->at( $to ) );
	}

	public function test_utc_event(): void {
		$b = $this->busy( $this->ics( "UID:a\r\nDTSTART:20261203T110000Z\r\nDTEND:20261203T130000Z\r\n" ) );
		$this->assertCount( 1, $b );
		$this->assertSame( $this->at( '2026-12-03 12:00' ), $b[0][0] );
		$this->assertSame( $this->at( '2026-12-03 14:00' ), $b[0][1] );
		$this->assertSame( 'a', $b[0]['uid'] );
	}

	public function test_floating_and_tzid_times(): void {
		$b = $this->busy(
			$this->ics(
				"UID:f\r\nDTSTART:20261203T120000\r\nDURATION:PT1H30M\r\n",
				"UID:t\r\nDTSTART;TZID=\"Europe/London\":20261204T120000\r\nDTEND;TZID=Europe/London:20261204T130000\r\n"
			)
		);
		$this->assertCount( 2, $b );
		$this->assertSame( array( $this->at( '2026-12-03 12:00' ), $this->at( '2026-12-03 13:30' ) ), array( $b[0][0], $b[0][1] ) );
		$this->assertSame( array( $this->at( '2026-12-04 13:00' ), $this->at( '2026-12-04 14:00' ) ), array( $b[1][0], $b[1][1] ) );
	}

	public function test_all_day_event_takes_the_whole_day(): void {
		$b = $this->busy( $this->ics( "UID:d\r\nDTSTART;VALUE=DATE:20261205\r\n" ) );
		$this->assertCount( 1, $b );
		$this->assertSame( array( $this->at( '2026-12-05 00:00' ), $this->at( '2026-12-06 00:00' ) ), array( $b[0][0], $b[0][1] ) );
	}

	public function test_cancelled_transparent_day_and_outside_events_are_free(): void {
		$b = $this->busy(
			$this->ics(
				"UID:c\r\nSTATUS:CANCELLED\r\nDTSTART:20261203T110000Z\r\nDTEND:20261203T130000Z\r\n",
				"UID:t\r\nTRANSP:TRANSPARENT\r\nDTSTART;VALUE=DATE:20261203\r\n",
				"UID:o\r\nDTSTART:20270203T110000Z\r\nDTEND:20270203T130000Z\r\n"
			)
		);
		$this->assertSame( array(), $b );
	}

	public function test_folded_lines_are_joined(): void {
		$b = $this->busy( $this->ics( "UID:long-\r\n id\r\nDTSTART:20261203T110000Z\r\nDTEND:20261203T130000Z\r\n" ) );
		$this->assertSame( 'long-id', $b[0]['uid'] );
	}

	public function test_weekly_repeat_with_exdate_and_override(): void {
		$b      = $this->busy(
			$this->ics(
				"UID:w\r\nDTSTART:20261201T100000\r\nDTEND:20261201T110000\r\nRRULE:FREQ=WEEKLY;COUNT=4\r\nEXDATE:20261208T100000\r\n",
				"UID:w\r\nRECURRENCE-ID:20261215T100000\r\nDTSTART:20261215T150000\r\nDTEND:20261215T160000\r\n"
			)
		);
		$starts = array_map( fn( $i ) => $i[0], $b );
		sort( $starts );
		$this->assertSame(
			array( $this->at( '2026-12-01 10:00' ), $this->at( '2026-12-15 15:00' ), $this->at( '2026-12-22 10:00' ) ),
			$starts
		);
	}

	public function test_parse_dt(): void {
		$this->assertSame( array( $this->at( '2026-12-03 00:00' ), true ), IcsReader::parse_dt( '20261203', array(), $this->tz ) );
		$this->assertSame( array( $this->at( '2026-12-03 12:00' ), false ), IcsReader::parse_dt( '20261203T110000Z', array(), $this->tz ) );
		$this->assertSame( array( $this->at( '2026-12-03 11:00' ), false ), IcsReader::parse_dt( '20261203T110000', array( 'TZID' => 'Bad/Zone' ), $this->tz ) );
		$this->assertNull( IcsReader::parse_dt( 'nonsense', array(), $this->tz ) );
	}

	public function test_duration(): void {
		$this->assertSame( 5400, IcsReader::duration( 'PT1H30M' ) );
		$this->assertSame( 86400 * 8, IcsReader::duration( 'P1W1D' ) );
		$this->assertSame( -900, IcsReader::duration( '-PT15M' ) );
		$this->assertSame( 0, IcsReader::duration( '1 hour' ) );
	}

	public function test_expand_daily_until_and_interval(): void {
		$start = $this->at( '2026-12-01 09:00' );
		$this->assertSame(
			array( $start, $this->at( '2026-12-03 09:00' ), $this->at( '2026-12-05 09:00' ) ),
			IcsReader::expand( $start, 'FREQ=DAILY;INTERVAL=2;UNTIL=20261205', $this->at( '2027-01-01 00:00' ), $this->tz )
		);
	}

	public function test_expand_weekly_byday(): void {
		$start = $this->at( '2026-12-01 09:00' ); // A Tuesday.
		$this->assertSame(
			array( $start, $this->at( '2026-12-03 09:00' ), $this->at( '2026-12-08 09:00' ) ),
			IcsReader::expand( $start, 'FREQ=WEEKLY;BYDAY=TU,TH;COUNT=3', $this->at( '2027-01-01 00:00' ), $this->tz )
		);
	}
}
