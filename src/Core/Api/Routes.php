<?php
/**
 * The plugin's API addresses.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core\Api;

/**
 * Adds an address under /bk-booking/v1/. Called on the "rest_api_init" action.
 */
interface Routes {

	public const NAMESPACE = 'bk-booking/v1';

	/**
	 * Adds an address.
	 *
	 * @param string                           $method     GET or POST.
	 * @param string                           $path       Like "/slots".
	 * @param callable(ApiRequest):ApiResponse $handler    What answers.
	 * @param string                           $capability The capability the user needs; '' for everybody.
	 */
	public function add( string $method, string $path, callable $handler, string $capability = '' ): void;
}
