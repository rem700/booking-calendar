<?php
/**
 * Port: the Google Calendar API.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Calendar\Google;

/**
 * Calls to the Calendar API with the site's access.
 */
interface GoogleApi {

	/**
	 * A call to the Calendar API.
	 *
	 * @param string                    $method GET, POST, PATCH or DELETE.
	 * @param string                    $path   Path after /calendar/v3/.
	 * @param array<string, int|string> $query  Query arguments.
	 * @param array<string, mixed>|null $body   JSON body.
	 * @return array<string, mixed> The answer.
	 * @throws GoogleError When the call did not work.
	 */
	public function call( string $method, string $path, array $query = array(), ?array $body = null ): array;
}
