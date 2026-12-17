<?php
/**
 * Finds an OAuth client by its id.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Mcp\OAuth;

/**
 * A client is either registered on the site (Dynamic Client Registration) or described by a
 * Client ID Metadata Document at the https address that is its id.
 */
interface ClientDirectory {

	/**
	 * The client: client_id, client_name and redirect_uris, or null when it is unknown.
	 *
	 * @param string $client_id The id from the request.
	 * @return array{client_id: string, client_name: string, redirect_uris: list<string>}|null
	 */
	public function find( string $client_id ): ?array;
}
