<?php
/**
 * Checks the address the user is sent back to.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Mcp\OAuth;

/**
 * An exact match with a registered address. For a loopback address (localhost, 127.0.0.1, [::1])
 * the port is not compared (RFC 8252), because native apps like Claude Code take any free port.
 */
final class RedirectUri {

	private const LOOPBACK = array( 'localhost', '127.0.0.1', '[::1]', '::1' );

	/**
	 * Whether the address is one of the registered ones.
	 *
	 * @param string       $uri        The address from the request.
	 * @param list<string> $registered The client's addresses.
	 */
	public static function allowed( string $uri, array $registered ): bool {
		if ( in_array( $uri, $registered, true ) ) {
			return true;
		}
		$u = parse_url( $uri ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- core code without WordPress.
		if ( ! is_array( $u ) || 'http' !== ( $u['scheme'] ?? '' ) || ! in_array( strtolower( (string) ( $u['host'] ?? '' ) ), self::LOOPBACK, true ) ) {
			return false;
		}
		foreach ( $registered as $r ) {
			$p = parse_url( (string) $r ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- core code without WordPress.
			if ( is_array( $p ) && 'http' === ( $p['scheme'] ?? '' )
				&& strtolower( (string) ( $p['host'] ?? '' ) ) === strtolower( (string) ( $u['host'] ?? '' ) )
				&& ( $p['path'] ?? '' ) === ( $u['path'] ?? '' )
				&& ( $p['query'] ?? '' ) === ( $u['query'] ?? '' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether a client may register this address: https, or http on a loopback address.
	 *
	 * @param string $uri The address.
	 */
	public static function registrable( string $uri ): bool {
		$u = parse_url( $uri ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- core code without WordPress.
		if ( ! is_array( $u ) || isset( $u['fragment'] ) || '' === (string) ( $u['host'] ?? '' ) ) {
			return false;
		}
		$scheme = (string) ( $u['scheme'] ?? '' );
		return 'https' === $scheme || ( 'http' === $scheme && in_array( strtolower( (string) ( $u['host'] ?? '' ) ), self::LOOPBACK, true ) );
	}

	/**
	 * Whether the address is on this computer only.
	 *
	 * @param string $uri The address.
	 */
	public static function loopback( string $uri ): bool {
		return in_array( strtolower( (string) parse_url( $uri, PHP_URL_HOST ) ), self::LOOPBACK, true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- core code without WordPress.
	}

	/**
	 * The address with the code (or the error) added to its query.
	 *
	 * @param string                $uri  The redirect address.
	 * @param array<string, string> $args What to add.
	 */
	public static function with( string $uri, array $args ): string {
		$args = array_filter( $args, static fn ( string $v ): bool => '' !== $v );
		return $uri . ( str_contains( $uri, '?' ) ? '&' : '?' ) . http_build_query( $args, '', '&', PHP_QUERY_RFC3986 );
	}
}
