<?php
/**
 * Public functions of the plugin: admin.
 *
 * @package Shootbook
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- settings page ---------- */

/*
 * The settings page is Shootbook\WordPress\Admin\SettingsScreen, its HTML is
 * templates/admin/settings.php.
 */

/**
 * See Shootbook\WordPress\Admin\SettingsScreen::page().
 *
 * @return void
 */
function bkb_settings_page() {
	bkb_service_of( Shootbook\WordPress\Admin\SettingsScreen::class )->page();
}

/*
 * The requests in the admin are Shootbook\WordPress\Admin\BookingsScreen, the HTML of one
 * request is in templates/admin/booking/. The functions below stay for add-ons.
 */

/**
 * The status of a request in its colour.
 *
 * @param mixed $s Code of the status.
 * @return string
 */
function bkb_status_label( $s ) {
	return Shootbook\WordPress\Admin\CrmMarkup::status( (string) $s );
}

/**
 * See Shootbook\WordPress\Admin\BookingsScreen::details().
 *
 * @param mixed $post Post.
 * @return void
 */
function bkb_details_box( $post ) {
	bkb_service_of( Shootbook\WordPress\Admin\BookingsScreen::class )->details( $post );
}

/**
 * The "Change the time" part of the details box.
 *
 * @param mixed $id Request id.
 * @param mixed $b The booking.
 * @return void
 */
function bkb_move_form( $id, $b ) {
	bkb_service_of( Shootbook\WordPress\Admin\BookingsScreen::class )->move_part( (int) $id, (array) $b );
}

/**
 * Move a request to another start; the length stays. Returns 'ok', 'busy' or 'bad'.
 * Busy time is checked without the request itself, unless $force.
 *
 * @param mixed $id Request id.
 * @param mixed $date Date.
 * @param mixed $time Time.
 * @param mixed $force Force.
 * @return string
 */
function bkb_move_booking( $id, $date, $time, $force = false ) {
	return bkb_service_of( Shootbook\Booking\MoveBooking::class )->move( (int) $id, (string) $date, (string) $time, (bool) $force )->value;
}
