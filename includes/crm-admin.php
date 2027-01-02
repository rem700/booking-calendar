<?php
/**
 * Clients screens in WP admin: list with stages and tasks, client card, report by source.
 *
 * @package Shootbook
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * The pages are Shootbook\WordPress\Admin\ClientsScreen, their HTML is in templates/admin/crm/.
 * The functions below stay for add-ons.
 */

/**
 * The stage as a coloured label.
 *
 * @param mixed $s Code of the stage.
 * @return string
 */
function bkb_crm_stage_badge( $s ) {
	return bkb_service_of( Shootbook\WordPress\Admin\CrmMarkup::class )->stage_badge( (string) $s );
}

/**
 * The address of an admin action with its nonce.
 *
 * @param mixed $action Name of the action.
 * @param mixed $args   Arguments.
 * @return string
 */
function bkb_crm_action_url( $action, $args = array() ) {
	return Shootbook\WordPress\Admin\CrmMarkup::action_url( (string) $action, (array) $args );
}

/* ---------- list ---------- */

/**
 * See Shootbook\WordPress\Admin\ClientsScreen::page().
 *
 * @return void
 */
function bkb_crm_page() {
	bkb_service_of( Shootbook\WordPress\Admin\ClientsScreen::class )->page();
}

/**
 * See Shootbook\WordPress\Admin\ClientsScreen::notice().
 *
 * @return void
 */
function bkb_crm_notice() {
	$m = Shootbook\WordPress\Admin\ClientsScreen::notice();
	if ( '' !== $m ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $m ) . '</p></div>';
	}
}

/* ---------- client card ---------- */

/**
 * The name of a history entry type. The bkb_crm_event_label filter names the types other plugins add.
 *
 * @param mixed $type Type.
 * @return string
 */
function bkb_crm_event_label( $type ) {
	return bkb_service_of( Shootbook\WordPress\Admin\CrmMarkup::class )->event_label( (string) $type );
}

/**
 * See Shootbook\WordPress\Admin\ClientsScreen::card().
 *
 * @param mixed $id Client id.
 * @return void
 */
function bkb_crm_card( $id ) {
	bkb_service_of( Shootbook\WordPress\Admin\ClientsScreen::class )->card( (int) $id );
}

/* ---------- actions ---------- */

/**
 * See Shootbook\WordPress\Admin\ClientsScreen::back().
 *
 * @param mixed $id Client id.
 * @param mixed $msg Msg.
 * @return void
 */
function bkb_crm_back( $id, $msg ) {
	Shootbook\WordPress\Admin\ClientsScreen::back( (int) $id, (string) $msg );
}

/* ---------- report ---------- */

/**
 * See Shootbook\WordPress\Admin\ClientsScreen::report().
 *
 * @return void
 */
function bkb_crm_report_page() {
	bkb_service_of( Shootbook\WordPress\Admin\ClientsScreen::class )->report();
}

/* ---------- contacts and manual requests (Instagram, phone, in person) ---------- */

/**
 * Instagram, e-mail and phone of a client as links.
 *
 * @param mixed $c The client.
 * @return string
 */
function bkb_crm_contacts_html( $c ) {
	return Shootbook\WordPress\Admin\CrmMarkup::contacts( (array) $c );
}

/**
 * Sources to pick from when a client is added by hand: the standard ones, then the studio's own from the settings.
 *
 * @return list<string>
 */
function bkb_crm_manual_sources() {
	return bkb_service_of( Shootbook\WordPress\Admin\CrmMarkup::class )->manual_sources();
}

/**
 * See Shootbook\WordPress\Admin\ClientsScreen::new_form().
 *
 * @param mixed $client_id Client id.
 * @return void
 */
function bkb_crm_new_form( $client_id ) {
	bkb_service_of( Shootbook\WordPress\Admin\ClientsScreen::class )->new_form( (int) $client_id );
}
