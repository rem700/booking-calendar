<?php
/**
 * Loads the classes of the Shootbook namespace from src/ (PSR-4).
 *
 * The plugin has no runtime dependencies, so it does not need Composer on the site:
 * this small loader does the same as Composer's for the plugin's own classes.
 *
 * @package Shootbook
 */

declare(strict_types=1);

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'Shootbook\\';
		if ( 0 !== strncmp( $class_name, $prefix, strlen( $prefix ) ) ) {
			return;
		}
		$file = __DIR__ . '/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
		if ( is_file( $file ) ) {
			require $file;
		}
	}
);
