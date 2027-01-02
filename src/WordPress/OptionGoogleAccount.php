<?php
/**
 * The Google account in the bkb_gcal option.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Calendar\Google\GoogleAccount;
use Shootbook\Calendar\Google\GoogleSync;

/**
 * Keys, the chosen calendar and the last results, kept in their own option, never in the settings export.
 */
final class OptionGoogleAccount implements GoogleAccount {

	/**
	 * One value of the account, or all of them.
	 *
	 * @param string|null $key The value, or null for all.
	 */
	public function get( ?string $key = null ): mixed {
		$o = wp_parse_args(
			(array) get_option( 'bkb_gcal', array() ),
			array(
				'client_id'     => '',
				'client_secret' => '',
				'refresh'       => '',
				'token'         => '',
				'expires'       => 0,
				'account'       => '',
				'calendar'      => '',
				'calendar_name' => '',
				'pending'       => false,
				'busy'          => true,
				'last_error'    => '',
				'last_push'     => 0,
			)
		);
		return null === $key ? $o : $o[ $key ];
	}

	/**
	 * All the values of the account.
	 *
	 * @return array<string, mixed>
	 */
	public function all(): array {
		return (array) $this->get();
	}

	/**
	 * Changes values of the account.
	 *
	 * @param array<string, mixed> $data Values to change.
	 */
	public function set( array $data ): void {
		update_option( 'bkb_gcal', array_merge( $this->all(), $data ), false );
	}

	/**
	 * Whether an account and a calendar are chosen.
	 */
	public function connected(): bool {
		$o = $this->get();
		return '' !== $o['refresh'] && '' !== $o['calendar'];
	}

	/**
	 * ID of the chosen calendar.
	 */
	public function calendar(): string {
		return (string) $this->get( 'calendar' );
	}

	/**
	 * Path of the events of a calendar; the chosen one by default.
	 *
	 * @param string|null $cal Calendar ID.
	 */
	public function events_path( ?string $cal = null ): string {
		return GoogleSync::events_path( $cal ?? $this->calendar() );
	}

	/**
	 * Remembers the last error for the settings screen.
	 *
	 * @param string $message What went wrong.
	 */
	public function remember_error( string $message ): void {
		$this->set( array( 'last_error' => $message ) );
	}

	/**
	 * Remembers the time of the last change sent; busy times are read again.
	 */
	public function pushed(): void {
		$this->set( array( 'last_push' => time() ) );
		$this->forget_busy();
	}

	/**
	 * Makes the kept busy times old, so they are read from Google again.
	 */
	public function forget_busy(): void {
		update_option( 'bkb_gcal_busy_ver', (int) get_option( 'bkb_gcal_busy_ver', 0 ) + 1, false );
	}
}
