<?php
/**
 * iCal feeds with busy time: downloading with a cache. Reading is in Shootbook\Calendar\IcsReader.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bkb_ics_fetch( $url ) {
	if ( ! $url ) {
		return '';
	}
	$key    = 'bkb_ics_' . md5( $url );
	$cached = get_transient( $key );
	if ( false !== $cached ) {
		return $cached;
	}
	$res = wp_safe_remote_get( $url, array( 'timeout' => 15 ) );
	if ( is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ) {
		$stale = get_option( $key . '_stale', '' );
		return $stale;
	}
	$body = (string) wp_remote_retrieve_body( $res );
	set_transient( $key, $body, 5 * MINUTE_IN_SECONDS );
	update_option( $key . '_stale', $body, false );
	return $body;
}

function bkb_ics_parse_dt( $value, $params, $tz_default ) {
	return Shootbook\Calendar\IcsReader::parse_dt( (string) $value, (array) $params, $tz_default );
}

function bkb_ics_duration( $d ) {
	return Shootbook\Calendar\IcsReader::duration( (string) $d );
}

/** Busy intervals of a calendar within a window: array( start, end, 'uid' => UID ). */
function bkb_ics_busy( $ics, $from, $to ) {
	return ( new Shootbook\Calendar\IcsReader( wp_timezone() ) )->busy( (string) $ics, (int) $from, (int) $to );
}

function bkb_ics_expand( $start, $rrule, $until_ts, $tz ) {
	return Shootbook\Calendar\IcsReader::expand( (int) $start, (string) $rrule, (int) $until_ts, $tz );
}
