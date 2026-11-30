<?php
/**
 * An admin screen.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Admin;

/**
 * A controller of one admin screen: its menu item, scripts and forms.
 */
interface Screen {

	/** Adds the hooks of the screen. */
	public function register(): void;
}
