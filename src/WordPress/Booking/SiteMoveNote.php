<?php
/**
 * The note about a moved booking.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Booking;

use Shootbook\Booking\MoveNote;

/**
 * Dates in the time zone of the site, text in its language.
 */
final class SiteMoveNote implements MoveNote {

	/**
	 * The line.
	 *
	 * @param int $from Old start, Unix time.
	 * @param int $to   New start, Unix time.
	 */
	public function text( int $from, int $to ): string {
		$tz = wp_timezone();
		/* translators: 1: old date and time, 2: new date and time */
		return sprintf( __( 'Moved from %1$s to %2$s', 'shootbook' ), (string) wp_date( 'j.m.Y H:i', $from, $tz ), (string) wp_date( 'j.m.Y H:i', $to, $tz ) );
	}
}
