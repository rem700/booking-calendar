<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- settings page ---------- */

/*
 * The settings page is Shootbook\WordPress\Admin\SettingsScreen, its HTML is
 * templates/admin/settings.php.
 */

/* Version 1 kept the calendar link and e-mail in `bkb_settings`: carry them over once. */
add_action(
	'admin_init',
	function () {
		if ( false !== get_option( 'bkb_config', false ) ) {
			return;
		}
		$old = get_option( 'bkb_settings', array() );
		$c   = bkb_default_config();
		if ( is_array( $old ) ) {
			$c['ics']    = (string) ( $old['ics'] ?? '' );
			$c['notify'] = (string) ( $old['notify'] ?? '' );
		}
		add_option( 'bkb_config', bkb_sanitize_config( $c ), '', false );
	}
);

function bkb_settings_page() {
	bkb_service_of( Shootbook\WordPress\Admin\SettingsScreen::class )->page();
}

/*
 * The requests in the admin are Shootbook\WordPress\Admin\BookingsScreen, the HTML of one
 * request is in templates/admin/booking/. The functions below stay for add-ons.
 */

function bkb_status_label( $s ) {
	$m = array(
		'pending'   => '<span style="color:#b26200;font-weight:600">' . esc_html__( 'Waiting for an answer', 'shootbook' ) . '</span>',
		'confirmed' => '<span style="color:#1a7f37;font-weight:600">' . esc_html__( 'Confirmed', 'shootbook' ) . '</span>',
		'declined'  => '<span style="color:#8c8f94">' . esc_html__( 'Declined', 'shootbook' ) . '</span>',
	);
	return $m[ $s ] ?? esc_html( $s );
}

function bkb_details_box( $post ) {
	bkb_service_of( Shootbook\WordPress\Admin\BookingsScreen::class )->details( $post );
}

/** The "Change the time" part of the details box. */
function bkb_move_form( $id, $b ) {
	bkb_service_of( Shootbook\WordPress\Admin\BookingsScreen::class )->move_part( (int) $id, (array) $b );
}

/**
 * Move a request to another start; the length stays. Returns 'ok', 'busy' or 'bad'.
 * Busy time is checked without the request itself, unless $force.
 */
function bkb_move_booking( $id, $date, $time, $force = false ) {
	return bkb_service_of( Shootbook\Booking\MoveBooking::class )->move( (int) $id, (string) $date, (string) $time, (bool) $force )->value;
}
