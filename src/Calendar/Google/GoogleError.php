<?php
/**
 * An error from Google.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Calendar\Google;

use RuntimeException;

/**
 * A call to Google that did not work. The code is the HTTP status for Google's own answers,
 * or a word such as http_request_failed when Google could not be reached.
 */
final class GoogleError extends RuntimeException {

	/**
	 * Makes the error.
	 *
	 * @param string $error_code HTTP status or another code.
	 * @param string $text       Message for the owner.
	 */
	public function __construct( public readonly string $error_code, string $text ) {
		parent::__construct( $text );
	}

	/** Whether Google answered (and the next request may work), rather than not being reached. */
	public function is_answer(): bool {
		return is_numeric( $this->error_code );
	}

	/** Whether the event is gone from Google for good. */
	public function is_gone(): bool {
		return in_array( $this->error_code, array( '404', '410' ), true );
	}
}
