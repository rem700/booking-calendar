<?php
/**
 * Where the connector keeps OAuth clients, codes, connections and tokens.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Mcp\OAuth;

/**
 * Storage of the authorization server. Codes and tokens are kept only as SHA-256 hashes.
 */
interface OAuthStore {

	/**
	 * A client registered through Dynamic Client Registration.
	 *
	 * @param string $id The client id.
	 * @return array<string, mixed>|null
	 */
	public function client( string $id ): ?array;

	/**
	 * Saves a registered client.
	 *
	 * @param array<string, mixed> $client The client with its client_id.
	 */
	public function save_client( array $client ): void;

	/**
	 * Saves an authorization code.
	 *
	 * @param string               $hash Hash of the code.
	 * @param array<string, mixed> $data What was approved.
	 */
	public function save_code( string $hash, array $data ): void;

	/**
	 * Takes a code: returns it and removes it, so it works once.
	 *
	 * @param string $hash Hash of the code.
	 * @return array<string, mixed>|null
	 */
	public function take_code( string $hash ): ?array;

	/**
	 * Saves a connection (a grant): which client, which user, since when, last use.
	 *
	 * @param array<string, mixed> $grant The grant with its id.
	 */
	public function save_grant( array $grant ): void;

	/**
	 * A connection.
	 *
	 * @param string $id The grant id.
	 * @return array<string, mixed>|null
	 */
	public function grant( string $id ): ?array;

	/**
	 * All connections, newest first.
	 *
	 * @return list<array<string, mixed>>
	 */
	public function grants(): array;

	/**
	 * Removes a connection and all its tokens.
	 *
	 * @param string $id The grant id.
	 */
	public function delete_grant( string $id ): void;

	/**
	 * Saves a token.
	 *
	 * @param string               $hash Hash of the token.
	 * @param array<string, mixed> $data Grant, type (access or refresh), expiry.
	 */
	public function save_token( string $hash, array $data ): void;

	/**
	 * A token.
	 *
	 * @param string $hash Hash of the token.
	 * @return array<string, mixed>|null
	 */
	public function token( string $hash ): ?array;

	/**
	 * Removes a token.
	 *
	 * @param string $hash Hash of the token.
	 */
	public function delete_token( string $hash ): void;
}
