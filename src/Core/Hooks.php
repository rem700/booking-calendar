<?php
/**
 * Actions and filters.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core;

/**
 * The plugin's public hooks (bkb_request_saved, bkb_price…), so classes can run them without WordPress.
 */
interface Hooks {

	/**
	 * Runs a filter and returns the filtered value.
	 *
	 * @param non-empty-string $name  Hook name.
	 * @param mixed            $value Value to filter.
	 * @param mixed            ...$args More arguments for the callbacks.
	 */
	public function filter( string $name, mixed $value, mixed ...$args ): mixed;

	/**
	 * Runs an action.
	 *
	 * @param non-empty-string $name Hook name.
	 * @param mixed            ...$args Arguments for the callbacks.
	 */
	public function action( string $name, mixed ...$args ): void;
}
