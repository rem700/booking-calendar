<?php
/**
 * Instagram user name.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Crm;

/**
 * Turns what people type for an Instagram account into the bare handle.
 */
final class InstagramHandle {

	/**
	 * "@name", "name" or an instagram.com link: the bare handle in lower case.
	 *
	 * @param string $value What was typed.
	 */
	public static function normalize( string $value ): string {
		$v = strtolower( trim( $value ) );
		if ( preg_match( '~instagram\.com/([a-z0-9._]+)~', $v, $m ) ) {
			$v = $m[1];
		}
		return (string) preg_replace( '/[^a-z0-9._]/', '', ltrim( $v, '@' ) );
	}
}
