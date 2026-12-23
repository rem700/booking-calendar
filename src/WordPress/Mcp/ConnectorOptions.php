<?php
/**
 * Settings of the connector for the Claude app.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Mcp;

/**
 * Option bkb_mcp: whether the connector is on and whether Claude may change the CRM.
 */
final class ConnectorOptions {

	public const OPTION = 'bkb_mcp';

	/**
	 * The settings.
	 *
	 * @return array{on: bool, writes: bool}
	 */
	public static function get(): array {
		$o = get_option( self::OPTION, array() );
		$o = is_array( $o ) ? $o : array();
		return array(
			'on'     => ! empty( $o['on'] ),
			'writes' => ! empty( $o['writes'] ),
		);
	}

	/**
	 * Saves the settings.
	 *
	 * @param bool $on     Whether the connector answers.
	 * @param bool $writes Whether the tools that change the CRM are offered.
	 */
	public static function set( bool $on, bool $writes ): void {
		update_option(
			self::OPTION,
			array(
				'on'     => $on,
				'writes' => $writes,
			),
			false
		);
	}

	/** The address of the MCP server, which the owner pastes into the Claude app. */
	public static function mcp_url(): string {
		return rest_url( 'bk-booking/v1/mcp' );
	}

	/** The issuer of the authorization server. */
	public static function issuer(): string {
		return rest_url( 'bk-booking/v1/oauth' );
	}

	/** The address of the protected resource metadata. */
	public static function resource_metadata_url(): string {
		return rest_url( 'bk-booking/v1/oauth/resource' );
	}

	/** Why the connector cannot work on this site, or ''. */
	public static function problem(): string {
		if ( ! str_starts_with( self::mcp_url(), 'https://' ) ) {
			return __( 'The site must open over https. The Claude app connects only to https addresses.', 'shootbook' );
		}
		if ( str_contains( self::mcp_url(), '?' ) ) {
			return __( 'Turn on pretty permalinks in Settings → Permalinks (any setting except Plain).', 'shootbook' );
		}
		return '';
	}
}
