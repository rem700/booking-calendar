<?php
/**
 * Calls to Instagram.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Instagram;

use Shootbook\Core\Hooks;
use Shootbook\Core\Http\HttpRequest;
use Shootbook\WordPress\RemoteCalls;
use WP_Error;

/**
 * The Instagram API with Instagram Login.
 */
final class InstagramClient {

	/**
	 * Sets up the service.
	 *
	 * @param InstagramAccount $account The Instagram account of the site.
	 * @param RemoteCalls      $remote  Calls to other servers.
	 * @param Hooks            $hooks   The public hooks.
	 */
	public function __construct(
		private readonly InstagramAccount $account,
		private readonly RemoteCalls $remote,
		private readonly Hooks $hooks
	) {
	}

	/**
	 * The address of the Graph API with its version.
	 */
	public function api_url(): string {
		return 'https://graph.instagram.com/' . $this->hooks->filter( 'bkb_ig_api_version', 'v24.0' ) . '/';
	}

	/**
	 * A call to the Graph API: the decoded answer, or WP_Error with Instagram's message.
	 *
	 * @param string               $method GET or POST.
	 * @param string               $path   Path after the version, or a full URL.
	 * @param array<string, mixed> $args   Query arguments (GET) or JSON body (POST).
	 * @return array<string, mixed>|WP_Error
	 */
	public function call( string $method, string $path, array $args = array() ): array|WP_Error {
		$token = $this->account->get( 'token' );
		$url   = 0 === strpos( $path, 'https://' ) ? $path : $this->api_url() . ltrim( $path, '/' );
		$auth  = array( 'Authorization' => 'Bearer ' . $token );
		$res   = $this->remote->send(
			'POST' === $method
				? HttpRequest::json( 'POST', $url, $args, $auth )
				: HttpRequest::get( add_query_arg( array_map( static fn ( $v ): string => rawurlencode( (string) $v ), $args ), $url ), $auth )
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$body = $res->json();
		if ( ! is_array( $body ) ) {
			return new WP_Error( 'bkb_ig', 'HTTP ' . $res->status );
		}
		if ( isset( $body['error'] ) ) {
			return new WP_Error( 'bkb_ig', (string) ( $body['error']['message'] ?? 'error' ), $body['error'] );
		}
		return $body;
	}

	/**
	 * Checks a token and remembers whose account it is. Also asks Instagram to send new messages of
	 * this account to the site.
	 *
	 * @param string $token  Access token.
	 * @param string $secret App secret.
	 * @return true|WP_Error
	 */
	public function connect( string $token, string $secret ): bool|WP_Error {
		$old = $this->account->get();
		$this->account->set( array( 'token' => $token ) );
		$me = $this->call( 'GET', 'me', array( 'fields' => 'user_id,username' ) );
		if ( is_wp_error( $me ) || empty( $me['user_id'] ) ) {
			$this->account->set( array( 'token' => $old['token'] ) );
			return is_wp_error( $me ) ? $me : new WP_Error( 'bkb_ig', 'no user_id' );
		}
		$this->account->set(
			array(
				'secret'     => $secret,
				'ig_id'      => (string) $me['user_id'],
				'username'   => (string) ( $me['username'] ?? '' ),
				'expires'    => time() + 60 * DAY_IN_SECONDS,
				'last_error' => '',
			)
		);
		$sub = $this->call( 'POST', 'me/subscribed_apps?subscribed_fields=messages', array() );
		if ( is_wp_error( $sub ) ) {
			$this->account->set( array( 'last_error' => $sub->get_error_message() ) );
		}
		return true;
	}

	/**
	 * Tokens live 60 days; a fresh one is asked for when less than 15 days are left.
	 */
	public function refresh_token(): void {
		$o = $this->account->get();
		if ( ! $this->account->connected() || $o['expires'] - time() > 15 * DAY_IN_SECONDS ) {
			return;
		}
		$r = $this->call(
			'GET',
			'https://graph.instagram.com/refresh_access_token',
			array(
				'grant_type'   => 'ig_refresh_token',
				'access_token' => $o['token'],
			)
		);
		if ( is_wp_error( $r ) || empty( $r['access_token'] ) ) {
			$this->account->set( array( 'last_error' => is_wp_error( $r ) ? $r->get_error_message() : 'refresh failed' ) );
			return;
		}
		$this->account->set(
			array(
				'token'   => (string) $r['access_token'],
				'expires' => time() + (int) ( $r['expires_in'] ?? 60 * DAY_IN_SECONDS ),
			)
		);
	}
}
