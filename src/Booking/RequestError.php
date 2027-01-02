<?php
/**
 * Why a request cannot be read.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Booking;

/**
 * The codes are known to the form on the page.
 */
enum RequestError: string {

	case Spam   = 'spam';
	case Fields = 'fields';

	/**
	 * HTTP status for the error.
	 */
	public function http_status(): int {
		return match ( $this ) { // phpcs:ignore PHPCompatibility.Variables.ForbiddenThisUseContexts -- an enum case is an object.
			self::Spam   => 400,
			self::Fields => 422,
		};
	}
}
