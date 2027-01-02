<?php
/**
 * Ready-made replies: message templates in every form language, filled with the
 * details of a request. Shown under a request and in the client card, in the
 * client's language with the admin's language underneath as a translation.
 *
 * @package Shootbook
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The language the admin reads the translation in.
 *
 * @return string
 */
function bkb_replies_admin_lang() {
	return bkb_service_of( Shootbook\WordPress\Replies::class )->admin_language();
}

/**
 * The replies a new site starts with.
 *
 * @return list<array<string, mixed>>
 */
function bkb_default_replies() {
	return Shootbook\WordPress\Replies::defaults();
}

/**
 * The replies of the site.
 *
 * @return array<int, array<string, mixed>>
 */
function bkb_replies() {
	return bkb_service_of( Shootbook\WordPress\Replies::class )->all();
}

/**
 * Values for the placeholders, in one language.
 *
 * @param mixed $b      The booking, or null.
 * @param mixed $client The client, or null.
 * @param mixed $lang   Language code.
 * @return array<string, mixed>
 */
function bkb_reply_vars( $b, $client, $lang ) {
	return bkb_service_of( Shootbook\WordPress\Replies::class )->values( $b, $client, (string) $lang );
}

/**
 * Fill a template. A line whose placeholder has no value is left out, so nothing half-empty is sent.
 *
 * @param mixed $tpl The template.
 * @param mixed $v   Values from values().
 * @return string
 */
function bkb_reply_fill( $tpl, $v ) {
	return Shootbook\WordPress\Replies::fill( (string) $tpl, (array) $v );
}

/**
 * The client's language for messages: the session language, then the client's language, then the form language.
 *
 * @param mixed $b      The booking, or null.
 * @param mixed $client The client, or null.
 * @return string
 */
function bkb_reply_client_lang( $b, $client ) {
	return bkb_service_of( Shootbook\WordPress\Replies::class )->client_language( $b, $client );
}

/**
 * The box with replies; $b is a request (or null), $client a CRM client row (or null).
 *
 * @param mixed $b The booking.
 * @param mixed $client The client.
 * @return void
 */
function bkb_replies_box( $b, $client ) {
	bkb_service_of( Shootbook\WordPress\Admin\RepliesBox::class )->render( $b ? (array) $b : null, $client ? (array) $client : null );
}

/*
 * The box is Shootbook\WordPress\Admin\RepliesBox, its HTML is templates/admin/replies/box.php.
 * It shows under each request and in the client card.
 */

/**
 * The client's latest request that still exists, for the client card.
 *
 * @param mixed $client_id Client id.
 * @return array<string, mixed>|null
 */
function bkb_replies_latest_booking( $client_id ) {
	return bkb_service_of( Shootbook\WordPress\CrmQueries::class )->latest_booking( (int) $client_id );
}
