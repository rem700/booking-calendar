<?php
/**
 * Port: reading a request.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Booking;

/**
 * Turns what the form sent into the fields of a request.
 */
interface RequestReader {

	/**
	 * The fields, checked against the settings, or what is wrong.
	 *
	 * @param array<mixed> $p What the form sent.
	 * @return array<string, mixed>|RequestError
	 */
	public function read( array $p ): array|RequestError;
}
