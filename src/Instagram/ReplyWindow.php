<?php
/**
 * The 24 hours to answer in Direct.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Instagram;

/**
 * Instagram lets a business write to a person only within 24 hours of the person's last message.
 */
final class ReplyWindow {

	public const HOURS = 24;

	/**
	 * Until when the studio can write (Unix time), or 0 when it cannot now.
	 *
	 * @param string|null $last_in Time of the person's last message, UTC, like 2026-12-03 12:00:00.
	 * @param int         $now     Current Unix time.
	 */
	public static function until( ?string $last_in, int $now ): int {
		if ( null === $last_in || '' === $last_in ) {
			return 0;
		}
		$until = (int) strtotime( $last_in . ' UTC' ) + self::HOURS * 3600;
		return $until > $now ? $until : 0;
	}
}
