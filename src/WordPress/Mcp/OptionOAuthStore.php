<?php
/**
 * OAuth data of the connector in a WordPress option.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Mcp;

use Shootbook\Mcp\OAuth\OAuthServer;
use Shootbook\Mcp\OAuth\OAuthStore;

/**
 * Option bkb_mcp_oauth (not autoloaded): registered clients, codes, connections and tokens.
 * Codes and tokens are stored as hashes; expired ones are dropped on each write.
 */
final class OptionOAuthStore implements OAuthStore {

	public const OPTION = 'bkb_mcp_oauth';

	/**
	 * Everything.
	 *
	 * @return array{clients: array<string, array<string, mixed>>, codes: array<string, array<string, mixed>>, grants: array<string, array<string, mixed>>, tokens: array<string, array<string, mixed>>}
	 */
	private static function all(): array {
		$o = get_option( self::OPTION, array() );
		$o = is_array( $o ) ? $o : array();
		return array(
			'clients' => (array) ( $o['clients'] ?? array() ),
			'codes'   => (array) ( $o['codes'] ?? array() ),
			'grants'  => (array) ( $o['grants'] ?? array() ),
			'tokens'  => (array) ( $o['tokens'] ?? array() ),
		);
	}

	/**
	 * Saves everything, without what has expired and the oldest unused clients above the limit.
	 *
	 * @param array<string, array<string, array<string, mixed>>> $o Everything.
	 */
	private static function put( array $o ): void {
		$now         = time();
		$alive       = static fn ( array $x ): bool => (int) ( $x['expires'] ?? 0 ) >= $now;
		$o['codes']  = array_filter( $o['codes'], $alive );
		$o['tokens'] = array_filter( $o['tokens'], $alive );
		if ( count( $o['clients'] ) > OAuthServer::MAX_CLIENTS ) {
			$used = array_column( $o['grants'], 'client_id' );
			uasort( $o['clients'], static fn ( array $a, array $b ): int => (int) ( $a['client_id_issued_at'] ?? 0 ) <=> (int) ( $b['client_id_issued_at'] ?? 0 ) );
			foreach ( array_keys( $o['clients'] ) as $id ) {
				if ( count( $o['clients'] ) <= OAuthServer::MAX_CLIENTS ) {
					break;
				}
				if ( ! in_array( $id, $used, true ) ) {
					unset( $o['clients'][ $id ] );
				}
			}
		}
		update_option( self::OPTION, $o, false );
	}

	/**
	 * A client registered through Dynamic Client Registration.
	 *
	 * @param string $id The client id.
	 * @return array<string, mixed>|null
	 */
	public function client( string $id ): ?array {
		return self::all()['clients'][ $id ] ?? null;
	}

	/**
	 * Saves a registered client.
	 *
	 * @param array<string, mixed> $client The client with its client_id.
	 */
	public function save_client( array $client ): void {
		$o                                    = self::all();
		$o['clients'][ $client['client_id'] ] = $client;
		self::put( $o );
	}

	/**
	 * Saves an authorization code.
	 *
	 * @param string               $hash Hash of the code.
	 * @param array<string, mixed> $data What was approved.
	 */
	public function save_code( string $hash, array $data ): void {
		$o                   = self::all();
		$o['codes'][ $hash ] = $data;
		self::put( $o );
	}

	/**
	 * Takes a code: returns it and removes it, so it works once.
	 *
	 * @param string $hash Hash of the code.
	 * @return array<string, mixed>|null
	 */
	public function take_code( string $hash ): ?array {
		$o    = self::all();
		$code = $o['codes'][ $hash ] ?? null;
		if ( null !== $code ) {
			unset( $o['codes'][ $hash ] );
			self::put( $o );
		}
		return $code;
	}

	/**
	 * Saves a connection (a grant): which client, which user, since when, last use.
	 *
	 * @param array<string, mixed> $grant The grant with its id.
	 */
	public function save_grant( array $grant ): void {
		$o                           = self::all();
		$o['grants'][ $grant['id'] ] = $grant;
		self::put( $o );
	}

	/**
	 * A connection.
	 *
	 * @param string $id The grant id.
	 * @return array<string, mixed>|null
	 */
	public function grant( string $id ): ?array {
		return self::all()['grants'][ $id ] ?? null;
	}

	/**
	 * All connections, newest first.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function grants(): array {
		$g = array_values( self::all()['grants'] );
		usort( $g, static fn ( array $a, array $b ): int => (int) $b['created'] <=> (int) $a['created'] );
		return $g;
	}

	/**
	 * Removes a connection and all its tokens.
	 *
	 * @param string $id The grant id.
	 */
	public function delete_grant( string $id ): void {
		$o = self::all();
		unset( $o['grants'][ $id ] );
		$o['tokens'] = array_filter( $o['tokens'], static fn ( array $t ): bool => ( $t['grant'] ?? '' ) !== $id );
		self::put( $o );
	}

	/**
	 * Saves a token.
	 *
	 * @param string               $hash Hash of the token.
	 * @param array<string, mixed> $data Grant, type (access or refresh), expiry.
	 */
	public function save_token( string $hash, array $data ): void {
		$o                    = self::all();
		$o['tokens'][ $hash ] = $data;
		self::put( $o );
	}

	/**
	 * A token.
	 *
	 * @param string $hash Hash of the token.
	 * @return array<string, mixed>|null
	 */
	public function token( string $hash ): ?array {
		return self::all()['tokens'][ $hash ] ?? null;
	}

	/**
	 * Removes a token.
	 *
	 * @param string $hash Hash of the token.
	 */
	public function delete_token( string $hash ): void {
		$o = self::all();
		unset( $o['tokens'][ $hash ] );
		self::put( $o );
	}
}
