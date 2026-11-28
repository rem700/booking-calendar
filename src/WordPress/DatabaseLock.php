<?php
/**
 * Database lock.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Booking\Lock;

/**
 * A MySQL named lock shared by all PHP processes of the site; waits up to 10 seconds.
 */
final class DatabaseLock implements Lock {

	/**
	 * Takes the lock.
	 */
	public function acquire(): bool {
		global $wpdb;
		return '1' === (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 10)', $this->name() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a lock, not data.
	}

	/**
	 * Gives the lock back.
	 */
	public function release(): void {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $this->name() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a lock, not data.
	}

	/**
	 * Name of the lock, one per site.
	 */
	private function name(): string {
		global $wpdb;
		return $wpdb->prefix . 'bkb_request';
	}
}
