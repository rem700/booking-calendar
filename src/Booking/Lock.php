<?php
/**
 * Lock for saving requests.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Booking;

/**
 * Lets one request at a time go from the check of the time to the save, so two visitors
 * can not take the same time together.
 */
interface Lock {

	/**
	 * Takes the lock, waiting a little if another request holds it.
	 *
	 * @return bool Whether the lock was taken.
	 */
	public function acquire(): bool;

	/**
	 * Gives the lock back.
	 */
	public function release(): void;
}
