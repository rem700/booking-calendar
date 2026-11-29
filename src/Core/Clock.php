<?php
/**
 * Current time.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core;

use DateTimeZone;

/**
 * Current time and the site's time zone; tests use a fixed one.
 */
interface Clock {

	/**
	 * Current Unix time.
	 */
	public function now(): int;

	/**
	 * Time zone of the site.
	 */
	public function timezone(): DateTimeZone;
}
