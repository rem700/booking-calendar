<?php
/**
 * The Instagram account in the bkb_instagram option.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Instagram;

/**
 * The token and the app secret are kept in their own option, never in the settings export.
 */
final class InstagramAccount {

	/**
	 * One value of the account, or all of them.
	 *
	 * @param string|null $key The value, or null for all.
	 */
	public function get( ?string $key = null ): mixed {
		$o = wp_parse_args(
			(array) get_option( 'bkb_instagram', array() ),
			array(
				'secret'     => '',
				'token'      => '',
				'expires'    => 0,
				'ig_id'      => '',
				'username'   => '',
				'verify'     => '',
				'last_sync'  => 0,
				'last_hook'  => 0,
				'last_error' => '',
			)
		);
		if ( '' === $o['verify'] ) {
			$o['verify'] = wp_generate_password( 32, false );
			update_option( 'bkb_instagram', $o, false );
		}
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
		update_option( 'bkb_instagram', array_merge( $this->all(), $data ), false );
	}

	/**
	 * Whether an account is connected.
	 */
	public function connected(): bool {
		$o = $this->get();
		return '' !== $o['token'] && '' !== $o['ig_id'];
	}

	/**
	 * The address Instagram sends new messages to.
	 */
	public static function webhook_url(): string {
		return rest_url( 'bk-booking/v1/instagram' );
	}
}
