<?php
/**
 * Calls to Google.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Google;

use Shootbook\Calendar\Google\GoogleApi;
use Shootbook\Calendar\Google\GoogleError;
use Shootbook\Core\Http\HttpRequest;
use Shootbook\WordPress\OptionGoogleAccount;
use Shootbook\WordPress\RemoteCalls;
use WP_Error;

/**
 * The Calendar API with the site's access token. The token is renewed when it is about to end.
 */
final class GoogleClient implements GoogleApi {

	/**
	 * Sets up the service.
	 *
	 * @param OptionGoogleAccount $account The Google account of the site.
	 * @param RemoteCalls         $remote  Calls to other servers.
	 */
	public function __construct(
		private readonly OptionGoogleAccount $account,
		private readonly RemoteCalls $remote
	) {
	}

	/**
	 * A call to the Calendar API.
	 *
	 * @param string                    $method GET, POST, PATCH or DELETE.
	 * @param string                    $path   Path after /calendar/v3/.
	 * @param array<string, int|string> $query  Query arguments.
	 * @param array<string, mixed>      $body   JSON body, or null.
	 * @return array<string, mixed>
	 * @throws GoogleError When the call fails.
	 */
	public function call( string $method, string $path, array $query = array(), ?array $body = null ): array {
		$r = $this->request( $method, $path, $query, $body );
		if ( is_wp_error( $r ) ) {
			throw new GoogleError( (string) $r->get_error_code(), $r->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- turned back into a WP_Error, never printed.
		}
		return $r;
	}

	/**
	 * The same call for the admin: an error is a WP_Error whose code is the HTTP status.
	 *
	 * @param string                    $method GET, POST, PATCH or DELETE.
	 * @param string                    $path   Path after /calendar/v3/.
	 * @param array<string, int|string> $query  Query arguments.
	 * @param array<string, mixed>      $body   JSON body, or null.
	 * @return array<string, mixed>|WP_Error
	 */
	public function request( string $method, string $path, array $query = array(), ?array $body = null ): array|WP_Error {
		$token = $this->token();
		if ( is_wp_error( $token ) ) {
			return $token;
		}
		$url  = add_query_arg( array_map( static fn ( $v ): string => rawurlencode( (string) $v ), $query ), BKB_GCAL_API . $path );
		$auth = array( 'Authorization' => 'Bearer ' . $token );
		$res  = $this->remote->send( null !== $body ? HttpRequest::json( $method, $url, $body, $auth ) : new HttpRequest( $method, $url, $auth ) );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$code = $res->status;
		$data = $res->json();
		if ( $code >= 300 ) {
			$msg = is_array( $data ) && ! empty( $data['error']['message'] ) ? (string) $data['error']['message'] : 'HTTP ' . $code;
			return new WP_Error( (string) $code, $msg );
		}
		return is_array( $data ) ? $data : array();
	}

	/**
	 * A fresh access token, renewed with the refresh token when the old one is about to end.
	 */
	public function token(): string|WP_Error {
		$o = $this->account->get();
		if ( '' === $o['refresh'] ) {
			return new WP_Error( 'bkb_gcal', 'not connected' );
		}
		if ( '' !== $o['token'] && $o['expires'] > time() + 60 ) {
			return (string) $o['token'];
		}
		$r = $this->oauth(
			array(
				'grant_type'    => 'refresh_token',
				'refresh_token' => $o['refresh'],
			)
		);
		if ( is_wp_error( $r ) ) {
			// Access was taken back in the Google account, or the app is in Testing and the 7 days are over.
			if ( 'invalid_grant' === $r->get_error_code() ) {
				$r = new WP_Error( 'bkb_gcal_off', __( 'Google no longer gives access. Sign in again.', 'shootbook' ) );
				$this->account->set(
					array(
						'refresh'    => '',
						'token'      => '',
						'last_error' => $r->get_error_message(),
					)
				);
			}
			return $r;
		}
		$this->account->set(
			array(
				'token'   => (string) $r['access_token'],
				'expires' => time() + (int) ( $r['expires_in'] ?? 3600 ),
			)
		);
		return (string) $r['access_token'];
	}

	/**
	 * A call to Google's token endpoint with the site's client.
	 *
	 * @param array<string, string> $args Arguments.
	 * @return array<string, mixed>|WP_Error
	 */
	public function oauth( array $args ): array|WP_Error {
		$o   = $this->account->get();
		$res = $this->remote->send(
			HttpRequest::form(
				'https://oauth2.googleapis.com/token',
				$args + array(
					'client_id'     => $o['client_id'],
					'client_secret' => $o['client_secret'],
				)
			)
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$body = $res->json();
		if ( ! is_array( $body ) || empty( $body['access_token'] ) ) {
			$code = is_array( $body ) && ! empty( $body['error'] ) ? (string) $body['error'] : 'http_' . $res->status;
			$msg  = is_array( $body ) && ! empty( $body['error_description'] ) ? (string) $body['error_description'] : $code;
			return new WP_Error( $code, $msg );
		}
		return $body;
	}

	/**
	 * Calendars the account can write to.
	 *
	 * @return list<array{id: string, summary: string, primary: bool}>|WP_Error
	 */
	public function calendars(): array|WP_Error {
		$r = $this->request(
			'GET',
			'users/me/calendarList',
			array(
				'minAccessRole' => 'writer',
				'maxResults'    => 250,
			)
		);
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$out = array();
		foreach ( (array) ( $r['items'] ?? array() ) as $c ) {
			$out[] = array(
				'id'      => (string) $c['id'],
				'summary' => (string) ( $c['summaryOverride'] ?? $c['summary'] ?? $c['id'] ),
				'primary' => ! empty( $c['primary'] ),
			);
		}
		return $out;
	}
}
