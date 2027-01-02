<?php
/**
 * Cleaning of single values.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Settings;

use Shootbook\Texts\FormTexts;

/**
 * Small checks shared by the settings, the forms and the requests.
 */
final class Clean {

	/**
	 * One line of text without tags, cut to a length.
	 *
	 * @param mixed $v   The value.
	 * @param int   $max The most characters.
	 */
	public static function line( mixed $v, int $max = 200 ): string {
		return mb_substr( trim( sanitize_text_field( (string) $v ) ), 0, $max );
	}

	/**
	 * Texts by language; unknown languages are left out.
	 *
	 * @param mixed $v The value.
	 * @return array<string, string>
	 */
	public static function labels( mixed $v ): array {
		$out = array();
		foreach ( (array) $v as $k => $s ) {
			if ( in_array( $k, FormTexts::languages(), true ) ) {
				$out[ $k ] = sanitize_textarea_field( (string) $s );
			}
		}
		return $out;
	}

	/**
	 * A code: letters, digits, spaces, "_", "." and "-", up to 60 characters.
	 *
	 * @param mixed $v The value.
	 */
	public static function id( mixed $v ): string {
		return mb_substr( trim( (string) preg_replace( '/[^\p{L}\p{N} _.\-]/u', '', (string) $v ) ), 0, 60 );
	}

	/**
	 * A list of codes without empty and repeated ones.
	 *
	 * @param mixed $ids The codes as sent.
	 * @return list<string>
	 */
	public static function ids( mixed $ids ): array {
		return array_values( array_unique( array_filter( array_map( self::id( ... ), (array) $ids ), fn( $id ) => '' !== $id ) ) );
	}

	/**
	 * Opening hours by day of the week, 1 (Monday) to 7: array( open, close ), or null for a day off.
	 *
	 * @param mixed $v The value.
	 * @return array<int|string, array{0: float, 1: float}|null>
	 */
	public static function days( mixed $v ): array {
		$out = array();
		foreach ( (array) $v as $d => $h ) {
			$d = (string) (int) $d;
			if ( (int) $d < 1 || (int) $d > 7 ) {
				continue;
			}
			$out[ $d ] = ( is_array( $h ) && count( $h ) >= 2 ) ? array( max( 0, min( 24, (float) $h[0] ) ), max( 0, min( 24, (float) $h[1] ) ) ) : null;
		}
		return $out;
	}

	/**
	 * A price from the settings: a number from 0 up, with at most two decimals.
	 *
	 * @param mixed $v The value.
	 */
	public static function amount( mixed $v ): float|int {
		$v = is_string( $v ) ? str_replace( ',', '.', $v ) : $v;
		return is_numeric( $v ) ? round( max( 0, min( 1000000, (float) $v ) ), 2 ) : 0;
	}

	/**
	 * The parts of a list separated by commas, semicolons or spaces.
	 *
	 * @param string $v The list, such as e-mail addresses.
	 * @return list<string>
	 */
	public static function words( string $v ): array {
		$parts = preg_split( '/[\s,;]+/', $v );
		return false === $parts ? array() : $parts;
	}
}
