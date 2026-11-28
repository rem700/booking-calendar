<?php
/**
 * Busy times from Google events.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Calendar\Google;

use DateTime;
use DateTimeZone;
use Exception;

/**
 * Turns the events of a Calendar API answer into busy intervals.
 */
final class GoogleBusy {

	/**
	 * Busy intervals: array( start, end, 'uid' => iCalUID ). Cancelled events and the site's own
	 * events are left out. Timed events always block, like in calendar feeds; an all-day event
	 * blocks only when it is marked "busy".
	 *
	 * @param array<mixed> $items Events from the API.
	 * @param DateTimeZone $tz    Time zone of all-day events.
	 * @return list<array{0: int, 1: int, uid: string}>
	 */
	public static function from_items( array $items, DateTimeZone $tz ): array {
		$busy = array();
		foreach ( $items as $e ) {
			if ( ! is_array( $e ) || 'cancelled' === ( $e['status'] ?? '' ) || ! empty( $e['extendedProperties']['private']['shootbook'] ) ) {
				continue;
			}
			$allday = isset( $e['start']['date'] );
			if ( $allday && 'transparent' === ( $e['transparency'] ?? '' ) ) {
				continue;
			}
			try {
				if ( $allday ) {
					$s = ( new DateTime( (string) $e['start']['date'], $tz ) )->getTimestamp();
					$f = ( new DateTime( (string) ( $e['end']['date'] ?? $e['start']['date'] ), $tz ) )->getTimestamp();
				} else {
					$s = ( new DateTime( (string) $e['start']['dateTime'] ) )->getTimestamp();
					$f = ( new DateTime( (string) ( $e['end']['dateTime'] ?? $e['start']['dateTime'] ) ) )->getTimestamp();
				}
			} catch ( Exception $ex ) {
				continue;
			}
			if ( $f > $s ) {
				$busy[] = array(
					$s,
					$f,
					'uid' => (string) ( $e['iCalUID'] ?? '' ),
				);
			}
		}
		return $busy;
	}
}
