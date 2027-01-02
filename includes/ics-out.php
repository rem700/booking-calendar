<?php
/**
 * Bookings as iCal: a private feed with the confirmed bookings for any calendar app,
 * and a .ics file attached to the client's e-mail when a booking is confirmed or cancelled.
 *
 * @package Shootbook
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The same UID in the feed and in the client's file, so a calendar app sees one event.
 *
 * @param mixed $id Booking id.
 * @return string
 */
function bkb_ics_uid( $id ) {
	return Shootbook\WordPress\Booking\BookingIcs::uid( (int) $id );
}

/**
 * Whether a UID belongs to a booking of this site (such events are not busy time from outside).
 *
 * @param mixed $uid UID of the event.
 * @return bool
 */
function bkb_ics_is_own_uid( $uid ) {
	return Shootbook\WordPress\Booking\BookingIcs::is_own_uid( (string) $uid );
}

/**
 * Whether an event of a calendar feed is one of this site's bookings, sent there by the feed or by Google sync.
 *
 * @param mixed $uid UID of the event.
 * @return bool
 */
function bkb_is_own_event( $uid ) {
	return bkb_service_of( Shootbook\WordPress\Booking\BookingIcs::class )->is_own( (string) $uid );
}

/**
 * See Shootbook\Calendar\IcsWriter::escape().
 *
 * @param mixed $s S.
 * @return string
 */
function bkb_ics_escape( $s ) {
	return Shootbook\Calendar\IcsWriter::escape( (string) $s );
}

/**
 * Folds lines longer than 75 bytes, as RFC 5545 asks.
 *
 * @param mixed $line Line.
 * @return string
 */
function bkb_ics_fold( $line ) {
	return Shootbook\Calendar\IcsWriter::fold( (string) $line );
}

/**
 * One VEVENT.
 *
 * @param array<string, mixed> $b      Booking from bkb_get().
 * @param string               $title  SUMMARY.
 * @param string               $text   DESCRIPTION.
 * @param bool                 $cancel Write it as cancelled.
 * @return list<string>
 */
function bkb_ics_event( $b, $title, $text, $cancel = false ) {
	return bkb_service_of( Shootbook\WordPress\Booking\BookingIcs::class )->event( (array) $b, (string) $title, (string) $text, (bool) $cancel );
}

/**
 * A calendar with the events.
 *
 * @param mixed $events The events.
 * @param mixed $method PUBLISH or CANCEL.
 * @param mixed $name   Name of the calendar.
 * @return string
 */
function bkb_ics_calendar( $events, $method = 'PUBLISH', $name = '' ) {
	return Shootbook\WordPress\Booking\BookingIcs::calendar( (array) $events, (string) $method, (string) $name );
}

/* ---------- the feed ---------- */

/**
 * The secret part of the feed address; made on first use, a new one makes the old address stop working.
 *
 * @param mixed $renew Make a new one.
 * @return string
 */
function bkb_feed_key( $renew = false ) {
	return Shootbook\WordPress\Booking\BookingFeed::key( (bool) $renew );
}

/**
 * The address of the feed.
 *
 * @return string
 */
function bkb_feed_url() {
	return Shootbook\WordPress\Booking\BookingFeed::url();
}

/**
 * Confirmed bookings from 60 days ago on, as one calendar.
 *
 * @return string
 */
function bkb_feed_ics() {
	return bkb_service_of( Shootbook\WordPress\Booking\BookingFeed::class )->ics();
}

/* ---------- the client's file ---------- */

/**
 * A file for the client's e-mail: the booking when it is confirmed, a cancellation when a
 * booking that was confirmed is declined. Returns a path to attach, or ''.
 *
 * @param mixed $id   Booking id.
 * @param mixed $type Kind of the e-mail.
 * @param mixed $lang Language code.
 * @return string
 */
function bkb_client_ics_file( $id, $type, $lang ) {
	return bkb_service_of( Shootbook\WordPress\Booking\BookingIcs::class )->client_file( (int) $id, (string) $type, (string) $lang );
}

/**
 * Removes the file after the e-mail is sent.
 *
 * @param mixed $file Full path of the file, or an empty string.
 * @return void
 */
function bkb_client_ics_cleanup( $file ) {
	Shootbook\WordPress\Booking\BookingIcs::remove_file( (string) $file );
}
