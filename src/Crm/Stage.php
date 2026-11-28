<?php
/**
 * Stage of a client.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Crm;

/**
 * Pipeline stages, in order. The value is what the stage column holds.
 */
enum Stage: string {
	case New       = 'new';
	case Replied   = 'replied';
	case Confirmed = 'confirmed';
	case Prepaid   = 'prepaid';
	case Done      = 'done';
	case Photos    = 'photos';
	case Review    = 'review';
	case Lost      = 'lost';

	/**
	 * Whether the client still waits for an answer (the morning summary lists the quiet ones).
	 */
	public function is_waiting(): bool {
		return self::New === $this || self::Replied === $this; // phpcs:ignore PHPCompatibility.Variables.ForbiddenThisUseContexts -- an enum case is an object.
	}

	/**
	 * The stage of a client made from an older request: confirmed (done when it is over), lost when declined.
	 *
	 * @param string $status Status of the request.
	 * @param bool   $over   Whether the booking has ended.
	 */
	public static function from_old_request( string $status, bool $over ): self {
		return match ( $status ) {
			'confirmed' => $over ? self::Done : self::Confirmed,
			'declined'  => self::Lost,
			default     => self::New,
		};
	}
}
