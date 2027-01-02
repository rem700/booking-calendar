<?php
/**
 * Test doubles of the plugin's ports.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Fakes;

use DateTimeZone;
use Shootbook\Booking\BookingRepository;
use Shootbook\Booking\BookingStatus;
use Shootbook\Booking\Lock;
use Shootbook\Booking\Notifier;
use Shootbook\Core\Clock;
use Shootbook\Core\EmailCheck;
use Shootbook\Core\Hooks;
use Shootbook\Core\Settings;
use Shootbook\Crm\ClientRepository;
use Shootbook\Crm\CrmTexts;
use Shootbook\Crm\Stage;
use Shootbook\Pricing\MoneyFormat;
use Shootbook\Schedule\BusyTimes;

/**
 * Settings from an array.
 */
final class ArraySettings implements Settings {

	/**
	 * Makes the settings.
	 *
	 * @param array<string, mixed> $cfg All settings.
	 */
	public function __construct( public array $cfg ) {
	}

	public function get( string $key ): mixed {
		return $this->cfg[ $key ] ?? null;
	}

	public function all(): array {
		return $this->cfg;
	}

	public function location( string $id ): ?array {
		foreach ( (array) ( $this->cfg['locations'] ?? array() ) as $l ) {
			if ( (string) $l['id'] === $id && '' !== $id ) {
				return $l;
			}
		}
		return null;
	}

	public function reset(): void {
	}
}

/**
 * Hooks that record what ran; filters can be set per name.
 */
final class RecordingHooks implements Hooks {

	/**
	 * Actions that ran: array( name, args ).
	 *
	 * @var list<array{0: string, 1: array<mixed>}>
	 */
	public array $actions = array();

	/**
	 * Filters by name.
	 *
	 * @var array<string, callable>
	 */
	public array $filters = array();

	public function filter( string $name, mixed $value, mixed ...$args ): mixed {
		return isset( $this->filters[ $name ] ) ? ( $this->filters[ $name ] )( $value, ...$args ) : $value;
	}

	public function action( string $name, mixed ...$args ): void {
		$this->actions[] = array( $name, $args );
	}

	/**
	 * Names of the actions that ran.
	 *
	 * @return list<string>
	 */
	public function action_names(): array {
		return array_map( static fn ( array $a ) => $a[0], $this->actions );
	}
}

/**
 * A clock that stands still.
 */
final class FixedClock implements Clock {

	/**
	 * Makes the clock.
	 *
	 * @param int    $now Unix time.
	 * @param string $tz  Time zone.
	 */
	public function __construct( public int $now, private readonly string $tz = 'Europe/Budapest' ) {
	}

	public function now(): int {
		return $this->now;
	}

	public function timezone(): DateTimeZone {
		return new DateTimeZone( $this->tz );
	}
}

/**
 * Requests kept in memory; busy time is the requests that take time plus extra intervals.
 */
final class InMemoryBookings implements BookingRepository, BusyTimes {

	/**
	 * Requests by id.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	public array $rows = array();

	/**
	 * Busy time from outside (calendar events).
	 *
	 * @var list<array<int|string, mixed>>
	 */
	public array $events = array();

	public bool $fail = false;

	private int $next = 100;

	public function get( int $id ): array {
		return $this->rows[ $id ] ?? array(
			'id'       => $id,
			'start'    => '',
			'end'      => '',
			'location' => '',
		);
	}

	public function busy_between( int $from, int $to ): array {
		$out = array();
		foreach ( $this->rows as $r ) {
			if ( 'confirmed' === $r['status'] && $r['start'] >= $from - 86400 && $r['start'] <= $to ) {
				$out[] = array(
					$r['start'],
					$r['end'],
					'loc' => $r['location'],
				);
			}
		}
		return $out;
	}

	public function between( int $from, int $to ): array {
		return array_merge( $this->events, $this->busy_between( $from, $to ) );
	}

	public function create( array $data, int $start, int $end, string $service ): ?int {
		if ( $this->fail ) {
			return null;
		}
		$id                = $this->next++;
		$this->rows[ $id ] = array_merge(
			$data,
			array(
				'id'     => $id,
				'start'  => $start,
				'end'    => $end,
				'status' => 'pending',
				'title'  => ( $data['date'] ?? '' ) . ' ' . ( $data['time'] ?? '' ) . ' — ' . $service,
			)
		);
		return $id;
	}

	public function set_status( int $id, BookingStatus $status ): void {
		$this->rows[ $id ]['status'] = $status->value;
	}

	public function reschedule( int $id, string $date, string $time, int $start, int $end ): void {
		$this->rows[ $id ] = array_merge(
			$this->rows[ $id ],
			array(
				'date'  => $date,
				'time'  => $time,
				'start' => $start,
				'end'   => $end,
			)
		);
	}

	public function client( int $id ): int {
		return (int) ( $this->rows[ $id ]['client'] ?? 0 );
	}

	public function set_client( int $id, int $client_id ): void {
		$this->rows[ $id ]['client'] = $client_id;
	}

	public function source( int $id ): array {
		return (array) ( $this->rows[ $id ]['src'] ?? array() );
	}

	public function created( int $id ): ?string {
		return $this->rows[ $id ]['created'] ?? null;
	}
}

/**
 * Clients and events kept in memory.
 */
final class InMemoryClients implements ClientRepository {

	/**
	 * Clients by id.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	public array $clients = array();

	/**
	 * Events in the order they were added.
	 *
	 * @var list<array<string, mixed>>
	 */
	public array $events = array();

	public function find( int $id ): ?array {
		return $this->clients[ $id ] ?? null;
	}

	public function find_by_email( string $email ): ?array {
		foreach ( $this->clients as $c ) {
			if ( strtolower( trim( $email ) ) === $c['email'] ) {
				return $c;
			}
		}
		return null;
	}

	public function find_by_instagram( string $handle ): ?array {
		foreach ( $this->clients as $c ) {
			if ( ( $c['instagram'] ?? '' ) === $handle ) {
				return $c;
			}
		}
		return null;
	}

	public function insert( array $row ): int {
		$id                   = count( $this->clients ) + 1;
		$this->clients[ $id ] = array_merge( $row, array( 'id' => $id ) );
		return $id;
	}

	public function update( int $id, array $row ): void {
		$this->clients[ $id ] = array_merge( $this->clients[ $id ], $row );
	}

	public function add_event( array $row ): int {
		$this->events[] = $row;
		return count( $this->events );
	}

	public function events( int $client_id ): array {
		return array_values( array_filter( $this->events, static fn ( array $e ) => $e['client_id'] === $client_id ) );
	}

	public function finish_task( int $event_id ): int {
		$i = $event_id - 1; // Event ids are positions from 1, as add_event() returns them.
		if ( ! isset( $this->events[ $i ] ) ) {
			return 0;
		}
		$this->events[ $i ]['done'] = 1;
		return (int) $this->events[ $i ]['client_id'];
	}

	public function delete( int $id ): void {
		unset( $this->clients[ $id ] );
		$this->events = array_values( array_filter( $this->events, static fn ( array $e ) => (int) $e['client_id'] !== $id ) );
	}
}

/**
 * Texts as their keys.
 */
final class KeyTexts implements CrmTexts {

	public function stage( Stage $stage ): string {
		return 'stage:' . $stage->value;
	}

	public function text( string $key ): string {
		return '[' . $key . ']';
	}

	public function request( array $booking ): string {
		return 'request of ' . $booking['name'];
	}
}

/**
 * An address is valid when it has an @.
 */
final class AtEmailCheck implements EmailCheck {

	public function valid( string $email ): bool {
		return str_contains( $email, '@' );
	}
}

/**
 * A lock that can be made to refuse; counts how often it is held.
 */
final class FakeLock implements Lock {

	public bool $refuse = false;

	public int $held = 0;

	public int $released = 0;

	public function acquire(): bool {
		if ( $this->refuse ) {
			return false;
		}
		++$this->held;
		return true;
	}

	public function release(): void {
		++$this->released;
	}
}

/**
 * E-mails that are only recorded.
 */
final class RecordingNotifier implements Notifier {

	/**
	 * What was sent: 'new 101', 'confirmed 101'…
	 *
	 * @var list<string>
	 */
	public array $sent = array();

	/**
	 * What status_changed() answers.
	 *
	 * @var bool|null
	 */
	public ?bool $answer = true;

	public function new_request( int $id ): void {
		$this->sent[] = 'new ' . $id;
	}

	public function status_changed( int $id, BookingStatus $status ): ?bool {
		$this->sent[] = $status->value . ' ' . $id;
		return $this->answer;
	}
}

/**
 * Amounts as "€ 12.5".
 */
final class PlainMoney implements MoneyFormat {

	public function format( float $amount ): string {
		return '€ ' . $amount;
	}
}
