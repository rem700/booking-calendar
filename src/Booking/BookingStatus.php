<?php
/**
 * Status of a request.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Booking;

/**
 * Where a request stands. The value is what the _bkb_status meta field holds.
 */
enum BookingStatus: string {
	case Pending   = 'pending';
	case Confirmed = 'confirmed';
	case Declined  = 'declined';

	/**
	 * Whether a request in this status takes its time in the calendar.
	 */
	public function takes_time(): bool {
		return self::Declined !== $this; // phpcs:ignore PHPCompatibility.Variables.ForbiddenThisUseContexts -- an enum case is an object.
	}
}
