<?php
/**
 * Tests of busy times from Google.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Calendar;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Shootbook\Calendar\Google\GoogleBusy;

/**
 * Which Google events block time on the site.
 */
final class GoogleBusyTest extends TestCase {

	public function test_events_become_busy_times(): void {
		$tz    = new DateTimeZone( 'Europe/Budapest' );
		$items = array(
			array(
				'iCalUID' => 'a@google.com',
				'start'   => array( 'dateTime' => '2026-12-03T12:00:00+01:00' ),
				'end'     => array( 'dateTime' => '2026-12-03T14:00:00+01:00' ),
			),
			array(
				'iCalUID' => 'd',
				'start'   => array( 'date' => '2026-12-05' ),
				'end'     => array( 'date' => '2026-12-06' ),
			),
			array(
				'status' => 'cancelled',
				'start'  => array( 'dateTime' => '2026-12-03T12:00:00Z' ),
				'end'    => array( 'dateTime' => '2026-12-03T14:00:00Z' ),
			),
			array(
				'transparency' => 'transparent',
				'start'        => array( 'date' => '2026-12-07' ),
				'end'          => array( 'date' => '2026-12-08' ),
			),
			array(
				'extendedProperties' => array( 'private' => array( 'shootbook' => '7' ) ),
				'start'              => array( 'dateTime' => '2026-12-03T12:00:00Z' ),
				'end'                => array( 'dateTime' => '2026-12-03T14:00:00Z' ),
			),
			array(
				'start' => array( 'dateTime' => 'not a date' ),
			),
			array(
				'start' => array( 'dateTime' => '2026-12-03T12:00:00Z' ),
				'end'   => array( 'dateTime' => '2026-12-03T12:00:00Z' ),
			),
		);
		$at    = fn( string $t ) => ( new DateTimeImmutable( $t, $tz ) )->getTimestamp();
		$this->assertSame(
			array(
				array(
					$at( '2026-12-03 12:00' ),
					$at( '2026-12-03 14:00' ),
					'uid' => 'a@google.com',
				),
				array(
					$at( '2026-12-05 00:00' ),
					$at( '2026-12-06 00:00' ),
					'uid' => 'd',
				),
			),
			GoogleBusy::from_items( $items, $tz )
		);
	}
}
