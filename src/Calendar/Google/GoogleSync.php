<?php
/**
 * Bookings to Google.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Calendar\Google;

/**
 * Puts one booking into Google as it is now: adds, changes or removes its event.
 */
final class GoogleSync {

	/**
	 * Sets up the sync.
	 *
	 * @param GoogleApi     $api     The Calendar API.
	 * @param GoogleAccount $account The chosen account and calendar.
	 * @param EventLinks    $links   Events of the bookings.
	 * @param EventSource   $source  Bookings as events.
	 */
	public function __construct(
		private readonly GoogleApi $api,
		private readonly GoogleAccount $account,
		private readonly EventLinks $links,
		private readonly EventSource $source
	) {
	}

	/**
	 * Path of the events of a calendar.
	 *
	 * @param string $calendar Calendar ID.
	 */
	public static function events_path( string $calendar ): string {
		return 'calendars/' . rawurlencode( $calendar ) . '/events';
	}

	/**
	 * Sends one booking. A change Google did not take is marked to be sent again.
	 *
	 * @param int $id Booking ID.
	 * @throws GoogleError When Google did not take the change.
	 */
	public function push( int $id ): void {
		[ $event, $cal ] = $this->links->get( $id );
		if ( ! $this->account->connected() ) {
			return;
		}
		$cur  = $this->account->calendar();
		$want = $this->source->wants( $id );
		try {
			// An event in another calendar (the calendar was changed) is removed first.
			if ( '' !== $event && ( ! $want || $cal !== $cur ) ) {
				try {
					$this->api->call( 'DELETE', self::events_path( '' !== $cal ? $cal : $cur ) . '/' . rawurlencode( $event ) );
				} catch ( GoogleError $e ) {
					if ( ! $e->is_gone() ) {
						throw $e;
					}
				}
				$this->links->forget( $id );
				$event = '';
			}
			if ( $want ) {
				$body = $this->source->body( $id );
				$r    = null;
				if ( '' !== $event ) {
					try {
						$r = $this->api->call( 'PATCH', self::events_path( $cur ) . '/' . rawurlencode( $event ), array(), $body );
					} catch ( GoogleError $e ) {
						if ( ! $e->is_gone() ) {
							throw $e;
						}
						$event = ''; // Deleted in Google for good: make it again.
					}
				}
				if ( '' === $event ) {
					$r = $this->api->call( 'POST', self::events_path( $cur ), array(), $body );
				}
				$this->links->save( $id, (string) ( $r['id'] ?? '' ), $cur, (string) ( $r['iCalUID'] ?? '' ) );
			}
		} catch ( GoogleError $e ) {
			$this->links->failed( $id, $e->getMessage() );
			$this->account->remember_error( $e->getMessage() );
			throw $e;
		}
		$this->links->sent( $id );
		$this->account->pushed();
	}

	/**
	 * Sends the given bookings; stops at the first error where Google was not reached,
	 * so a broken connection is not hammered.
	 *
	 * @param iterable<int> $ids Booking IDs.
	 * @return int How many were sent.
	 */
	public function push_all( iterable $ids ): int {
		if ( ! $this->account->connected() ) {
			return 0;
		}
		$n = 0;
		foreach ( $ids as $id ) {
			try {
				$this->push( (int) $id );
				++$n;
			} catch ( GoogleError $e ) {
				if ( ! $e->is_answer() ) {
					break;
				}
			}
		}
		return $n;
	}
}
