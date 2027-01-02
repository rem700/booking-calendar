<?php
/**
 * Calendar feeds (iCal) with busy time: downloading with a cache. Reading is in Shootbook\Calendar\IcsReader.
 *
 * @package Shootbook
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The calendar as text; the last good copy when it cannot be downloaded.
 *
 * @param mixed $url Address.
 * @return string
 */
function bkb_ics_fetch( $url ) {
	return bkb_service_of( Shootbook\WordPress\IcsFeeds::class )->fetch( (string) $url );
}

/**
 * See Shootbook\Calendar\IcsReader::parse_dt().
 *
 * @param mixed $value Value.
 * @param mixed $params Params.
 * @param mixed $tz_default Tz default.
 * @return array{0: int, 1: bool}|null
 */
function bkb_ics_parse_dt( $value, $params, $tz_default ) {
	return Shootbook\Calendar\IcsReader::parse_dt( (string) $value, (array) $params, $tz_default );
}

/**
 * See Shootbook\Calendar\IcsReader::duration().
 *
 * @param mixed $d D.
 * @return int
 */
function bkb_ics_duration( $d ) {
	return Shootbook\Calendar\IcsReader::duration( (string) $d );
}

/**
 * Busy intervals of a calendar within a window: array( start, end, 'uid' => UID ).
 *
 * @param mixed $ics  The calendar.
 * @param mixed $from Start, Unix time.
 * @param mixed $to   End, Unix time.
 * @return list<array<int|string, mixed>>
 */
function bkb_ics_busy( $ics, $from, $to ) {
	return Shootbook\WordPress\IcsFeeds::busy( (string) $ics, (int) $from, (int) $to );
}

/**
 * See Shootbook\Calendar\IcsReader::expand().
 *
 * @param mixed $start Start.
 * @param mixed $rrule Rrule.
 * @param mixed $until_ts Until ts.
 * @param mixed $tz Tz.
 * @return list<int>
 */
function bkb_ics_expand( $start, $rrule, $until_ts, $tz ) {
	return Shootbook\Calendar\IcsReader::expand( (int) $start, (string) $rrule, (int) $until_ts, $tz );
}
