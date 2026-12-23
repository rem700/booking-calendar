<?php
/**
 * Finds the OAuth client of the connector.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Mcp;

use Shootbook\Mcp\OAuth\ClientDirectory;
use Shootbook\Mcp\OAuth\OAuthStore;
use Shootbook\Mcp\OAuth\RedirectUri;

/**
 * A client registered on the site, or a Client ID Metadata Document read from the https address
 * that is the client's id (with wp_safe_remote_get, so no address inside the server's network).
 * A document is kept for a day.
 */
final class SiteClientDirectory implements ClientDirectory {

	/**
	 * A directory.
	 *
	 * @param OAuthStore $store Registered clients.
	 */
	public function __construct( private readonly OAuthStore $store ) {
	}

	/**
	 * The client: client_id, client_name and redirect_uris, or null when it is unknown.
	 *
	 * @param string $client_id The id from the request.
	 * @return array{client_id: string, client_name: string, redirect_uris: list<string>}|null
	 */
	public function find( string $client_id ): ?array {
		$c = $this->store->client( $client_id );
		if ( $c ) {
			return array(
				'client_id'     => (string) $c['client_id'],
				'client_name'   => (string) $c['client_name'],
				'redirect_uris' => array_values( (array) $c['redirect_uris'] ),
			);
		}
		if ( ! str_starts_with( $client_id, 'https://' ) || '' === (string) wp_parse_url( $client_id, PHP_URL_PATH ) || strlen( $client_id ) > 500 ) {
			return null;
		}
		$key    = 'bkb_mcp_cimd_' . md5( $client_id );
		$cached = get_transient( $key );
		if ( is_array( $cached ) && isset( $cached['client_name'], $cached['redirect_uris'] ) ) {
			return array(
				'client_id'     => $client_id,
				'client_name'   => (string) $cached['client_name'],
				'redirect_uris' => array_values( array_map( 'strval', (array) $cached['redirect_uris'] ) ),
			);
		}
		$res = wp_safe_remote_get(
			$client_id,
			array(
				'timeout'             => 5,
				'redirection'         => 0,
				'limit_response_size' => 20000,
				'headers'             => array( 'Accept' => 'application/json' ),
			)
		);
		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			return null;
		}
		$doc = json_decode( (string) wp_remote_retrieve_body( $res ), true );
		if ( ! is_array( $doc ) || ( $doc['client_id'] ?? '' ) !== $client_id ) {
			return null;
		}
		$uris = array_values( array_filter( (array) ( $doc['redirect_uris'] ?? array() ), static fn ( $u ): bool => is_string( $u ) && RedirectUri::registrable( $u ) ) );
		if ( ! $uris ) {
			return null;
		}
		$host   = (string) wp_parse_url( $client_id, PHP_URL_HOST );
		$name   = sanitize_text_field( (string) ( $doc['client_name'] ?? '' ) );
		$client = array(
			'client_id'     => $client_id,
			'client_name'   => '' !== $name ? $name . ' (' . $host . ')' : $host,
			'redirect_uris' => $uris,
		);
		set_transient( $key, $client, DAY_IN_SECONDS );
		return $client;
	}
}
