<?php
/**
 * Settings from the bkb_config option.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Core\Settings;

/**
 * Reads the settings through bkb_cfg(), which merges the option over the defaults.
 */
final class OptionSettings implements Settings {

	/**
	 * One part of the settings, or null.
	 *
	 * @param string $key Top-level key.
	 */
	public function get( string $key ): mixed {
		return bkb_cfg( $key );
	}

	/**
	 * All settings.
	 *
	 * @return array<string, mixed>
	 */
	public function all(): array {
		return (array) bkb_cfg();
	}

	/**
	 * A location of the settings by id, or null.
	 *
	 * @param string $id Location id.
	 * @return array<string, mixed>|null
	 */
	public function location( string $id ): ?array {
		$l = '' === $id ? null : bkb_location( $id );
		return is_array( $l ) ? $l : null;
	}
}
