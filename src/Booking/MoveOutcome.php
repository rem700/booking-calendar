<?php
/**
 * Result of moving a request.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Booking;

/**
 * How moving a request to another time ended. The values go into the address of the request page.
 */
enum MoveOutcome: string {
	case Moved = 'ok';
	case Busy  = 'busy';
	case Bad   = 'bad';
}
