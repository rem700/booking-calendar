<?php
/**
 * Requests to other servers: Google, Instagram, calendar links.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core\Http;

/**
 * Sends a request and gives back the answer.
 */
interface HttpClient {

	/**
	 * Sends the request.
	 *
	 * @param HttpRequest $request The request.
	 * @throws HttpError When there is no answer.
	 */
	public function send( HttpRequest $request ): HttpResponse;
}
