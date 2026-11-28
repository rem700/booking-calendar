<?php
/**
 * Settings of the site owner.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core;

/**
 * The settings (the bkb_config option merged over the defaults). Read on each call,
 * so a change saved during the same page load is seen at once.
 */
interface Settings {

	/**
	 * One part of the settings, like 'schedule' or 'locations', or null.
	 *
	 * @param string $key Top-level key.
	 */
	public function get( string $key ): mixed;

	/**
	 * All settings.
	 *
	 * @return array<string, mixed>
	 */
	public function all(): array;

	/**
	 * A location of the settings by id, or null.
	 *
	 * @param string $id Location id.
	 * @return array<string, mixed>|null
	 */
	public function location( string $id ): ?array;
}
