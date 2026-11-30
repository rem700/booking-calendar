<?php
/**
 * Reader of iCal calendars.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Calendar;

use DateTime;
use DateTimeZone;
use Exception;

/**
 * A minimal iCal (ICS) reader: busy intervals within a window.
 *
 * Supports DTSTART/DTEND/DURATION (UTC, TZID, floating, all-day), RRULE (DAILY/WEEKLY/MONTHLY/YEARLY
 * with INTERVAL, COUNT, UNTIL, BYDAY for WEEKLY), EXDATE, RECURRENCE-ID overrides,
 * STATUS:CANCELLED and TRANSP:TRANSPARENT (ignored as free).
 */
final class IcsReader {

	/**
	 * Sets up the reader.
	 *
	 * @param DateTimeZone $timezone Time zone for floating times and all-day events.
	 */
	public function __construct( private readonly DateTimeZone $timezone ) {
	}

	/**
	 * Busy intervals of a calendar between two Unix times: array( start, end, 'uid' => UID ).
	 *
	 * @param string $ics  The calendar.
	 * @param int    $from Start of the window.
	 * @param int    $to   End of the window.
	 * @return list<array{0: int, 1: int, uid: string}>
	 */
	public function busy( string $ics, int $from, int $to ): array {
		$tz    = $this->timezone;
		$ics   = str_replace( array( "\r\n", "\r" ), "\n", $ics );
		$ics   = (string) preg_replace( "/\n[ \t]/", '', $ics );
		$lines = explode( "\n", $ics );

		$events = array();
		$ev     = null;
		foreach ( $lines as $line ) {
			if ( 'BEGIN:VEVENT' === $line ) {
				$ev = new IcsEvent();
				continue;
			}
			if ( 'END:VEVENT' === $line ) {
				if ( $ev ) {
					$events[] = $ev;
				}
				$ev = null;
				continue;
			}
			if ( null === $ev || ! str_contains( $line, ':' ) ) {
				continue;
			}
			[ $left, $value ] = explode( ':', $line, 2 );
			$parts            = explode( ';', $left );
			$name             = strtoupper( (string) array_shift( $parts ) );
			$params           = array();
			foreach ( $parts as $p ) {
				if ( str_contains( $p, '=' ) ) {
					[ $k, $v ]                  = explode( '=', $p, 2 );
					$params[ strtoupper( $k ) ] = $v;
				}
			}
			switch ( $name ) {
				case 'DTSTART':
					$ev->start = self::parse_dt( $value, $params, $tz );
					break;
				case 'DTEND':
					$ev->end = self::parse_dt( $value, $params, $tz );
					break;
				case 'RECURRENCE-ID':
					$ev->recurrence_id = self::parse_dt( $value, $params, $tz );
					break;
				case 'DURATION':
					$ev->duration = self::duration( $value );
					break;
				case 'RRULE':
					$ev->rrule = $value;
					break;
				case 'EXDATE':
					foreach ( explode( ',', $value ) as $x ) {
						$d = self::parse_dt( $x, $params, $tz );
						if ( $d ) {
							$ev->exdate[] = $d[0];
						}
					}
					break;
				case 'UID':
					$ev->uid = $value;
					break;
				case 'STATUS':
					$ev->status = strtoupper( $value );
					break;
				case 'TRANSP':
					$ev->transp = strtoupper( $value );
					break;
			}
		}

		// Overridden occurrences (RECURRENCE-ID) are removed from the master series.
		$overridden = array();
		foreach ( $events as $e ) {
			if ( $e->recurrence_id && ! empty( $e->uid ) ) {
				$overridden[ $e->uid ][] = $e->recurrence_id[0];
			}
		}

		$busy = array();
		foreach ( $events as $e ) {
			if ( ! $e->start || 'CANCELLED' === $e->status ) {
				continue;
			}
			[ $start, $allday ] = $e->start;
			// Timed events always block; an all-day event blocks only when marked "busy".
			if ( $allday && 'TRANSPARENT' === $e->transp ) {
				continue;
			}
			if ( $e->end ) {
				$len = $e->end[0] - $start;
			} elseif ( ! empty( $e->duration ) ) {
				$len = $e->duration;
			} else {
				$len = $allday ? 86400 : 0;
			}
			if ( $len <= 0 ) {
				continue;
			}
			$skip = $e->exdate;
			if ( ! $e->recurrence_id && ! empty( $e->uid ) && isset( $overridden[ $e->uid ] ) ) {
				$skip = array_merge( $skip, $overridden[ $e->uid ] );
			}
			$starts = empty( $e->rrule ) || $e->recurrence_id ? array( $start ) : self::expand( $start, $e->rrule, $to, $tz );
			foreach ( $starts as $s ) {
				if ( in_array( $s, $skip, true ) ) {
					continue;
				}
				$end = $s + $len;
				if ( $end > $from && $s < $to ) {
					$busy[] = array(
						$s,
						$end,
						'uid' => $e->uid,
					);
				}
			}
		}
		return $busy;
	}

	/**
	 * A date or date-time value as array( Unix time, whether it is a whole day ), or null.
	 *
	 * @param string                $value      Like 20261203T120000Z, 20261203T120000 or 20261203.
	 * @param array<string, string> $params     Parameters of the property (VALUE, TZID).
	 * @param DateTimeZone          $tz_default Time zone for floating times and days.
	 * @return array{0: int, 1: bool}|null
	 */
	public static function parse_dt( string $value, array $params, DateTimeZone $tz_default ): ?array {
		$is_date = ( isset( $params['VALUE'] ) && 'DATE' === strtoupper( $params['VALUE'] ) ) || preg_match( '/^\d{8}$/', $value );
		try {
			if ( $is_date ) {
				$dt = DateTime::createFromFormat( '!Ymd', substr( $value, 0, 8 ), $tz_default );
				return $dt ? array( $dt->getTimestamp(), true ) : null;
			}
			if ( str_ends_with( $value, 'Z' ) ) {
				$dt = DateTime::createFromFormat( 'Ymd\THis\Z', $value, new DateTimeZone( 'UTC' ) );
			} else {
				$tz = $tz_default;
				if ( ! empty( $params['TZID'] ) ) {
					try {
						$tz = new DateTimeZone( trim( $params['TZID'], '"' ) );
					} catch ( Exception $e ) {
						$tz = $tz_default;
					}
				}
				$dt = DateTime::createFromFormat( 'Ymd\THis', substr( $value, 0, 15 ), $tz );
			}
			return $dt ? array( $dt->getTimestamp(), false ) : null;
		} catch ( Exception $e ) {
			return null;
		}
	}

	/**
	 * A duration like PT1H30M in seconds; 0 when it can not be read.
	 *
	 * @param string $d Duration.
	 */
	public static function duration( string $d ): int {
		if ( ! preg_match( '/^([+-])?P(?:(\d+)W)?(?:(\d+)D)?(?:T(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?)?$/', $d, $m ) ) {
			return 0;
		}
		$s = ( (int) ( $m[2] ?? 0 ) ) * 604800 + ( (int) ( $m[3] ?? 0 ) ) * 86400 + ( (int) ( $m[4] ?? 0 ) ) * 3600 + ( (int) ( $m[5] ?? 0 ) ) * 60 + (int) ( $m[6] ?? 0 );
		return ( isset( $m[1] ) && '-' === $m[1] ) ? -$s : $s;
	}

	/**
	 * Start times of a repeating event up to $until_ts.
	 *
	 * @param int          $start    First start.
	 * @param string       $rrule    The RRULE value.
	 * @param int          $until_ts Last start that is needed.
	 * @param DateTimeZone $tz       Time zone the event repeats in.
	 * @return list<int>
	 */
	public static function expand( int $start, string $rrule, int $until_ts, DateTimeZone $tz ): array {
		$r = array();
		foreach ( explode( ';', $rrule ) as $kv ) {
			if ( false !== strpos( $kv, '=' ) ) {
				list( $k, $v )         = explode( '=', $kv, 2 );
				$r[ strtoupper( $k ) ] = $v;
			}
		}
		$freq     = isset( $r['FREQ'] ) ? strtoupper( $r['FREQ'] ) : '';
		$interval = max( 1, (int) ( $r['INTERVAL'] ?? 1 ) );
		$count    = isset( $r['COUNT'] ) ? (int) $r['COUNT'] : 0;
		$until    = $until_ts;
		if ( ! empty( $r['UNTIL'] ) ) {
			$u = self::parse_dt( $r['UNTIL'], array(), $tz );
			if ( $u ) {
				$until = min( $until_ts, $u[0] + ( $u[1] ? 86399 : 0 ) );
			}
		}
		$map   = array(
			'MO' => 1,
			'TU' => 2,
			'WE' => 3,
			'TH' => 4,
			'FR' => 5,
			'SA' => 6,
			'SU' => 7,
		);
		$byday = array();
		if ( ! empty( $r['BYDAY'] ) ) {
			foreach ( explode( ',', $r['BYDAY'] ) as $d ) {
				$d = strtoupper( substr( $d, -2 ) );
				if ( isset( $map[ $d ] ) ) {
					$byday[] = $map[ $d ];
				}
			}
		}
		$out   = array();
		$dt    = ( new DateTime( '@' . $start ) )->setTimezone( $tz );
		$n     = 0;
		$guard = 0;
		if ( 'WEEKLY' === $freq && $byday ) {
			$week = clone $dt;
			$week->modify( '-' . ( (int) $week->format( 'N' ) - 1 ) . ' days' );
			while ( $guard++ < 600 ) {
				foreach ( $byday as $wd ) {
					$c = clone $week;
					$c->modify( '+' . ( $wd - 1 ) . ' days' );
					$c->setTime( (int) $dt->format( 'H' ), (int) $dt->format( 'i' ), (int) $dt->format( 's' ) );
					$ts = $c->getTimestamp();
					if ( $ts < $start ) {
						continue;
					}
					if ( $ts > $until || ( $count && $n >= $count ) ) {
						return $out;
					}
					$out[] = $ts;
					++$n;
				}
				$week->modify( '+' . $interval . ' weeks' );
			}
			return $out;
		}
		$step = array(
			'DAILY'   => '+' . $interval . ' days',
			'WEEKLY'  => '+' . $interval . ' weeks',
			'MONTHLY' => '+' . $interval . ' months',
			'YEARLY'  => '+' . $interval . ' years',
		);
		if ( ! isset( $step[ $freq ] ) ) {
			return array( $start );
		}
		while ( $guard++ < 2000 ) {
			$ts = $dt->getTimestamp();
			if ( $ts > $until || ( $count && $n >= $count ) ) {
				break;
			}
			$out[] = $ts;
			++$n;
			$dt->modify( $step[ $freq ] );
		}
		return $out;
	}
}
