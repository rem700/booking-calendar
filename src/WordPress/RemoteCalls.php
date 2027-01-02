<?php
/**
 * Calls to other servers.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Core\Http\HttpClient;
use Shootbook\Core\Http\HttpError;
use Shootbook\Core\Http\HttpRequest;
use Shootbook\Core\Http\HttpResponse;
use WP_Error;

/**
 * The HttpClient for the WordPress side, which knows errors as WP_Error.
 */
final class RemoteCalls {

	/**
	 * Sets up the service.
	 *
	 * @param HttpClient $http Sends the requests.
	 */
	public function __construct(
		private readonly HttpClient $http
	) {
	}

	/**
	 * The answer, or WP_Error when there is none.
	 *
	 * @param HttpRequest $request The request.
	 */
	public function send( HttpRequest $request ): HttpResponse|WP_Error {
		try {
			return $this->http->send( $request );
		} catch ( HttpError $e ) {
			return new WP_Error( $e->reason, $e->getMessage() );
		}
	}
}
