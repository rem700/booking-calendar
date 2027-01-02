<?php
/**
 * Clients: a small CRM on top of the booking requests.
 *
 * Two tables: clients (one row per e-mail) and events (requests, status changes,
 * notes, tasks). Events keep a text copy of each request, so the history stays
 * after old requests are removed by the retention setting.
 *
 * @package Shootbook
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BKB_CRM_DB', Shootbook\WordPress\TableClientRepository::DB_VERSION );

/**
 * See Shootbook\WordPress\TableClientRepository::table().
 *
 * @param mixed $name Name.
 * @return string
 */
function bkb_crm_table( $name ) {
	return Shootbook\WordPress\TableClientRepository::table( (string) $name );
}

/**
 * Pipeline stages, in order.
 *
 * @return array<string, string>
 */
function bkb_crm_stages() {
	return bkb_service_of( Shootbook\Crm\StageLabels::class )->all();
}

/**
 * The name of a stage; an unknown code stays as it is.
 *
 * @param mixed $s Code of the stage.
 * @return string
 */
function bkb_crm_stage_label( $s ) {
	return bkb_service_of( Shootbook\Crm\StageLabels::class )->of( (string) $s );
}

/* ---------- tables ---------- */

/**
 * See Shootbook\WordPress\TableClientRepository::install().
 *
 * @return void
 */
function bkb_crm_install() {
	Shootbook\WordPress\TableClientRepository::install();
}

/* ---------- reading and writing ---------- */

/**
 * See Shootbook\Crm\CrmJournal::now().
 *
 * @return string
 */
function bkb_crm_now() {
	return bkb_service_of( Shootbook\Crm\CrmJournal::class )->now();
}

/**
 * A UTC datetime from the database, shown in the site time zone.
 *
 * @param mixed $utc Y-m-d H:i:s, UTC.
 * @param mixed $fmt Date format.
 * @return string
 */
function bkb_crm_time( $utc, $fmt = 'j.m.Y H:i' ) {
	return Shootbook\WordPress\Crm\Digest::time( $utc, (string) $fmt );
}

/**
 * See Shootbook\Crm\ClientRepository::find().
 *
 * @param mixed $id Client id.
 * @return array<string, mixed>|null
 */
function bkb_crm_client( $id ) {
	return bkb_service_of( Shootbook\Crm\ClientRepository::class )->find( (int) $id );
}

/**
 * "@name", "name" or an instagram.com link: the bare handle in lower case.
 *
 * @param mixed $v V.
 * @return string
 */
function bkb_crm_ig_handle( $v ) {
	return Shootbook\Crm\InstagramHandle::normalize( (string) $v );
}

/**
 * See Shootbook\Crm\ClientRepository::find_by_instagram().
 *
 * @param mixed $handle Handle.
 * @return array<string, mixed>|null
 */
function bkb_crm_client_by_instagram( $handle ) {
	return bkb_service_of( Shootbook\Crm\ClientRepository::class )->find_by_instagram( (string) $handle );
}

/**
 * See Shootbook\Crm\ClientRepository::find_by_email().
 *
 * @param mixed $email Email.
 * @return array<string, mixed>|null
 */
function bkb_crm_client_by_email( $email ) {
	return bkb_service_of( Shootbook\Crm\ClientRepository::class )->find_by_email( (string) $email );
}

/**
 * See Shootbook\Crm\ClientRepository::update().
 *
 * @param mixed $id Client id.
 * @param mixed $data Data.
 * @return void
 */
function bkb_crm_update_client( $id, $data ) {
	bkb_service_of( Shootbook\Crm\ClientRepository::class )->update( (int) $id, (array) $data );
}

/**
 * See Shootbook\Crm\CrmJournal::add_event().
 *
 * @param mixed $client_id Client id.
 * @param mixed $type Type.
 * @param mixed $body Body.
 * @param mixed $extra Extra.
 * @return int
 */
function bkb_crm_add_event( $client_id, $type, $body, $extra = array() ) {
	return bkb_service_of( Shootbook\Crm\CrmJournal::class )->add_event( (int) $client_id, (string) $type, (string) $body, (array) $extra );
}

/**
 * See Shootbook\Crm\ClientRepository::events().
 *
 * @param mixed $client_id Client id.
 * @return list<array<string, mixed>>
 */
function bkb_crm_events( $client_id ) {
	return bkb_service_of( Shootbook\Crm\ClientRepository::class )->events( (int) $client_id );
}

/**
 * Change the stage and note it in the history.
 *
 * @param mixed $client_id Client id.
 * @param mixed $stage Stage.
 * @param mixed $reason Reason.
 * @param mixed $booking_id Booking id.
 * @return void
 */
function bkb_crm_set_stage( $client_id, $stage, $reason = '', $booking_id = 0 ) {
	bkb_service_of( Shootbook\Crm\CrmJournal::class )->set_stage( (int) $client_id, (string) $stage, (string) $reason, (int) $booking_id );
}

/* ---------- where the visitor came from ---------- */

/**
 * The first-visit record saved by the browser, cleaned.
 *
 * @param mixed $raw Raw.
 * @return array<string, string>
 */
function bkb_crm_src_clean( $raw ) {
	return Shootbook\Crm\VisitSource::clean( (string) $raw, 'sanitize_text_field' );
}

/**
 * A short name for the source: "Instagram", "Google", "newsletter / email"…
 *
 * @param mixed $src What bkb_crm_src_clean() gives.
 * @return string
 */
function bkb_crm_src_label( $src ) {
	return Shootbook\Crm\VisitSource::label( (array) $src ) ?? __( 'Direct visit', 'shootbook' );
}

/* ---------- requests become clients ---------- */

/**
 * Find or create the client of a request and add the request to the history.
 *
 * @param mixed $id Client id.
 * @param mixed $backfill Backfill.
 * @return int
 */
function bkb_crm_from_booking( $id, $backfill = false ) {
	return bkb_service_of( Shootbook\Crm\CrmJournal::class )->from_booking( (int) $id, (bool) $backfill );
}

/* ---------- morning summary ---------- */

/**
 * What needs attention: used by the e-mail and by the REST endpoint.
 *
 * @return array<string, array<int, array<string, mixed>>>
 */
function bkb_crm_digest_data() {
	return bkb_service_of( Shootbook\WordPress\Crm\Digest::class )->data();
}

/**
 * The address of a client card.
 *
 * @param mixed $id Client id.
 * @return string
 */
function bkb_crm_client_url( $id ) {
	return Shootbook\WordPress\Crm\Digest::client_url( (int) $id );
}

/**
 * The summary as the text of an e-mail; empty when there is nothing to report.
 *
 * @param mixed $d What data() gives.
 * @return string
 */
function bkb_crm_digest_text( $d ) {
	return Shootbook\WordPress\Crm\Digest::text( (array) $d );
}
