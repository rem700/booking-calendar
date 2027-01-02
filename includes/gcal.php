<?php
/**
 * Google Calendar sync through the Google Calendar API.
 *
 * Bookings → Google: a confirmed booking becomes an event in the chosen calendar; a new time
 * moves it; declining, deleting or moving the request to the bin removes it. Requests that
 * wait for an answer can go there too, marked with "?". A change that Google did not take
 * (no network, an error) is tried again every hour.
 *
 * Google → bookings: the events of the chosen calendar are busy time on the site, read
 * straight from Google. The site's own events are left out, so they do not count twice.
 *
 * Each site uses its own OAuth client from Google Cloud. The keys are kept in their own
 * option, never in the Shootbook settings export.
 *
 * @package Shootbook
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BKB_GCAL_API', 'https://www.googleapis.com/calendar/v3/' );
define( 'BKB_GCAL_SCOPES', 'https://www.googleapis.com/auth/calendar.events https://www.googleapis.com/auth/calendar.calendarlist.readonly' );

/* ---------- settings ---------- */

/**
 * One value of the account, or all of them.
 *
 * @param mixed $key The value, or null for all.
 * @return mixed
 */
function bkb_gcal_get( $key = null ) {
	return bkb_service_of( Shootbook\WordPress\OptionGoogleAccount::class )->get( $key );
}

/**
 * Changes values of the account.
 *
 * @param mixed $data Values to change.
 * @return void
 */
function bkb_gcal_set( $data ) {
	bkb_service_of( Shootbook\WordPress\OptionGoogleAccount::class )->set( (array) $data );
}

/**
 * Whether an account and a calendar are chosen.
 *
 * @return bool
 */
function bkb_gcal_connected() {
	return bkb_service_of( Shootbook\WordPress\OptionGoogleAccount::class )->connected();
}

/**
 * The address Google sends the owner back to after signing in. It goes into the OAuth client in Google Cloud.
 *
 * @return string
 */
function bkb_gcal_redirect_uri() {
	return Shootbook\WordPress\Google\GoogleSignIn::redirect_uri();
}

/* ---------- calls ---------- */

/**
 * A fresh access token, renewed with the refresh token when the old one is about to end.
 *
 * @return string|WP_Error
 */
function bkb_gcal_token() {
	return bkb_service_of( Shootbook\WordPress\Google\GoogleClient::class )->token();
}

/**
 * A call to Google's token endpoint with the site's client.
 *
 * @param mixed $args Arguments.
 * @return array<string, mixed>|WP_Error
 */
function bkb_gcal_oauth( $args ) {
	return bkb_service_of( Shootbook\WordPress\Google\GoogleClient::class )->oauth( (array) $args );
}

/**
 * A call to the Calendar API.
 *
 * @param string                    $method GET, POST, PATCH or DELETE.
 * @param string                    $path   Path after /calendar/v3/.
 * @param array<string, int|string> $query  Query arguments.
 * @param array<string, mixed>|null $body   JSON body.
 * @return array<string, mixed>|WP_Error The answer; the error code is the HTTP status for Google's errors.
 */
function bkb_gcal_call( $method, $path, $query = array(), $body = null ) {
	return bkb_service_of( Shootbook\WordPress\Google\GoogleClient::class )->request( (string) $method, (string) $path, (array) $query, $body );
}

/**
 * Path of the events of a calendar; the chosen one by default.
 *
 * @param mixed $cal Calendar ID.
 * @return string
 */
function bkb_gcal_cal_path( $cal = null ) {
	return bkb_service_of( Shootbook\WordPress\OptionGoogleAccount::class )->events_path( $cal );
}

/* ---------- signing in ---------- */

/**
 * Where the "Sign in with Google" button leads.
 *
 * @return string
 */
function bkb_gcal_auth_url() {
	return bkb_service_of( Shootbook\WordPress\Google\GoogleSignIn::class )->url();
}

/**
 * Back to the Google Calendar page with a notice.
 *
 * @param mixed $msg Code of the notice.
 * @param mixed $err The error, if any.
 * @return never
 */
function bkb_gcal_back( $msg, $err = '' ) {
	Shootbook\WordPress\Google\GoogleSignIn::back( (string) $msg, (string) $err );
}

/**
 * Calendars the account can write to: array( array( id, summary, primary ), … ).
 *
 * @return list<array{id: string, summary: string, primary: bool}>|WP_Error
 */
function bkb_gcal_calendars() {
	return bkb_service_of( Shootbook\WordPress\Google\GoogleClient::class )->calendars();
}

/**
 * Switch to a calendar and send all current bookings there. Events in the old calendar are removed when they are touched.
 *
 * @param mixed $id   Calendar ID.
 * @param mixed $name Its name.
 * @return void
 */
function bkb_gcal_use_calendar( $id, $name ) {
	bkb_service_of( Shootbook\WordPress\Google\GoogleSignIn::class )->use_calendar( (string) $id, (string) $name );
}

/**
 * Gives the access back to Google and forgets the keys of the account.
 *
 * @return void
 */
function bkb_gcal_disconnect() {
	bkb_service_of( Shootbook\WordPress\Google\GoogleSignIn::class )->disconnect();
}

/* ---------- bookings → Google ---------- */

/**
 * Whether a booking should be in Google now.
 *
 * @param mixed $id Booking ID.
 * @return bool
 */
function bkb_gcal_wants( $id ) {
	return bkb_service_of( Shootbook\WordPress\Google\BookingEvents::class )->wants( (int) $id );
}

/**
 * The event of the booking.
 *
 * @param mixed $id Booking ID.
 * @return array<string, mixed>
 */
function bkb_gcal_event_body( $id ) {
	return bkb_service_of( Shootbook\WordPress\Google\BookingEvents::class )->body( (int) $id );
}

/**
 * Put one booking into Google as it is now: add, change or remove its event.
 *
 * @param mixed $id Booking ID.
 * @return true|WP_Error
 */
function bkb_gcal_push( $id ) {
	return bkb_service_of( Shootbook\WordPress\Google\GoogleQueue::class )->push( (int) $id );
}

/**
 * Notes a failed call at the booking.
 *
 * @param mixed    $id Request id.
 * @param WP_Error $e E.
 * @return mixed
 */
function bkb_gcal_failed( $id, WP_Error $e ) {
	( new Shootbook\WordPress\MetaEventLinks() )->failed( (int) $id, $e->get_error_message() );
	bkb_gcal_set( array( 'last_error' => $e->get_error_message() ) );
	return $e;
}

/**
 * Mark every booking that should be in Google, or still has an event there, to be sent again.
 *
 * @return int
 */
function bkb_gcal_mark_all() {
	return Shootbook\WordPress\Google\GoogleQueue::mark_all();
}

/**
 * Bookings waiting to be sent: IDs.
 *
 * @param mixed $limit How many at most.
 * @return list<int>
 */
function bkb_gcal_dirty_ids( $limit = 50 ) {
	return Shootbook\WordPress\Google\GoogleQueue::waiting( (int) $limit );
}

/**
 * Send what is waiting; stops at the first network error so a broken connection is not hammered.
 *
 * @param mixed $limit How many at most.
 * @return int
 */
function bkb_gcal_push_dirty( $limit = 50 ) {
	return bkb_service_of( Shootbook\WordPress\Google\GoogleQueue::class )->send_waiting( (int) $limit );
}

/*
 * Every change that matters — a status, a time, a location — is collected during the page
 * load and sent once at the end, whichever screen or add-on made it.
 */
/**
 * Sends the booking at the end of the page load.
 *
 * @param mixed $id Booking ID.
 * @return void
 */
function bkb_gcal_queue( $id ) {
	bkb_service_of( Shootbook\WordPress\Google\GoogleQueue::class )->add( (int) $id );
}

/**
 * Sends the changes of this page load.
 *
 * @return void
 */
function bkb_gcal_flush_queue() {
	bkb_service_of( Shootbook\WordPress\Google\GoogleQueue::class )->flush();
}

/**
 * Notices a new status, time, location, service or name of a request.
 *
 * @param mixed $mid Id of the meta row.
 * @param mixed $id  Booking ID.
 * @param mixed $key Meta key.
 * @return void
 */
function bkb_gcal_meta_changed( $mid, $id, $key ) {
	bkb_service_of( Shootbook\WordPress\Google\GoogleQueue::class )->meta_changed( $mid, (int) $id, (string) $key );
}
/* ---------- Google → busy time ---------- */

/**
 * Makes the kept busy times old, so they are read from Google again.
 *
 * @return void
 */
function bkb_gcal_busy_flush() {
	bkb_service_of( Shootbook\WordPress\OptionGoogleAccount::class )->forget_busy();
}

/**
 * Busy intervals from the chosen calendar between two moments, kept for 2 minutes.
 * When Google cannot be reached, the last answer for the same window is used.
 *
 * @param mixed $from Start, Unix time.
 * @param mixed $to   End, Unix time.
 * @return array<int, array<int|string, mixed>>
 */
function bkb_gcal_busy( $from, $to ) {
	return bkb_service_of( Shootbook\WordPress\Google\GoogleBusyTimes::class )->between( (int) $from, (int) $to );
}

/**
 * Whether an iCal address is the one of the calendar that is read through the API: such an
 * address shows changes hours late, so a removed request would still block its time.
 *
 * @param string $url Address.
 * @return bool
 */
function bkb_gcal_is_own_feed( string $url ): bool {
	return bkb_service_of( Shootbook\WordPress\Google\GoogleBusyTimes::class )->is_own_feed( $url );
}
