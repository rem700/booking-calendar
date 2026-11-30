<?php
/**
 * The Calendar API through bkb_gcal_call() and Shootbook\Core\Http\HttpClient.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Calendar\Google\GoogleApi;
use Shootbook\Calendar\Google\GoogleError;

/**
 * Calls Google with the site's access token (bkb_gcal_call()).
 */
final class WordPressGoogleApi implements GoogleApi {

	/**
	 * A call to the Calendar API.
	 *
	 * @param string                    $method GET, POST, PATCH or DELETE.
	 * @param string                    $path   Path after /calendar/v3/.
	 * @param array<string, int|string> $query  Query arguments.
	 * @param array<string, mixed>|null $body   JSON body.
	 * @return array<string, mixed>
	 * @throws GoogleError When the call did not work.
	 */
	public function call( string $method, string $path, array $query = array(), ?array $body = null ): array {
		$r = bkb_gcal_call( $method, $path, $query, $body );
		if ( is_wp_error( $r ) ) {
			throw new GoogleError( (string) $r->get_error_code(), $r->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- turned back into a WP_Error, never printed.
		}
		return $r;
	}
}
