<?php
/**
 * The Google account in the bkb_gcal option.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Calendar\Google\GoogleAccount;

/**
 * Keys, the chosen calendar and the last results, kept in their own option.
 */
final class OptionGoogleAccount implements GoogleAccount {

	/**
	 * Whether an account and a calendar are chosen.
	 */
	public function connected(): bool {
		return bkb_gcal_connected();
	}

	/**
	 * ID of the chosen calendar.
	 */
	public function calendar(): string {
		return (string) bkb_gcal_get( 'calendar' );
	}

	/**
	 * Remembers the last error for the settings screen.
	 *
	 * @param string $message What went wrong.
	 */
	public function remember_error( string $message ): void {
		bkb_gcal_set( array( 'last_error' => $message ) );
	}

	/**
	 * Remembers the time of the last change sent; busy times are read again.
	 */
	public function pushed(): void {
		bkb_gcal_set( array( 'last_push' => time() ) );
		bkb_gcal_busy_flush();
	}
}
