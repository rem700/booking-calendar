<?php
/**
 * Common set-up of the request tests.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Booking;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Shootbook\Pricing\Prices;
use Shootbook\Schedule\Slots;
use Shootbook\Tests\Fakes\ArraySettings;
use Shootbook\Tests\Fakes\FixedClock;
use Shootbook\Tests\Fakes\InMemoryBookings;
use Shootbook\Tests\Fakes\RecordingHooks;
use Shootbook\Tests\Fakes\RecordingNotifier;

/**
 * A studio open 10–18 every day with two halls, booked separately, and a price of 50 per hour.
 */
abstract class BookingTestCase extends TestCase {

	protected ArraySettings $settings;
	protected InMemoryBookings $bookings;
	protected RecordingHooks $hooks;
	protected RecordingNotifier $notifier;
	protected FixedClock $clock;
	protected Slots $slots;

	protected function setUp(): void {
		$this->settings = new ArraySettings(
			array(
				'schedule'  => array(
					'days'         => array_fill_keys( array( '1', '2', '3', '4', '5', '6', '7' ), array( 10, 18 ) ),
					'step'         => 60,
					'lead_days'    => 1,
					'horizon_days' => 90,
					'prep'         => 30,
					'durations'    => array( 1, 2 ),
					'parallel'     => true,
				),
				'services'  => array(
					array(
						'id'    => 'standard',
						'price' => 50,
					),
				),
				'packages'  => array(),
				'options'   => array(),
				'locations' => array(
					array(
						'id'       => 'hall-a',
						'capacity' => 1,
					),
					array(
						'id'       => 'hall-b',
						'capacity' => 1,
					),
				),
			)
		);
		$this->bookings = new InMemoryBookings();
		$this->hooks    = new RecordingHooks();
		$this->notifier = new RecordingNotifier();
		$this->clock    = new FixedClock( $this->at( '2026-11-28 12:00' ) );
		$this->slots    = new Slots( $this->settings, $this->bookings, $this->clock );
	}

	protected function prices(): Prices {
		return new Prices( $this->settings, $this->hooks );
	}

	protected function at( string $local ): int {
		return ( new DateTimeImmutable( $local, new DateTimeZone( 'Europe/Budapest' ) ) )->getTimestamp();
	}

	/**
	 * Checked fields of a request, as the REST controller hands them over.
	 *
	 * @param array<string, mixed> $more Fields to change.
	 * @return array<string, mixed>
	 */
	protected function request( array $more = array() ): array {
		return array_merge(
			array(
				'date'     => '2026-12-03',
				'time'     => '12:00',
				'service'  => 'standard',
				'location' => 'hall-a',
				'hours'    => 2.0,
				'pack'     => '',
				'opts'     => array(),
				'price'    => 'from the browser',
				'name'     => 'Anna',
				'email'    => 'anna@example.com',
			),
			$more
		);
	}
}
