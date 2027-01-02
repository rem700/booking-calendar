<?php
/**
 * Google Calendar in the admin: the connection page, the calendar address for other apps,
 * and the Google line in a request.
 *
 * @package Shootbook
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * The page is Shootbook\WordPress\Admin\GoogleCalendarScreen, its HTML is in templates/admin/gcal*.
 * The functions below stay for add-ons.
 */

/**
 * See Shootbook\WordPress\Admin\GoogleCalendarScreen::action_url().
 *
 * @param mixed $action Action.
 * @return string
 */
function bkb_gcal_post_url( $action ) {
	return Shootbook\WordPress\Admin\GoogleCalendarScreen::action_url( (string) $action );
}

/**
 * See Shootbook\WordPress\Admin\GoogleCalendarScreen::page().
 *
 * @return void
 */
function bkb_gcal_page() {
	bkb_service_of( Shootbook\WordPress\Admin\GoogleCalendarScreen::class )->page();
}

/**
 * See Shootbook\WordPress\Admin\GoogleCalendarScreen::part().
 *
 * @param mixed $o O.
 * @return void
 */
function bkb_gcal_setup_box( $o = null ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- part of the public function.
	bkb_service_of( Shootbook\WordPress\Admin\GoogleCalendarScreen::class )->part( 'setup' );
}

/**
 * See Shootbook\WordPress\Admin\GoogleCalendarScreen::part().
 *
 * @param mixed $o O.
 * @return void
 */
function bkb_gcal_connected_box( $o = null ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- part of the public function.
	bkb_service_of( Shootbook\WordPress\Admin\GoogleCalendarScreen::class )->part( 'connected' );
}

/**
 * See Shootbook\WordPress\Admin\FormActions::guard().
 *
 * @param mixed $action Action.
 * @return void
 */
function bkb_gcal_check( $action ) {
	Shootbook\WordPress\Admin\FormActions::guard( fn() => current_user_can( 'manage_options' ), fn() => (string) $action );
}

/**
 * The Google line in a request.
 *
 * @param mixed $id Request id.
 * @return string
 */
function bkb_gcal_request_line( $id ) {
	return bkb_service_of( Shootbook\WordPress\Admin\GoogleCalendarScreen::class )->request_line( (int) $id );
}
