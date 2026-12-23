<?php
/**
 * OAuth storage in memory, for tests.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Fakes;

use Shootbook\Mcp\OAuth\ClientDirectory;
use Shootbook\Mcp\OAuth\OAuthStore;

/**
 * Clients, codes, grants and tokens in arrays. Also a directory with one fixed client.
 */
final class MemoryOAuth implements OAuthStore, ClientDirectory {

	/**
	 * Stored clients.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	public array $clients = array();

	/**
	 * Stored codes.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	public array $codes = array();

	/**
	 * Stored grants.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	public array $grants = array();

	/**
	 * Stored tokens.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	public array $tokens = array();

	/**
	 * The client: client_id, client_name and redirect_uris, or null when it is unknown.
	 *
	 * @param string $client_id The id from the request.
	 * @return array{client_id: string, client_name: string, redirect_uris: list<string>}|null
	 */
	public function find( string $client_id ): ?array {
		$c = $this->clients[ $client_id ] ?? null;
		return $c ? array(
			'client_id'     => $c['client_id'],
			'client_name'   => $c['client_name'],
			'redirect_uris' => $c['redirect_uris'],
		) : null;
	}

	/**
	 * A client registered through Dynamic Client Registration.
	 *
	 * @param string $id The client id.
	 * @return array<string, mixed>|null
	 */
	public function client( string $id ): ?array {
		return $this->clients[ $id ] ?? null;
	}

	/**
	 * Saves a registered client.
	 *
	 * @param array<string, mixed> $client The client with its client_id.
	 */
	public function save_client( array $client ): void {
		$this->clients[ $client['client_id'] ] = $client;
	}

	/**
	 * Saves an authorization code.
	 *
	 * @param string               $hash Hash of the code.
	 * @param array<string, mixed> $data What was approved.
	 */
	public function save_code( string $hash, array $data ): void {
		$this->codes[ $hash ] = $data;
	}

	/**
	 * Takes a code: returns it and removes it, so it works once.
	 *
	 * @param string $hash Hash of the code.
	 * @return array<string, mixed>|null
	 */
	public function take_code( string $hash ): ?array {
		$c = $this->codes[ $hash ] ?? null;
		unset( $this->codes[ $hash ] );
		return $c;
	}

	/**
	 * Saves a connection (a grant): which client, which user, since when, last use.
	 *
	 * @param array<string, mixed> $grant The grant with its id.
	 */
	public function save_grant( array $grant ): void {
		$this->grants[ $grant['id'] ] = $grant;
	}

	/**
	 * A connection.
	 *
	 * @param string $id The grant id.
	 * @return array<string, mixed>|null
	 */
	public function grant( string $id ): ?array {
		return $this->grants[ $id ] ?? null;
	}

	/**
	 * All connections, newest first.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function grants(): array {
		return array_values( $this->grants );
	}

	/**
	 * Removes a connection and all its tokens.
	 *
	 * @param string $id The grant id.
	 */
	public function delete_grant( string $id ): void {
		unset( $this->grants[ $id ] );
		$this->tokens = array_filter( $this->tokens, static fn ( array $t ): bool => $t['grant'] !== $id );
	}

	/**
	 * Saves a token.
	 *
	 * @param string               $hash Hash of the token.
	 * @param array<string, mixed> $data Grant, type (access or refresh), expiry.
	 */
	public function save_token( string $hash, array $data ): void {
		$this->tokens[ $hash ] = $data;
	}

	/**
	 * A token.
	 *
	 * @param string $hash Hash of the token.
	 * @return array<string, mixed>|null
	 */
	public function token( string $hash ): ?array {
		return $this->tokens[ $hash ] ?? null;
	}

	/**
	 * Removes a token.
	 *
	 * @param string $hash Hash of the token.
	 */
	public function delete_token( string $hash ): void {
		unset( $this->tokens[ $hash ] );
	}
}
