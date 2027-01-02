<?php
/**
 * Public functions of the plugin: core.
 *
 * @package Shootbook
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- requests storage (private post type) ---------- */

/**
 * Confirmed requests from a day before $from to $to, as busy intervals array( start, end, 'loc' => location ).
 *
 * @param mixed $from From.
 * @param mixed $to To.
 * @return list<array<int|string, mixed>>
 */
function bkb_requests_in( $from, $to ) {
	return bkb_service_of( Shootbook\Booking\BookingRepository::class )->busy_between( (int) $from, (int) $to );
}

/* ---------- availability ---------- */

/**
 * Addresses of the calendars.
 *
 * @return array<int, string>
 */
function bkb_ics_urls() {
	return bkb_service_of( Shootbook\WordPress\IcsFeeds::class )->urls();
}

/**
 * Busy intervals between two Unix times.
 *
 * @param mixed $from Start, Unix time.
 * @param mixed $to   End, Unix time.
 * @return array<int, array<int|string, mixed>>
 */
function bkb_busy( $from, $to ) {
	return bkb_service_of( Shootbook\WordPress\SiteBusyTimes::class )->between( (int) $from, (int) $to );
}

/**
 * Whether [$s, $e) can take one more booking.
 * Calendar events and intervals added through the bkb_busy filter block every location.
 * Requests block every location too, unless locations are booked separately: then only
 * requests in $loc count (and requests without a location), up to the location's capacity.
 *
 * @param mixed $s S.
 * @param mixed $e E.
 * @param mixed $busy Busy.
 * @param mixed $loc Loc.
 * @return bool
 */
function bkb_is_free( $s, $e, $busy, $loc = '' ) {
	return bkb_service_of( Shootbook\Schedule\Slots::class )->is_free( (int) $s, (int) $e, array_values( (array) $busy ), (string) $loc );
}

/**
 * The largest number of intervals that overlap at one moment.
 *
 * @param mixed $list List.
 * @return int
 */
function bkb_max_overlap( $list ) {
	return Shootbook\Schedule\Availability::max_overlap( Shootbook\Schedule\Slots::intervals( array_values( (array) $list ) ) );
}

/**
 * See Shootbook\Schedule\SlotFinder::at().
 *
 * @param DateTime $d D.
 * @param mixed    $hours Hours.
 * @return int
 */
function bkb_at( DateTime $d, $hours ) {
	return Shootbook\Schedule\SlotFinder::at( DateTimeImmutable::createFromMutable( $d ), (float) $hours );
}

/**
 * Free start times for a month: array( 'Y-m-d' => array( 'H:i', … ) ).
 *
 * @param mixed $ym Ym.
 * @param mixed $hours Hours.
 * @param mixed $loc Loc.
 * @return array<string, list<string>>
 */
function bkb_month_slots( $ym, $hours, $loc = '' ) {
	return bkb_service_of( Shootbook\Schedule\Slots::class )->month( (string) $ym, (float) $hours, (string) $loc );
}

/* ---------- price ---------- */

/**
 * The price of a booking from the prices in the settings, or null when neither the package nor the chosen service has one.
 * A package with a price replaces the price per hour; options are added on top in both cases.
 * Price rules change the price by the day, the time, the location and the length (PriceCalculator).
 * Then the price shown in the form, if any, comes from a script on the site (bkb.setPrice).
 *
 * @param mixed  $service  Service id.
 * @param mixed  $hours    Length in hours.
 * @param mixed  $opts     Chosen options by id.
 * @param mixed  $pack     Package id, or ''.
 * @param string $date     The day, YYYY-MM-DD, or ''.
 * @param string $time     The start, HH:MM, or '' when the request has no time.
 * @param string $location Location id, or ''.
 * @return float|null
 */
function bkb_price_amount( $service, $hours, $opts, $pack = '', $date = '', $time = '', $location = '' ) {
	return bkb_service_of( Shootbook\Pricing\Prices::class )->amount( (string) $service, (float) $hours, (array) $opts, (string) $pack, (string) $date, (string) $time, (string) $location );
}

/**
 * 1 234 €, € 1 234 or 1 234.50 €, with the site's number format.
 *
 * @param mixed $amount Amount.
 * @return string
 */
function bkb_format_price( $amount ) {
	return bkb_service_of( Shootbook\WordPress\SiteMoneyFormat::class )->format( (float) $amount );
}

/* ---------- sending a request (REST routes: Shootbook\\Http) ---------- */

/**
 * A database lock shared by all PHP processes of the site; waits up to 10 seconds.
 *
 * @return bool
 */
function bkb_lock() {
	return bkb_service_of( Shootbook\Booking\Lock::class )->acquire();
}

/**
 * See Shootbook\Booking\Lock::release().
 *
 * @return void
 */
function bkb_unlock() {
	bkb_service_of( Shootbook\Booking\Lock::class )->release();
}

/**
 * One line of text without tags, cut to a length.
 *
 * @param mixed $v   The value.
 * @param mixed $max The most characters.
 * @return string
 */
function bkb_clean( $v, $max = 200 ) {
	return Shootbook\WordPress\Settings\Clean::line( $v, (int) $max );
}

/**
 * POST /bk-booking/v1/request.
 *
 * @param WP_REST_Request $r The request.
 * @return WP_REST_Response|WP_Error
 */
function bkb_handle_request( WP_REST_Request $r ) {
	return Shootbook\WordPress\WordPressRoutes::answer( bkb_service_of( Shootbook\Http\RequestController::class )->handle( Shootbook\WordPress\WordPressRoutes::request( $r ) ) );
}

/**
 * Adds an address of the plugin's API under /bk-booking/v1/ (Shootbook\Core\Api\Routes). Call it on "rest_api_init".
 *
 * @param string   $method     GET or POST.
 * @param string   $path       Like "/feed".
 * @param callable $handler    Gets a Shootbook\Core\Api\ApiRequest, returns a Shootbook\Core\Api\ApiResponse.
 * @param string   $capability The capability the user needs; '' for everybody.
 */
function bkb_api_route( $method, $path, $handler, $capability = '' ): void {
	bkb_service_of( Shootbook\Core\Api\Routes::class )->add( (string) $method, (string) $path, $handler, (string) $capability );
}

/* ---------- a request as an array (also reads requests saved by version 1) ---------- */

/**
 * See Shootbook\Booking\BookingRepository::get().
 *
 * @param mixed $id Request id.
 * @return array<string, mixed>
 */
function bkb_get( $id ) {
	return bkb_service_of( Shootbook\Booking\BookingRepository::class )->get( (int) $id );
}

/**
 * Lines describing the booking, in a language: array( array( label, value ), … ).
 *
 * @param mixed $b            The booking.
 * @param mixed $lang         Language code.
 * @param mixed $with_contact Whether to add the contacts.
 * @return array<int, array{0: string, 1: string}>
 */
function bkb_summary_lines( $b, $lang, $with_contact = false ) {
	return bkb_service_of( Shootbook\WordPress\Booking\BookingSummary::class )->lines( (array) $b, (string) $lang, (bool) $with_contact );
}

/**
 * The name of a field in a language: the form's own one, or the usual text.
 *
 * @param array<string, mixed> $fields  The fields of the form.
 * @param string               $name    One of phone, slang, details and the like.
 * @param string               $lang    The language.
 * @param string               $usual   The usual text.
 */
function bkb_field_label( $fields, $name, $lang, $usual ): string {
	return Shootbook\WordPress\Form\FormConfig::label( (array) $fields, (string) $name, (string) $lang, (string) $usual );
}

/**
 * The fields of a form in their order, as its script draws them.
 *
 * @param array<string, mixed> $f    The fields of the form.
 * @param array<string, mixed> $t    The texts of the form.
 * @param string               $lang The language.
 * @return list<array<string, mixed>>
 */
function bkb_front_fields( $f, $t, $lang ): array {
	return Shootbook\WordPress\Form\FormConfig::fields( (array) $f, (array) $t, (string) $lang );
}

/**
 * The first and the last day a request may ask for, YYYY-MM-DD, by the lead and horizon days.
 *
 * @return array{0: string, 1: string}
 */
function bkb_request_days(): array {
	return bkb_service_of( Shootbook\WordPress\Form\FormConfig::class )->request_days();
}

/**
 * A request sent without a time (layout "request"), whose time the owner has not set yet.
 *
 * @param mixed $b The booking.
 */
function bkb_is_flex( $b ): bool {
	return Shootbook\WordPress\Booking\BookingSummary::is_flex( $b );
}

/**
 * The name of a session language in a language of the site.
 *
 * @param mixed $id   Language code.
 * @param mixed $lang Language of the text.
 * @param mixed $form The code of the booking's form.
 * @return string
 */
function bkb_slang_label( $id, $lang, $form = '' ) {
	return bkb_service_of( Shootbook\WordPress\Booking\BookingSummary::class )->session_language( $id, (string) $lang, $form );
}

/**
 * The same lines as one text.
 *
 * @param mixed $b            The booking.
 * @param mixed $lang         Language code.
 * @param mixed $with_contact Whether to add the contacts.
 * @return string
 */
function bkb_summary( $b, $lang, $with_contact = false ) {
	return bkb_service_of( Shootbook\WordPress\Booking\BookingSummary::class )->text( (array) $b, (string) $lang, (bool) $with_contact );
}

/* ---------- calendar links ---------- */

/**
 * A link that adds the booking to Google Calendar.
 *
 * @param mixed $title   Title of the event.
 * @param mixed $b       The booking.
 * @param mixed $details Text of the event.
 * @return string
 */
function bkb_gcal_url( $title, $b, $details ) {
	return bkb_service_of( Shootbook\WordPress\Booking\BookingSummary::class )->google_link( (string) $title, (array) $b, (string) $details );
}

/**
 * The link for the client.
 *
 * @param mixed $b    The booking.
 * @param mixed $lang Language code.
 * @return string
 */
function bkb_gcal_client( $b, $lang ) {
	return bkb_service_of( Shootbook\WordPress\Booking\BookingSummary::class )->client_link( (array) $b, (string) $lang );
}

/**
 * The title of a booking in the team's calendar.
 *
 * @param mixed $b The booking.
 * @return string
 */
function bkb_gcal_title( $b ) {
	return bkb_service_of( Shootbook\WordPress\Booking\BookingSummary::class )->team_title( (array) $b );
}

/**
 * The text of a booking in the team's calendar: the details, the message and a link to the request.
 *
 * @param mixed $b The booking.
 * @return string
 */
function bkb_gcal_text( $b ) {
	return bkb_service_of( Shootbook\WordPress\Booking\BookingSummary::class )->team_text( (array) $b );
}

/**
 * The link for the team.
 *
 * @param mixed $b The booking.
 * @return string
 */
function bkb_gcal_link( $b ) {
	return bkb_service_of( Shootbook\WordPress\Booking\BookingSummary::class )->team_link( (array) $b );
}

/* ---------- emails ---------- */

/**
 * Sends an e-mail of the plugin through Shootbook\Core\Mail\Mailer: wp_mail() on WordPress.
 *
 * @param string|list<string> $to          One address or several.
 * @param string              $subject     Subject.
 * @param string              $body        Text.
 * @param list<string>        $headers     Extra headers, such as Reply-To.
 * @param list<string>        $attachments Full paths of the files.
 */
function bkb_send_mail( $to, $subject, $body, $headers = array(), $attachments = array() ): bool {
	return bkb_service_of( Shootbook\Core\Mail\Outbox::class )->send( $to, (string) $subject, (string) $body, array_values( (array) $headers ), array_values( (array) $attachments ) );
}

/**
 * A request to another server through Shootbook\Core\Http\HttpClient: wp_remote_request() on WordPress.
 *
 * @param Shootbook\Core\Http\HttpRequest $request The request.
 * @return Shootbook\Core\Http\HttpResponse|WP_Error The answer, or WP_Error when there is none.
 */
function bkb_http( Shootbook\Core\Http\HttpRequest $request ) {
	return bkb_service_of( Shootbook\WordPress\RemoteCalls::class )->send( $request );
}

/**
 * Keeps a recurring task scheduled while it is needed (Shootbook\Core\Tasks\RecurringTasks).
 *
 * @param string $hook       The task's action.
 * @param string $recurrence hourly or daily.
 * @param int    $delay      Seconds from now to the first run.
 * @param bool   $needed     Whether the task should run.
 */
function bkb_task_keep( $hook, $recurrence, $delay, $needed = true ): void {
	bkb_service_of( Shootbook\Core\Tasks\RecurringTasks::class )->keep( (string) $hook, (string) $recurrence, (int) $delay, (bool) $needed );
}

/**
 * Tells the team about a new request.
 *
 * @param mixed $id Request id.
 * @return bool
 */
function bkb_mail_team( $id ) {
	return bkb_service_of( Shootbook\WordPress\Booking\BookingMails::class )->to_team( (int) $id );
}

/**
 * Writes to the client.
 *
 * @param mixed $id   Request id.
 * @param mixed $type ack, confirmed, declined or reminder.
 * @return bool
 */
function bkb_mail_client( $id, $type ) {
	return bkb_service_of( Shootbook\WordPress\Booking\BookingMails::class )->to_client( (int) $id, (string) $type );
}

/* ---------- front end ---------- */

/**
 * The privacy page in a language: the one from the settings, otherwise the page of the site.
 *
 * @param mixed $lang Language code.
 * @return string
 */
function bkb_privacy_url( $lang ) {
	return bkb_service_of( Shootbook\WordPress\SiteProfile::class )->privacy_url( (string) $lang );
}

/**
 * Everything the form needs, in the page language.
 *
 * @param mixed $lang Language code.
 * @param mixed $form The code of the form, '' for the main one.
 * @return array<string, mixed>
 */
function bkb_front_config( $lang, $form = '' ) {
	return bkb_service_of( Shootbook\WordPress\Form\FormConfig::class )->for_page( (string) $lang, $form );
}

/**
 * The colors, fonts and corners of a form with the classic look as CSS variables for its style
 * attribute. The other looks have theirs in bkb_style_css().
 *
 * @param mixed $form The code of the form.
 * @return string
 */
function bkb_style_attr( $form = '' ) {
	return bkb_service_of( Shootbook\WordPress\Form\FormView::class )->style_attribute( $form );
}

/**
 * The CSS variables of a form with the neutral look or without one.
 *
 * @param mixed $form The code of the form.
 */
function bkb_style_css( $form = '' ): string {
	return bkb_service_of( Shootbook\WordPress\Form\FormView::class )->style_css( $form );
}

/**
 * The stylesheets of a look. The handle of the last one is always "bk-booking".
 *
 * @param string $theme classic, neutral or bare.
 */
function bkb_enqueue_look( string $theme ): void {
	bkb_service_of( Shootbook\WordPress\Form\FormView::class )->enqueue_look( $theme );
}

/**
 * The form, for the shortcodes and the block.
 *
 * @param mixed $atts Attributes: lang and form.
 * @return string
 */
function bkb_shortcode( $atts ) {
	return bkb_service_of( Shootbook\WordPress\Form\FormView::class )->render( $atts );
}
