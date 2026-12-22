<?php
/**
 * Templates of the admin screens.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Admin;

use InvalidArgumentException;

/**
 * Renders a PHP template from the templates folder. A template gets its data as $v and
 * escapes everything it prints; it does not read the request or the database itself.
 */
final class View {

	/**
	 * Sets up the view.
	 *
	 * @param string $dir Folder of the templates, with a slash at the end.
	 */
	public function __construct( private readonly string $dir ) {
	}

	/**
	 * Prints a template.
	 *
	 * @param string               $name Like admin/settings: letters, digits, "-", "_" and "/".
	 * @param array<string, mixed> $v    Data of the template.
	 * @throws InvalidArgumentException For a name that is not a template.
	 */
	public function render( string $name, array $v = array() ): void {
		$file = $this->path( $name );
		( static function ( string $file, array $v ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- $v is read by the template.
			require $file;
		} )( $file, $v );
	}

	/**
	 * A template as a string.
	 *
	 * @param string               $name Like admin/settings.
	 * @param array<string, mixed> $v    Data of the template.
	 */
	public function capture( string $name, array $v = array() ): string {
		ob_start();
		try {
			$this->render( $name, $v );
		} finally {
			$out = (string) ob_get_clean();
		}
		return $out;
	}

	/**
	 * Full path of a template.
	 *
	 * @param string $name Like admin/settings.
	 * @throws InvalidArgumentException For a name that is not a template.
	 */
	private function path( string $name ): string {
		if ( ! preg_match( '~^[a-z0-9_-]+(/[a-z0-9_-]+)*$~', $name ) || ! is_file( $this->dir . $name . '.php' ) ) {
			throw new InvalidArgumentException( 'No template ' . $name ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- for developers, never shown on a page.
		}
		return $this->dir . $name . '.php';
	}
}
