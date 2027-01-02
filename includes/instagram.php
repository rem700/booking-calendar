<?php
/**
 * Instagram Direct → clients.
 *
 * Instagram sends each new message to the site (webhook). Every hour the site also
 * reads the recent conversations, so a message is not lost if the site was down.
 * A new person becomes a client with the source Instagram, and every message goes
 * to the client's history. You can answer from the card while Instagram allows it:
 * within 24 hours after the client's last message.
 *
 * Uses the Instagram API with Instagram Login. The token and the app secret are
 * kept in their own option, never in the Shootbook settings export.
 *
 * @package Shootbook
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BKB_IG_DB', '1' );

/**
 * Graph API version.
 *
 * @return string
 */
function bkb_ig_api() {
	return bkb_service_of( Shootbook\WordPress\Instagram\InstagramClient::class )->api_url();
}

/* ---------- settings ---------- */

/**
 * One value of the account, or all of them.
 *
 * @param mixed $key The value, or null for all.
 * @return mixed
 */
function bkb_ig_get( $key = null ) {
	return bkb_service_of( Shootbook\WordPress\Instagram\InstagramAccount::class )->get( $key );
}

/**
 * Changes values of the account.
 *
 * @param mixed $data Values to change.
 * @return void
 */
function bkb_ig_set( $data ) {
	bkb_service_of( Shootbook\WordPress\Instagram\InstagramAccount::class )->set( (array) $data );
}

/**
 * Whether an account is connected.
 *
 * @return bool
 */
function bkb_ig_connected() {
	return bkb_service_of( Shootbook\WordPress\Instagram\InstagramAccount::class )->connected();
}

/**
 * The address Instagram sends new messages to.
 *
 * @return string
 */
function bkb_ig_webhook_url() {
	return Shootbook\WordPress\Instagram\InstagramAccount::webhook_url();
}

/* ---------- tables: who is who, and which messages are already saved ---------- */

/**
 * Name of a table: people or messages.
 *
 * @param mixed $name people or messages.
 * @return string
 */
function bkb_ig_table( $name ) {
	return Shootbook\WordPress\Instagram\InstagramPeople::table( (string) $name );
}

/**
 * Makes the tables or brings them up to date.
 *
 * @return void
 */
function bkb_ig_install() {
	Shootbook\WordPress\Instagram\InstagramPeople::install();
}

/**
 * A person by the Instagram id, or null.
 *
 * @param mixed $igsid Instagram id of the person.
 * @return array<string, mixed>|null
 */
function bkb_ig_person( $igsid ) {
	return bkb_service_of( Shootbook\WordPress\Instagram\InstagramPeople::class )->find( (string) $igsid );
}

/**
 * The Instagram account of a client that wrote last, or null.
 *
 * @param mixed $client_id Client id.
 * @return array<string, mixed>|null
 */
function bkb_ig_person_by_client( $client_id ) {
	return bkb_service_of( Shootbook\WordPress\Instagram\InstagramPeople::class )->find_by_client( (int) $client_id );
}

/* ---------- talking to Instagram ---------- */

/**
 * A call to the Graph API. Returns the decoded answer, or WP_Error with Instagram's message.
 *
 * @param string               $method GET or POST.
 * @param string               $path   Path after the version, or a full URL.
 * @param array<string, mixed> $args   Query arguments (GET) or JSON body (POST).
 * @return array<string, mixed>|WP_Error
 */
function bkb_ig_call( $method, $path, $args = array() ) {
	return bkb_service_of( Shootbook\WordPress\Instagram\InstagramClient::class )->call( (string) $method, (string) $path, (array) $args );
}

/**
 * Check a token and remember whose account it is. Also asks Instagram to send
 * new messages of this account to the site.
 *
 * @param mixed $token  Access token.
 * @param mixed $secret App secret.
 * @return true|WP_Error
 */
function bkb_ig_connect( $token, $secret ) {
	return bkb_service_of( Shootbook\WordPress\Instagram\InstagramClient::class )->connect( (string) $token, (string) $secret );
}

/**
 * Tokens live 60 days; a fresh one is asked for when less than 15 days are left.
 *
 * @return void
 */
function bkb_ig_refresh_token() {
	bkb_service_of( Shootbook\WordPress\Instagram\InstagramClient::class )->refresh_token();
}
/* ---------- saving a message ---------- */

/**
 * The client for an Instagram user: known already, the same @name in the CRM, or a new client.
 *
 * @param mixed $igsid  Instagram id of the person.
 * @param mixed $is_new Becomes true when the client is new.
 * @return int
 */
function bkb_ig_client_for( $igsid, &$is_new = false ) {
	return bkb_service_of( Shootbook\WordPress\Instagram\InstagramInbox::class )->client_for( (string) $igsid, $is_new );
}

/**
 * Text for the history: the message, or what was attached.
 *
 * @param mixed $msg The message as Instagram gives it.
 * @return string
 */
function bkb_ig_text( $msg ) {
	return Shootbook\WordPress\Instagram\InstagramInbox::text( (array) $msg );
}

/**
 * Save one message, once. Returns the history entry id, or 0 when it was saved before or is not a message.
 *
 * @param string $mid      Instagram message id.
 * @param string $igsid    The other person (not the studio).
 * @param bool   $incoming From the client (true) or from the studio (false).
 * @param string $text     Text for the history.
 * @param int    $time     Unix time of the message.
 * @return int
 */
function bkb_ig_save( $mid, $igsid, $incoming, $text, $time ) {
	return bkb_service_of( Shootbook\WordPress\Instagram\InstagramInbox::class )->save( (string) $mid, (string) $igsid, (bool) $incoming, (string) $text, (int) $time );
}

/**
 * A new person wrote: tell the studio by e-mail, like a new request.
 *
 * @param mixed $client_id Client id.
 * @param mixed $text      Text.
 * @return void
 */
function bkb_ig_notify( $client_id, $text ) {
	bkb_service_of( Shootbook\WordPress\Instagram\InstagramInbox::class )->notify( (int) $client_id, (string) $text );
}

/* ---------- webhook ---------- */

/**
 * Meta checks the address once: it sends our verify token and expects the challenge back as plain text.
 *
 * @param Shootbook\Core\Api\ApiRequest $r The request.
 * @return Shootbook\Core\Api\ApiResponse
 */
function bkb_ig_hook_verify( Shootbook\Core\Api\ApiRequest $r ) {
	return bkb_service_of( Shootbook\WordPress\Instagram\InstagramWebhook::class )->verify( $r );
}

/**
 * New messages, signed with the app secret.
 *
 * @param Shootbook\Core\Api\ApiRequest $r The request.
 * @return Shootbook\Core\Api\ApiResponse
 */
function bkb_ig_hook( Shootbook\Core\Api\ApiRequest $r ) {
	return bkb_service_of( Shootbook\WordPress\Instagram\InstagramWebhook::class )->receive( $r );
}

/* ---------- the hourly check ---------- */

/**
 * Read conversations changed since the last check and save the messages that are missing.
 *
 * @return int
 */
function bkb_ig_sync() {
	return bkb_service_of( Shootbook\WordPress\Instagram\InstagramInbox::class )->sync();
}
/* ---------- answering from the card ---------- */

/**
 * Until when the studio can write to this client (unix time), or 0 if it cannot now.
 *
 * @param mixed $person The person, or null.
 * @return int
 */
function bkb_ig_window( $person ) {
	return Shootbook\WordPress\Instagram\InstagramInbox::window( $person );
}

/**
 * Send a text to the client in Direct and save it in the history.
 *
 * @param mixed $client_id Client id.
 * @param mixed $text      Text.
 * @return true|WP_Error
 */
function bkb_ig_send( $client_id, $text ) {
	return bkb_service_of( Shootbook\WordPress\Instagram\InstagramInbox::class )->send( (int) $client_id, (string) $text );
}
