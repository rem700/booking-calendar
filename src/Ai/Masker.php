<?php
/**
 * Hides e-mail addresses and phone numbers from the model.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Ai;

/**
 * Puts [EMAIL_1], [PHONE_1] and so on in place of contacts before a text goes to Claude,
 * and the real values back into the answer. The same value always gets the same mark.
 */
final class Masker {

	/**
	 * Mark => real value.
	 *
	 * @var array<string, string>
	 */
	private array $map = array();

	/**
	 * The text with marks in place of e-mail addresses and phone numbers.
	 *
	 * @param string $text Any text.
	 */
	public function mask( string $text ): string {
		$text = (string) preg_replace_callback(
			'/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',
			fn ( array $m ): string => $this->mark( 'EMAIL', $m[0] ),
			$text
		);
		return (string) preg_replace_callback(
			'/(?<![\w.:\/\-])\+?\d[\d ()\-]{6,}\d(?![\w.:\/\-])/u',
			function ( array $m ): string {
				$digits = (string) preg_replace( '/\D/', '', $m[0] );
				// Dates like 2027-01-12 or 12-01-2027 stay, so do short numbers like prices.
				if ( strlen( $digits ) < 8 || preg_match( '/^\d{1,4}-\d{1,2}-\d{1,4}$/', $m[0] ) ) {
					return $m[0];
				}
				return $this->mark( 'PHONE', $m[0] );
			},
			$text
		);
	}

	/**
	 * The text with the real values in place of the marks.
	 *
	 * @param string $text An answer of the model.
	 */
	public function unmask( string $text ): string {
		return strtr( $text, $this->map );
	}

	/**
	 * Every string in an answer with the real values back.
	 *
	 * @param mixed $data A decoded JSON answer, or a string.
	 * @return mixed
	 */
	public function unmask_all( mixed $data ): mixed {
		if ( is_string( $data ) ) {
			return $this->unmask( $data );
		}
		if ( is_array( $data ) ) {
			return array_map( fn ( $v ) => $this->unmask_all( $v ), $data );
		}
		return $data;
	}

	/**
	 * The mark of a value, made on first use.
	 *
	 * @param string $kind  EMAIL or PHONE.
	 * @param string $value The real value.
	 */
	private function mark( string $kind, string $value ): string {
		$found = array_search( $value, $this->map, true );
		if ( false !== $found ) {
			return (string) $found;
		}
		$n = 1;
		foreach ( array_keys( $this->map ) as $k ) {
			if ( str_starts_with( (string) $k, '[' . $kind . '_' ) ) {
				++$n;
			}
		}
		$mark               = '[' . $kind . '_' . $n . ']';
		$this->map[ $mark ] = $value;
		return $mark;
	}
}
