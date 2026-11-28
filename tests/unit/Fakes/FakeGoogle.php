<?php
/**
 * A pretend Google Calendar for the tests.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Fakes;

use Shootbook\Calendar\Google\EventLinks;
use Shootbook\Calendar\Google\EventSource;
use Shootbook\Calendar\Google\GoogleAccount;
use Shootbook\Calendar\Google\GoogleApi;
use Shootbook\Calendar\Google\GoogleError;

/**
 * The API, the account, the links and the bookings in one object that records the calls.
 */
final class FakeGoogle implements GoogleApi, GoogleAccount, EventLinks, EventSource {

	/**
	 * Calls as "METHOD path".
	 *
	 * @var list<string>
	 */
	public array $calls = array();

	/**
	 * Errors to throw, by "METHOD path".
	 *
	 * @var array<string, GoogleError>
	 */
	public array $errors = array();

	/**
	 * Event, calendar and UID by booking.
	 *
	 * @var array<int, array{0: string, 1: string, 2: string}>
	 */
	public array $links = array();

	/**
	 * Bookings marked to send again, with the message.
	 *
	 * @var array<int, string>
	 */
	public array $dirty = array();

	/**
	 * Bookings that belong in Google.
	 *
	 * @var array<int, bool>
	 */
	public array $wanted = array();

	public bool $on = true;

	public string $cal = 'main';

	public string $last_error = '';

	public int $pushes = 0;

	private int $next = 1;

	public function call( string $method, string $path, array $query = array(), ?array $body = null ): array {
		$key           = $method . ' ' . $path;
		$this->calls[] = $key;
		if ( isset( $this->errors[ $key ] ) ) {
			throw $this->errors[ $key ];
		}
		if ( 'POST' === $method ) {
			$n = $this->next++;
			return array(
				'id'      => 'ev' . $n,
				'iCalUID' => 'ev' . $n . '@google.com',
			);
		}
		if ( 'PATCH' === $method ) {
			$id = (string) substr( $path, (int) strrpos( $path, '/' ) + 1 );
			return array(
				'id'      => $id,
				'iCalUID' => $id . '@google.com',
			);
		}
		return array();
	}

	public function connected(): bool {
		return $this->on;
	}

	public function calendar(): string {
		return $this->cal;
	}

	public function remember_error( string $message ): void {
		$this->last_error = $message;
	}

	public function failed( int $id, string $message ): void {
		$this->dirty[ $id ] = $message;
	}

	public function pushed(): void {
		++$this->pushes;
	}

	public function get( int $id ): array {
		return array( $this->links[ $id ][0] ?? '', $this->links[ $id ][1] ?? '' );
	}

	public function save( int $id, string $event, string $calendar, string $uid ): void {
		$this->links[ $id ] = array( $event, $calendar, $uid );
	}

	public function forget( int $id ): void {
		unset( $this->links[ $id ] );
	}

	public function sent( int $id ): void {
		unset( $this->dirty[ $id ] );
	}

	public function wants( int $id ): bool {
		return $this->wanted[ $id ] ?? false;
	}

	public function body( int $id ): array {
		return array( 'summary' => 'Booking ' . $id );
	}
}
