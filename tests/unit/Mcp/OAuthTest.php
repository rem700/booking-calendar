<?php
/**
 * Tests of the connector's OAuth server.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Mcp;

use PHPUnit\Framework\TestCase;
use Shootbook\Mcp\OAuth\OAuthError;
use Shootbook\Mcp\OAuth\OAuthServer;
use Shootbook\Mcp\OAuth\RedirectUri;
use Shootbook\Tests\Fakes\MemoryOAuth;

/**
 * Registration, the code flow with PKCE, refresh rotation, token checks and removal.
 */
final class OAuthTest extends TestCase {

	private const MCP      = 'https://studio.test/wp-json/bk-booking/v1/mcp';
	private const ISSUER   = 'https://studio.test/wp-json/bk-booking/v1/oauth';
	private const CALLBACK = 'https://claude.ai/api/mcp/auth_callback';
	private const VERIFIER = 'abcdefghijklmnopqrstuvwxyz0123456789-._~ABCDEFG';

	private MemoryOAuth $store;

	private int $now = 1000000;

	private int $n = 0;

	private OAuthServer $server;

	protected function setUp(): void {
		$this->store  = new MemoryOAuth();
		$this->server = new OAuthServer(
			$this->store,
			$this->store,
			self::ISSUER,
			self::MCP,
			fn (): int => $this->now,
			fn (): string => str_pad( (string) ++$this->n, 64, 'x' )
		);
	}

	/**
	 * A registered client and a checked request.
	 *
	 * @param array<string, string> $over Fields to change.
	 * @return array{client_id: string, client_name: string, redirect_uri: string, state: string, challenge: string, scope: string, resource: string}
	 */
	private function request( array $over = array() ): array {
		$c = $this->server->register(
			array(
				'client_name'   => 'Claude',
				'redirect_uris' => array( self::CALLBACK, 'http://localhost/callback' ),
			)
		);
		return $this->server->check_authorize(
			$over + array(
				'client_id'             => $c['client_id'],
				'redirect_uri'          => self::CALLBACK,
				'response_type'         => 'code',
				'code_challenge'        => OAuthServer::s256( self::VERIFIER ),
				'code_challenge_method' => 'S256',
				'state'                 => 'st1',
				'resource'              => self::MCP,
				'scope'                 => 'crm offline_access',
			)
		);
	}

	/**
	 * The code from the redirect address.
	 *
	 * @param string $url The redirect address.
	 */
	private static function code( string $url ): string {
		parse_str( (string) parse_url( $url, PHP_URL_QUERY ), $q ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- tests run without WordPress.
		return is_string( $q['code'] ?? null ) ? $q['code'] : '';
	}

	public function test_registration_makes_a_public_client(): void {
		$c = $this->server->register(
			array(
				'client_name'                => '<b>Claude</b>',
				'redirect_uris'              => array( self::CALLBACK ),
				'token_endpoint_auth_method' => 'client_secret_post',
			)
		);
		$this->assertStringStartsWith( 'sb_', $c['client_id'] );
		$this->assertSame( 'none', $c['token_endpoint_auth_method'] );
		$this->assertSame( 'Claude', $c['client_name'] );
		$this->assertArrayNotHasKey( 'client_secret', $c );
	}

	public function test_registration_refuses_plain_http_and_fragments(): void {
		foreach ( array( array( 'http://evil.test/cb' ), array( 'https://a.test/cb#x' ), array() ) as $uris ) {
			try {
				$this->server->register( array( 'redirect_uris' => $uris ) );
				$this->fail( 'registered ' . implode( ',', $uris ) );
			} catch ( OAuthError $e ) {
				$this->assertSame( 'invalid_redirect_uri', $e->error );
			}
		}
	}

	public function test_loopback_redirect_matches_any_port(): void {
		$this->assertTrue( RedirectUri::allowed( 'http://localhost:53122/callback', array( 'http://localhost/callback' ) ) );
		$this->assertTrue( RedirectUri::allowed( 'http://127.0.0.1:9/callback', array( 'http://127.0.0.1/callback' ) ) );
		$this->assertFalse( RedirectUri::allowed( 'http://localhost:53122/other', array( 'http://localhost/callback' ) ) );
		$this->assertFalse( RedirectUri::allowed( 'https://claude.ai.evil.test/api/mcp/auth_callback', array( self::CALLBACK ) ) );
		$this->assertFalse( RedirectUri::allowed( 'http://evil.test:80/callback', array( 'http://evil.test/callback' ) ) );
	}

	public function test_code_flow_with_pkce_gives_tokens_that_open_the_server(): void {
		$req = $this->request();
		$this->assertSame( 'crm', $req['scope'] );
		$url = $this->server->approve( $req, 7 );
		$this->assertStringStartsWith( self::CALLBACK . '?code=', $url );
		$this->assertStringContainsString( 'state=st1', $url );
		$this->assertStringContainsString( 'iss=' . rawurlencode( self::ISSUER ), $url );
		$t = $this->server->token(
			array(
				'grant_type'    => 'authorization_code',
				'code'          => self::code( $url ),
				'client_id'     => $req['client_id'],
				'redirect_uri'  => self::CALLBACK,
				'code_verifier' => self::VERIFIER,
				'resource'      => self::MCP,
			)
		);
		$this->assertSame( 'Bearer', $t['token_type'] );
		$this->assertSame( 3600, $t['expires_in'] );
		$this->assertNotEmpty( $t['refresh_token'] );
		$grant = $this->server->verify( 'Bearer ' . $t['access_token'] );
		$this->assertNotNull( $grant );
		$this->assertSame( 7, $grant['user'] );
		$this->assertSame( 'Claude', $grant['client_name'] );
		$this->assertNull( $this->server->verify( 'Bearer nope' ) );
		$this->assertNull( $this->server->verify( $t['access_token'] ) );
		$this->assertArrayNotHasKey( $t['access_token'], $this->store->tokens, 'only hashes are stored' );
	}

	public function test_a_code_works_once_and_needs_the_right_verifier(): void {
		$req  = $this->request();
		$code = self::code( $this->server->approve( $req, 1 ) );
		$bad  = array(
			'grant_type'    => 'authorization_code',
			'code'          => $code,
			'client_id'     => $req['client_id'],
			'code_verifier' => str_repeat( 'z', 43 ),
		);
		$this->expect_error( 'invalid_grant', fn () => $this->server->token( $bad ) );
		$bad['code_verifier'] = self::VERIFIER;
		$this->expect_error( 'invalid_grant', fn () => $this->server->token( $bad ), 'the code is gone after a failed try' );
	}

	public function test_an_old_code_is_refused(): void {
		$req        = $this->request();
		$code       = self::code( $this->server->approve( $req, 1 ) );
		$this->now += 601;
		$this->expect_error(
			'invalid_grant',
			fn () => $this->server->token(
				array(
					'grant_type'    => 'authorization_code',
					'code'          => $code,
					'code_verifier' => self::VERIFIER,
				)
			)
		);
	}

	public function test_refresh_gives_new_tokens_and_the_old_refresh_token_stops(): void {
		$t  = $this->tokens();
		$t2 = $this->server->token(
			array(
				'grant_type'    => 'refresh_token',
				'refresh_token' => $t['refresh_token'],
			)
		);
		$this->assertNotSame( $t['refresh_token'], $t2['refresh_token'] );
		$this->assertNotNull( $this->server->verify( 'Bearer ' . $t2['access_token'] ) );
		$this->expect_error(
			'invalid_grant',
			fn () => $this->server->token(
				array(
					'grant_type'    => 'refresh_token',
					'refresh_token' => $t['refresh_token'],
				)
			)
		);
	}

	public function test_access_tokens_expire_and_removing_the_connection_stops_everything(): void {
		$t          = $this->tokens();
		$this->now += 3601;
		$this->assertNull( $this->server->verify( 'Bearer ' . $t['access_token'] ) );
		$grant = $this->store->grants()[0];
		$this->store->delete_grant( $grant['id'] );
		$this->expect_error(
			'invalid_grant',
			fn () => $this->server->token(
				array(
					'grant_type'    => 'refresh_token',
					'refresh_token' => $t['refresh_token'],
				)
			)
		);
	}

	public function test_authorize_refuses_unknown_clients_wrong_redirects_and_no_pkce(): void {
		$this->expect_error( 'invalid_client', fn () => $this->request( array( 'client_id' => 'nobody' ) ) );
		$this->expect_error( 'invalid_request', fn () => $this->request( array( 'redirect_uri' => 'https://evil.test/cb' ) ) );
		try {
			$this->request( array( 'code_challenge_method' => 'plain' ) );
			$this->fail( 'plain PKCE accepted' );
		} catch ( OAuthError $e ) {
			$this->assertTrue( $e->redirect, 'goes back to the client' );
		}
		$this->expect_error( 'invalid_target', fn () => $this->request( array( 'resource' => 'https://other.test/mcp' ) ) );
	}

	public function test_metadata_advertises_what_claude_needs(): void {
		$m = $this->server->metadata( 'https://a/authorize', 'https://a/token', 'https://a/register' );
		$this->assertSame( self::ISSUER, $m['issuer'] );
		$this->assertSame( array( 'S256' ), $m['code_challenge_methods_supported'] );
		$this->assertTrue( $m['client_id_metadata_document_supported'] );
		$this->assertContains( 'none', $m['token_endpoint_auth_methods_supported'] );
		$this->assertContains( 'offline_access', $m['scopes_supported'] );
		$r = $this->server->resource_metadata();
		$this->assertSame( self::MCP, $r['resource'] );
		$this->assertSame( array( self::ISSUER ), $r['authorization_servers'] );
	}

	/**
	 * Tokens of a fresh connection.
	 *
	 * @return array<string, mixed>
	 */
	private function tokens(): array {
		$req = $this->request();
		return $this->server->token(
			array(
				'grant_type'    => 'authorization_code',
				'code'          => self::code( $this->server->approve( $req, 1 ) ),
				'client_id'     => $req['client_id'],
				'redirect_uri'  => self::CALLBACK,
				'code_verifier' => self::VERIFIER,
			)
		);
	}

	/**
	 * The call fails with this OAuth error.
	 *
	 * @param string   $error The OAuth error code.
	 * @param callable $f     The call.
	 * @param string   $why   What is checked.
	 */
	private function expect_error( string $error, callable $f, string $why = '' ): void {
		try {
			$f();
			$this->fail( 'no error: ' . $why );
		} catch ( OAuthError $e ) {
			$this->assertSame( $error, $e->error, $why );
		}
	}
}
