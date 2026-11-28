<?php
/**
 * Module of the plugin.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core;

/**
 * One part of the plugin (requests, CRM, Google Calendar…): its services and its WordPress hooks.
 *
 * All providers register their services first, then all of them boot, so a provider may use
 * another one's services in boot() whatever their order.
 */
interface ServiceProvider {

	/**
	 * Adds the module's services to the container. Must not touch WordPress.
	 *
	 * @param Container $container The plugin's services.
	 */
	public function register( Container $container ): void;

	/**
	 * Connects the module to WordPress: actions, filters, routes.
	 *
	 * @param Container $container The plugin's services.
	 */
	public function boot( Container $container ): void;
}
