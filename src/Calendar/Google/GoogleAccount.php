<?php
/**
 * Port: the connected Google account.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Calendar\Google;

/**
 * The Google account and calendar the site sends bookings to.
 */
interface GoogleAccount {

	/** Whether an account and a calendar are chosen. */
	public function connected(): bool;

	/** ID of the chosen calendar. */
	public function calendar(): string;

	/**
	 * Remembers the last error for the settings screen.
	 *
	 * @param string $message What went wrong.
	 */
	public function remember_error( string $message ): void;

	/** Remembers that a change reached Google; busy times are read again. */
	public function pushed(): void;
}
