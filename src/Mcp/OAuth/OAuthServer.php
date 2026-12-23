<?php
/**
 * The connector's OAuth 2.1 authorization server.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Mcp\OAuth;

use Closure;

/**
 * Authorization code with PKCE (S256), refresh tokens that change on every use, Dynamic Client
 * Registration and Client ID Metadata Documents. All clients are public: no client secrets.
 * The site owner approves a connection on a consent page; each connection can be removed.
 */
final class OAuthServer {

	public const SCOPE       = 'crm';
	public const ACCESS_TTL  = 3600;
	public const REFRESH_TTL = 60 * 86400;
	public const CODE_TTL    = 600;

	/** Most clients kept from open registration; older unused ones are dropped first. */
	public const MAX_CLIENTS = 50;

	/**
	 * The time.
	 *
	 * @var Closure(): int
	 */
	private Closure $now;

	/**
	 * Makes a random secret.
	 *
	 * @var Closure(): string
	 */
	private Closure $random;

	/**
	 * A server.
	 *
	 * @param OAuthStore               $store    Clients, codes, connections, tokens.
	 * @param ClientDirectory          $clients  Finds a client by id.
	 * @param string                   $issuer   The issuer address.
	 * @param string                   $mcp_url  The MCP server address that tokens are for.
	 * @param (Closure(): int)|null    $now    The time; for tests.
	 * @param (Closure(): string)|null $random A new random secret; for tests.
	 */
	public function __construct(
		private readonly OAuthStore $store,
		private readonly ClientDirectory $clients,
		public readonly string $issuer,
		public readonly string $mcp_url,
		?Closure $now = null,
		?Closure $random = null
	) {
		$this->now    = $now ?? static fn (): int => time();
		$this->random = $random ?? static fn (): string => bin2hex( random_bytes( 32 ) );
	}

	/**
	 * The authorization request, checked. Errors about the client or its address are shown on the
	 * site; other errors may go back to the client.
	 *
	 * @param array<string, mixed> $q The query of the authorization request.
	 * @return array{client_id: string, client_name: string, redirect_uri: string, state: string, challenge: string, scope: string, resource: string}
	 * @throws OAuthError When the request cannot be approved.
	 */
	public function check_authorize( array $q ): array {
		$client_id = self::str( $q, 'client_id' );
		$client    = '' !== $client_id ? $this->clients->find( $client_id ) : null;
		if ( ! $client ) {
			throw new OAuthError( 'invalid_client', 'Unknown client.' );
		}
		$redirect = self::str( $q, 'redirect_uri' );
		if ( '' === $redirect && 1 === count( $client['redirect_uris'] ) ) {
			$redirect = $client['redirect_uris'][0];
		}
		if ( ! RedirectUri::allowed( $redirect, $client['redirect_uris'] ) ) {
			throw new OAuthError( 'invalid_request', 'The redirect address is not registered for this client.' );
		}
		if ( 'code' !== self::str( $q, 'response_type' ) ) {
			throw new OAuthError( 'unsupported_response_type', 'Only response_type=code is supported.', 400, true );
		}
		$challenge = self::str( $q, 'code_challenge' );
		if ( '' === $challenge || 'S256' !== self::str( $q, 'code_challenge_method' ) || ! preg_match( '/^[A-Za-z0-9\-._~]{43,128}$/', $challenge ) ) {
			throw new OAuthError( 'invalid_request', 'PKCE with code_challenge_method=S256 is required.', 400, true );
		}
		$this->check_resource( self::str( $q, 'resource' ), true );
		return array(
			'client_id'    => $client['client_id'],
			'client_name'  => $client['client_name'],
			'redirect_uri' => $redirect,
			'state'        => self::str( $q, 'state' ),
			'challenge'    => $challenge,
			'scope'        => self::SCOPE,
			'resource'     => $this->mcp_url,
		);
	}

	/**
	 * The owner said yes: a code goes back to the client.
	 *
	 * @param array<string, string> $req  The checked request (check_authorize()).
	 * @param int                   $user The user who approved.
	 * @return string The address to send the browser to.
	 */
	public function approve( array $req, int $user ): string {
		$code = ( $this->random )();
		$this->store->save_code(
			self::hash( $code ),
			array(
				'client_id'    => $req['client_id'],
				'client_name'  => $req['client_name'],
				'redirect_uri' => $req['redirect_uri'],
				'challenge'    => $req['challenge'],
				'scope'        => $req['scope'],
				'user'         => $user,
				'expires'      => ( $this->now )() + self::CODE_TTL,
			)
		);
		return RedirectUri::with(
			$req['redirect_uri'],
			array(
				'code'  => $code,
				'state' => $req['state'],
				'iss'   => $this->issuer,
			)
		);
	}

	/**
	 * The owner said no.
	 *
	 * @param array<string, string> $req The checked request.
	 * @return string The address to send the browser to.
	 */
	public function deny( array $req ): string {
		return self::error_redirect( $req['redirect_uri'], $req['state'], new OAuthError( 'access_denied', 'The site owner did not allow the connection.' ), $this->issuer );
	}

	/**
	 * The client's address with an error.
	 *
	 * @param string     $redirect The redirect address.
	 * @param string     $state    The client's state.
	 * @param OAuthError $e        The error.
	 * @param string     $issuer   The issuer.
	 */
	public static function error_redirect( string $redirect, string $state, OAuthError $e, string $issuer ): string {
		return RedirectUri::with(
			$redirect,
			array(
				'error'             => $e->error,
				'error_description' => $e->getMessage(),
				'state'             => $state,
				'iss'               => $issuer,
			)
		);
	}

	/**
	 * The token endpoint: a code or a refresh token for new tokens.
	 *
	 * @param array<string, mixed> $p The form fields.
	 * @return array<string, mixed> The token answer.
	 * @throws OAuthError When the grant is not valid.
	 */
	public function token( array $p ): array {
		$client_id = self::str( $p, 'client_id' );
		$this->check_resource( self::str( $p, 'resource' ), false );
		switch ( self::str( $p, 'grant_type' ) ) {
			case 'authorization_code':
				$code = $this->store->take_code( self::hash( self::str( $p, 'code' ) ) );
				if ( ! $code || (int) $code['expires'] < ( $this->now )() ) {
					throw new OAuthError( 'invalid_grant', 'The code is not valid or has expired.' );
				}
				if ( '' !== $client_id && $client_id !== $code['client_id'] ) {
					throw new OAuthError( 'invalid_grant', 'The code was issued to another client.' );
				}
				if ( self::str( $p, 'redirect_uri' ) !== $code['redirect_uri'] && '' !== self::str( $p, 'redirect_uri' ) ) {
					throw new OAuthError( 'invalid_grant', 'The redirect address does not match.' );
				}
				$verifier = self::str( $p, 'code_verifier' );
				if ( ! preg_match( '/^[A-Za-z0-9\-._~]{43,128}$/', $verifier ) || ! hash_equals( (string) $code['challenge'], self::s256( $verifier ) ) ) {
					throw new OAuthError( 'invalid_grant', 'PKCE check failed.' );
				}
				$now   = ( $this->now )();
				$grant = array(
					'id'          => substr( ( $this->random )(), 0, 24 ),
					'client_id'   => (string) $code['client_id'],
					'client_name' => (string) $code['client_name'],
					'user'        => (int) $code['user'],
					'scope'       => (string) $code['scope'],
					'created'     => $now,
					'used'        => $now,
				);
				$this->store->save_grant( $grant );
				return $this->issue( $grant );
			case 'refresh_token':
				$hash = self::hash( self::str( $p, 'refresh_token' ) );
				$old  = $this->store->token( $hash );
				if ( ! $old || 'refresh' !== $old['type'] || (int) $old['expires'] < ( $this->now )() ) {
					throw new OAuthError( 'invalid_grant', 'The refresh token is not valid.' );
				}
				$grant = $this->store->grant( (string) $old['grant'] );
				if ( ! $grant || ( '' !== $client_id && $client_id !== $grant['client_id'] ) ) {
					throw new OAuthError( 'invalid_grant', 'The connection was removed.' );
				}
				$this->store->delete_token( $hash );
				return $this->issue( $grant );
			default:
				throw new OAuthError( 'unsupported_grant_type', 'Use authorization_code or refresh_token.' );
		}
	}

	/**
	 * The connection of a bearer token, or null when the token is not valid.
	 *
	 * @param string $authorization The Authorization header.
	 * @return array<string, mixed>|null
	 */
	public function verify( string $authorization ): ?array {
		if ( ! preg_match( '/^Bearer\s+(\S+)$/i', trim( $authorization ), $m ) ) {
			return null;
		}
		$t = $this->store->token( self::hash( $m[1] ) );
		if ( ! $t || 'access' !== $t['type'] || (int) $t['expires'] < ( $this->now )() ) {
			return null;
		}
		$grant = $this->store->grant( (string) $t['grant'] );
		if ( ! $grant ) {
			return null;
		}
		if ( ( $this->now )() - (int) $grant['used'] > 300 ) {
			$grant['used'] = ( $this->now )();
			$this->store->save_grant( $grant );
		}
		return $grant;
	}

	/**
	 * Dynamic Client Registration (RFC 7591). Every client is public.
	 *
	 * @param array<string, mixed>|null $meta The client's metadata.
	 * @return array<string, mixed> The registered client.
	 * @throws OAuthError When the metadata cannot be used.
	 */
	public function register( ?array $meta ): array {
		$uris = array_values( array_filter( (array) ( $meta['redirect_uris'] ?? array() ), 'is_string' ) );
		if ( ! $uris || count( $uris ) > 10 ) {
			throw new OAuthError( 'invalid_redirect_uri', 'Give one to ten redirect_uris.' );
		}
		foreach ( $uris as $u ) {
			if ( ! RedirectUri::registrable( $u ) ) {
				throw new OAuthError( 'invalid_redirect_uri', 'A redirect address must use https, or http on localhost.' );
			}
		}
		$name   = trim( strip_tags( (string) ( $meta['client_name'] ?? '' ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- core code without WordPress.
		$client = array(
			'client_id'                  => 'sb_' . substr( ( $this->random )(), 0, 32 ),
			'client_id_issued_at'        => ( $this->now )(),
			'client_name'                => '' !== $name ? mb_substr( $name, 0, 80 ) : 'MCP client',
			'redirect_uris'              => $uris,
			'grant_types'                => array( 'authorization_code', 'refresh_token' ),
			'response_types'             => array( 'code' ),
			'token_endpoint_auth_method' => 'none',
		);
		$this->store->save_client( $client );
		return $client;
	}

	/**
	 * Authorization server metadata (RFC 8414).
	 *
	 * @param string $authorize Address of the authorization endpoint.
	 * @param string $token     Address of the token endpoint.
	 * @param string $register  Address of the registration endpoint.
	 * @return array<string, mixed>
	 */
	public function metadata( string $authorize, string $token, string $register ): array {
		return array(
			'issuer'                                => $this->issuer,
			'authorization_endpoint'                => $authorize,
			'token_endpoint'                        => $token,
			'registration_endpoint'                 => $register,
			'scopes_supported'                      => array( self::SCOPE, 'offline_access' ),
			'response_types_supported'              => array( 'code' ),
			'response_modes_supported'              => array( 'query' ),
			'grant_types_supported'                 => array( 'authorization_code', 'refresh_token' ),
			'token_endpoint_auth_methods_supported' => array( 'none' ),
			'code_challenge_methods_supported'      => array( 'S256' ),
			'client_id_metadata_document_supported' => true,
			'authorization_response_iss_parameter_supported' => true,
		);
	}

	/**
	 * Protected resource metadata (RFC 9728) of the MCP server.
	 *
	 * @return array<string, mixed>
	 */
	public function resource_metadata(): array {
		return array(
			'resource'                 => $this->mcp_url,
			'authorization_servers'    => array( $this->issuer ),
			'scopes_supported'         => array( self::SCOPE ),
			'bearer_methods_supported' => array( 'header' ),
			'resource_name'            => 'Shootbook',
		);
	}

	/**
	 * New access and refresh tokens for a connection.
	 *
	 * @param array<string, mixed> $grant The connection.
	 * @return array<string, mixed>
	 */
	private function issue( array $grant ): array {
		$now     = ( $this->now )();
		$access  = 'sba_' . ( $this->random )();
		$refresh = 'sbr_' . ( $this->random )();
		$this->store->save_token(
			self::hash( $access ),
			array(
				'grant'   => $grant['id'],
				'type'    => 'access',
				'expires' => $now + self::ACCESS_TTL,
			)
		);
		$this->store->save_token(
			self::hash( $refresh ),
			array(
				'grant'   => $grant['id'],
				'type'    => 'refresh',
				'expires' => $now + self::REFRESH_TTL,
			)
		);
		return array(
			'access_token'  => $access,
			'token_type'    => 'Bearer',
			'expires_in'    => self::ACCESS_TTL,
			'refresh_token' => $refresh,
			'scope'         => $grant['scope'],
		);
	}

	/**
	 * The resource must be this MCP server, when it is given.
	 *
	 * @param string $target   The resource parameter.
	 * @param bool   $redirect Whether the error may go back to the client.
	 * @throws OAuthError When the token would be for another server.
	 */
	private function check_resource( string $target, bool $redirect ): void {
		if ( '' !== $target && rtrim( $target, '/' ) !== rtrim( $this->mcp_url, '/' ) ) {
			throw new OAuthError( 'invalid_target', 'Tokens of this server are only for ' . $this->mcp_url, 400, $redirect ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- an OAuth error, not HTML.
		}
	}

	/**
	 * The code challenge of a verifier (S256).
	 *
	 * @param string $verifier The code verifier.
	 */
	public static function s256( string $verifier ): string {
		return rtrim( strtr( base64_encode( hash( 'sha256', $verifier, true ) ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- base64url of the PKCE hash.
	}

	/**
	 * How a code or token is stored.
	 *
	 * @param string $secret The code or token.
	 */
	public static function hash( string $secret ): string {
		return hash( 'sha256', $secret );
	}

	/**
	 * A string parameter.
	 *
	 * @param array<string, mixed> $a   The parameters.
	 * @param string               $key The name.
	 */
	private static function str( array $a, string $key ): string {
		return is_string( $a[ $key ] ?? null ) ? trim( $a[ $key ] ) : '';
	}
}
