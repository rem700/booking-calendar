<?php
/**
 * Tests of the iCal writer.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Calendar;

use PHPUnit\Framework\TestCase;
use Shootbook\Calendar\IcsWriter;

/**
 * Escaping, folding and whole calendars.
 */
final class IcsWriterTest extends TestCase {

	public function test_escape(): void {
		$this->assertSame( 'a\\\\b\;c\\,d\\ne\\nf', IcsWriter::escape( "a\\b;c,d\r\ne\nf" ) );
	}

	public function test_short_line_is_not_folded(): void {
		$this->assertSame( 'SUMMARY:Hi', IcsWriter::fold( 'SUMMARY:Hi' ) );
	}

	public function test_long_line_is_folded_without_splitting_letters(): void {
		$line   = 'SUMMARY:' . str_repeat( 'ж', 60 );
		$folded = IcsWriter::fold( $line );
		$parts  = explode( "\r\n ", $folded );
		$this->assertGreaterThan( 1, count( $parts ) );
		foreach ( $parts as $p ) {
			$this->assertLessThanOrEqual( 75, strlen( $p ) );
			$this->assertTrue( mb_check_encoding( $p, 'UTF-8' ) );
		}
		$this->assertSame( $line, implode( '', $parts ) );
	}

	public function test_file_calendar(): void {
		$out = IcsWriter::calendar( array( array( 'BEGIN:VEVENT', 'UID:1', 'END:VEVENT' ) ), 'REQUEST', '', '2.8.0' );
		$this->assertSame(
			"BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Shootbook//2.8.0//EN\r\nCALSCALE:GREGORIAN\r\nMETHOD:REQUEST\r\nBEGIN:VEVENT\r\nUID:1\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n",
			$out
		);
	}

	public function test_feed_calendar_has_a_name_and_refresh(): void {
		$out = IcsWriter::calendar( array(), 'PUBLISH', 'Studio, A', '2.8.0' );
		$this->assertStringContainsString( "X-WR-CALNAME:Studio\\, A\r\n", $out );
		$this->assertStringContainsString( "REFRESH-INTERVAL;VALUE=DURATION:PT15M\r\n", $out );
	}
}
