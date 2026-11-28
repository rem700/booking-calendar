<?php
/**
 * Result of sending a request.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Booking;

/**
 * How sending a request ended.
 */
enum SubmitOutcome: string {
	case Saved    = 'saved';
	case Busy     = 'busy';
	case Taken    = 'taken';
	case NotSaved = 'save';

	/**
	 * HTTP status for the form.
	 */
	public function http_status(): int {
		return match ( $this ) { // phpcs:ignore PHPCompatibility.Variables.ForbiddenThisUseContexts -- an enum case is an object.
			self::Saved    => 200,
			self::Busy     => 503,
			self::Taken    => 409,
			self::NotSaved => 500,
		};
	}
}
