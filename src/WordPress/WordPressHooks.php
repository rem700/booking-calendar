<?php
/**
 * WordPress actions and filters.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Core\Hooks;

/**
 * Runs the plugin's hooks with apply_filters() and do_action().
 */
final class WordPressHooks implements Hooks {

	/**
	 * Runs a filter and returns the filtered value.
	 *
	 * @param non-empty-string $name  Hook name.
	 * @param mixed            $value Value to filter.
	 * @param mixed            ...$args More arguments for the callbacks.
	 */
	public function filter( string $name, mixed $value, mixed ...$args ): mixed {
		return apply_filters( $name, $value, ...$args ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- the names are the plugin's bkb_* hooks.
	}

	/**
	 * Runs an action.
	 *
	 * @param non-empty-string $name Hook name.
	 * @param mixed            ...$args Arguments for the callbacks.
	 */
	public function action( string $name, mixed ...$args ): void {
		do_action( $name, ...$args ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- the names are the plugin's bkb_* hooks.
	}
}
