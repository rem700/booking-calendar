<?php
/**
 * A request that got no answer.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core\Http;

/**
 * The server could not be reached, the time ran out, or the address was refused. An answer with
 * an error status is not this: it comes back as an HttpResponse.
 */
final class HttpError extends \RuntimeException {

	/**
	 * The error.
	 *
	 * @param string $reason  A short code, such as http_request_failed.
	 * @param string $message What happened.
	 */
	public function __construct( public readonly string $reason, string $message ) {
		parent::__construct( $message );
	}
}
