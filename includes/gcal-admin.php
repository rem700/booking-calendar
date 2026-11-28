<?php
/**
 * Google Calendar in the admin: the connection page, the calendar address for other apps,
 * and the Google line in a request.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * The page is Shootbook\WordPress\Admin\GoogleCalendarScreen, its HTML is in templates/admin/gcal*.
 * The functions below stay for add-ons.
 */

function bkb_gcal_post_url( $action ) {
	return Shootbook\WordPress\Admin\GoogleCalendarScreen::action_url( (string) $action );
}

function bkb_gcal_page() {
	bkb_service_of( Shootbook\WordPress\Admin\GoogleCalendarScreen::class )->page();
}

function bkb_gcal_setup_box( $o = null ) {
	bkb_service_of( Shootbook\WordPress\Admin\GoogleCalendarScreen::class )->part( 'setup' );
}

function bkb_gcal_connected_box( $o = null ) {
	bkb_service_of( Shootbook\WordPress\Admin\GoogleCalendarScreen::class )->part( 'connected' );
}

function bkb_gcal_check( $action ) {
	Shootbook\WordPress\Admin\FormActions::guard( fn() => current_user_can( 'manage_options' ), fn() => (string) $action );
}

/** The Google line in a request. */
function bkb_gcal_request_line( $id ) {
	if ( ! bkb_gcal_connected() ) {
		return '';
	}
	$err = (string) get_post_meta( $id, '_bkb_gcal_error', true );
	if ( get_post_meta( $id, '_bkb_gcal_dirty', true ) ) {
		return '<span style="color:#b32d2e">' . esc_html( __( 'Not sent to Google yet, the site tries again every hour.', 'shootbook' ) . ( $err ? ' ' . $err : '' ) ) . '</span>';
	}
	if ( get_post_meta( $id, '_bkb_gcal_id', true ) ) {
		return esc_html__( 'In Google Calendar.', 'shootbook' );
	}
	return esc_html__( 'Not in Google Calendar.', 'shootbook' );
}
