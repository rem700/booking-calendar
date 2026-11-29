<?php
/**
 * Clock of the site.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use DateTimeZone;
use Shootbook\Core\Clock;

/**
 * The real time and the time zone from Settings → General.
 */
final class WordPressClock implements Clock {

	/**
	 * Current Unix time.
	 */
	public function now(): int {
		return time();
	}

	/**
	 * Time zone of the site.
	 */
	public function timezone(): DateTimeZone {
		return wp_timezone();
	}
}
