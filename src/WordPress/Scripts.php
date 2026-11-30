<?php
/**
 * The plugin scripts built from js/ into assets/.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

/**
 * Registers a built script with the WordPress scripts it needs: the build lists them in
 * assets/<name>.asset.php. The version stays the plugin version, as before the build.
 */
final class Scripts {

	/**
	 * Registers the script.
	 *
	 * @param non-empty-string       $handle The script handle.
	 * @param non-empty-string       $name   The file name in assets/ without ".js".
	 * @param list<non-empty-string> $deps   Scripts of the plugin it needs besides the WordPress ones.
	 */
	public static function register( string $handle, string $name, array $deps = array() ): void {
		wp_register_script( $handle, BKB_URL . 'assets/' . $name . '.js', array_merge( self::dependencies( $name ), $deps ), BKB_VER, true );
	}

	/**
	 * Registers and enqueues the script.
	 *
	 * @param non-empty-string       $handle The script handle.
	 * @param non-empty-string       $name   The file name in assets/ without ".js".
	 * @param list<non-empty-string> $deps   Scripts of the plugin it needs besides the WordPress ones.
	 */
	public static function enqueue( string $handle, string $name, array $deps = array() ): void {
		self::register( $handle, $name, $deps );
		wp_enqueue_script( $handle );
	}

	/**
	 * The WordPress scripts the build found in the file, such as wp-i18n.
	 *
	 * @param non-empty-string $name The file name in assets/ without ".js".
	 * @return list<non-empty-string>
	 */
	public static function dependencies( string $name ): array {
		$file = BKB_DIR . 'assets/' . $name . '.asset.php';
		$info = is_readable( $file ) ? require $file : array();
		$deps = array();
		foreach ( is_array( $info ) ? (array) ( $info['dependencies'] ?? array() ) : array() as $dep ) {
			if ( is_string( $dep ) && '' !== $dep ) {
				$deps[] = $dep;
			}
		}
		return $deps;
	}
}
