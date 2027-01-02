<?php
/**
 * Instagram to the site.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Instagram;

use Shootbook\Core\Api\ApiRequest;
use Shootbook\Core\Api\ApiResponse;
use Shootbook\Instagram\Webhook;

/**
 * GET and POST /bk-booking/v1/instagram: Meta checks the address once, then sends every new message.
 */
final class InstagramWebhook {

	/**
	 * Sets up the service.
	 *
	 * @param InstagramAccount $account The Instagram account of the site.
	 * @param InstagramInbox   $inbox   Messages.
	 */
	public function __construct(
		private readonly InstagramAccount $account,
		private readonly InstagramInbox $inbox
	) {
	}

	/**
	 * Meta checks the address once: it sends our verify token and expects the challenge back as plain text.
	 *
	 * @param ApiRequest $r The request.
	 */
	public function verify( ApiRequest $r ): ApiResponse {
		$q = $r->query();
		// PHP turns "hub.mode" into "hub_mode".
		$mode  = (string) ( $q['hub_mode'] ?? ( $q['hub.mode'] ?? '' ) );
		$token = (string) ( $q['hub_verify_token'] ?? ( $q['hub.verify_token'] ?? '' ) );
		$chal  = (string) ( $q['hub_challenge'] ?? ( $q['hub.challenge'] ?? '' ) );
		if ( 'subscribe' !== $mode || ! hash_equals( (string) $this->account->get( 'verify' ), $token ) ) {
			return ApiResponse::json( 'forbidden', 403 );
		}
		return ApiResponse::raw( (string) preg_replace( '/[^A-Za-z0-9_\-]/', '', $chal ), 'text/plain; charset=utf-8' );
	}

	/**
	 * New messages, signed with the app secret.
	 *
	 * @param ApiRequest $r The request.
	 */
	public function receive( ApiRequest $r ): ApiResponse {
		$secret = $this->account->get( 'secret' );
		$raw    = $r->body;
		$sig    = $r->header( 'x_hub_signature_256' );
		if ( ! Webhook::signed( $raw, (string) $secret, $sig ) ) {
			return ApiResponse::json( array( 'ok' => false ), 403 );
		}
		$this->account->set( array( 'last_hook' => time() ) );
		foreach ( Webhook::messages( (array) json_decode( $raw, true ), (string) $this->account->get( 'ig_id' ) ) as $m ) {
			$this->inbox->save( $m->mid, $m->person, $m->incoming, InstagramInbox::text( $m->raw ), $m->time );
		}
		return ApiResponse::json( array( 'ok' => true ) );
	}
}
