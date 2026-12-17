<?php
/**
 * The addresses of the connector: the MCP server and its OAuth endpoints.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Mcp;

use Closure;
use Shootbook\Admin\View;
use Shootbook\Core\Api\ApiRequest;
use Shootbook\Core\Api\ApiResponse;
use Shootbook\Core\Api\Routes;
use Shootbook\Mcp\McpServer;
use Shootbook\Mcp\OAuth\OAuthError;
use Shootbook\Mcp\OAuth\OAuthServer;
use Shootbook\Mcp\OAuth\RedirectUri;

/**
 * REST routes under bk-booking/v1: mcp, oauth/resource, oauth/.well-known/*, oauth/register,
 * oauth/authorize (sends the browser to the consent page in the admin) and oauth/token. The
 * well-known addresses at the site root are answered too, when the web server passes them on.
 * Everything answers 404 while the connector is off.
 */
final class McpController {

	/**
	 * A controller.
	 *
	 * @param OAuthServer              $oauth  The authorization server.
	 * @param Closure(bool): McpServer $server Makes the MCP server, with or without the tools that change the CRM.
	 * @param View                     $view   Templates.
	 */
	public function __construct( private readonly OAuthServer $oauth, private readonly Closure $server, private readonly View $view ) {
	}

	/**
	 * Adds the REST routes.
	 *
	 * @param Routes $routes The API.
	 */
	public function register_routes( Routes $routes ): void {
		$routes->add( 'POST', '/mcp', $this->mcp( ... ) );
		$routes->add( 'GET', '/mcp', static fn (): ApiResponse => self::off() ?? ApiResponse::json( array( 'error' => 'Use POST.' ), 405, array( 'Allow' => 'POST' ) ) );
		$routes->add( 'GET', '/oauth/resource', fn (): ApiResponse => self::off() ?? self::open( $this->oauth->resource_metadata() ) );
		$routes->add( 'GET', '/oauth/\.well-known/(?:oauth-authorization-server|openid-configuration)', fn (): ApiResponse => self::off() ?? self::open( $this->metadata() ) );
		$routes->add( 'POST', '/oauth/register', $this->registration( ... ) );
		$routes->add( 'GET', '/oauth/authorize', $this->authorize( ... ) );
		$routes->add( 'POST', '/oauth/token', $this->token( ... ) );
	}

	/**
	 * Authorization server metadata.
	 *
	 * @return array<string, mixed>
	 */
	private function metadata(): array {
		return $this->oauth->metadata( rest_url( 'bk-booking/v1/oauth/authorize' ), rest_url( 'bk-booking/v1/oauth/token' ), rest_url( 'bk-booking/v1/oauth/register' ) );
	}

	/**
	 * The MCP endpoint.
	 *
	 * @param ApiRequest $r The request.
	 */
	public function mcp( ApiRequest $r ): ApiResponse {
		$off = self::off();
		if ( $off ) {
			return $off;
		}
		$auth  = $r->header( 'authorization' );
		$grant = $this->oauth->verify( $auth );
		if ( ! $grant ) {
			$challenge = 'Bearer resource_metadata="' . ConnectorOptions::resource_metadata_url() . '", scope="' . OAuthServer::SCOPE . '"' . ( '' !== $auth ? ', error="invalid_token"' : '' );
			return ApiResponse::json(
				array( 'error' => 'invalid_token' ),
				401,
				array( 'WWW-Authenticate' => $challenge )
			);
		}
		$user = get_userdata( (int) $grant['user'] );
		if ( ! $user || ! user_can( $user, 'manage_options' ) ) {
			return ApiResponse::json( array( 'error' => 'insufficient_scope' ), 403, array( 'WWW-Authenticate' => 'Bearer error="insufficient_scope"' ) );
		}
		wp_set_current_user( $user->ID );
		$msg = json_decode( $r->body, true );
		if ( null === $msg && 'null' !== trim( $r->body ) ) {
			return ApiResponse::json( McpServer::error( null, -32700, 'Parse error' ), 400 );
		}
		$answer = ( $this->server )( ConnectorOptions::get()['writes'] )->handle( $msg );
		return null === $answer ? ApiResponse::raw( '', 'application/json', 202 ) : ApiResponse::json( $answer );
	}

	/**
	 * Dynamic Client Registration.
	 *
	 * @param ApiRequest $r The request.
	 */
	public function registration( ApiRequest $r ): ApiResponse {
		$off = self::off();
		if ( $off ) {
			return $off;
		}
		try {
			return self::open( $this->oauth->register( $r->json() ), 201 );
		} catch ( OAuthError $e ) {
			return self::open( $e->to_array(), $e->status );
		}
	}

	/**
	 * The authorization endpoint: on to the consent page in the admin, where the owner signs in.
	 *
	 * @param ApiRequest $r The request.
	 */
	public function authorize( ApiRequest $r ): ApiResponse {
		$off = self::off();
		if ( $off ) {
			return $off;
		}
		$q = array_filter( $r->query(), 'is_string' );
		return ApiResponse::raw( '', 'text/plain', 302, array( 'Location' => add_query_arg( array_map( 'rawurlencode', $q ), admin_url( 'admin-post.php?action=bkb_mcp_consent' ) ) ) );
	}

	/**
	 * The token endpoint.
	 *
	 * @param ApiRequest $r The request.
	 */
	public function token( ApiRequest $r ): ApiResponse {
		$off = self::off();
		if ( $off ) {
			return $off;
		}
		$p = array();
		foreach ( array( 'grant_type', 'code', 'redirect_uri', 'client_id', 'code_verifier', 'refresh_token', 'resource' ) as $k ) {
			$v       = $r->param( $k );
			$p[ $k ] = is_string( $v ) ? $v : '';
		}
		try {
			return self::open( $this->oauth->token( $p ), 200, array( 'Cache-Control' => 'no-store' ) );
		} catch ( OAuthError $e ) {
			return self::open( $e->to_array(), $e->status, array( 'Cache-Control' => 'no-store' ) );
		}
	}

	/** The consent page: shows who asks, then sends a code or a refusal back. */
	public function consent(): void {
		// phpcs:disable WordPress.Security.NonceVerification -- GET only shows the page; the decision is a POST with a nonce.
		$post = isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared with a fixed word.
		$in   = array_map( static fn ( $v ): string => is_string( $v ) ? sanitize_text_field( $v ) : '', wp_unslash( $post ? $_POST : $_GET ) );
		// phpcs:enable
		$off = self::off();
		if ( $off ) {
			wp_die( esc_html__( 'The connector for the Claude app is off on this site.', 'shootbook' ), 404 );
		}
		try {
			$req = $this->oauth->check_authorize( $in );
		} catch ( OAuthError $e ) {
			$back = $e->redirect && isset( $in['redirect_uri'] ) ? (string) $in['redirect_uri'] : '';
			if ( '' !== $back ) {
				self::go( OAuthServer::error_redirect( $back, (string) ( $in['state'] ?? '' ), $e, $this->oauth->issuer ) );
			}
			/* translators: %s: what is wrong */
			wp_die( esc_html( sprintf( __( 'This connection request cannot be accepted: %s', 'shootbook' ), $e->getMessage() ) ), 400 );
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			self::go( $this->oauth->deny( $req ) );
		}
		if ( $post ) {
			check_admin_referer( 'bkb_mcp_consent' );
			self::go( ! empty( $in['allow'] ) ? $this->oauth->approve( $req, get_current_user_id() ) : $this->oauth->deny( $req ) );
		}
		nocache_headers();
		header( 'X-Frame-Options: DENY' );
		$fields = array();
		foreach ( array( 'client_id', 'redirect_uri', 'response_type', 'code_challenge', 'code_challenge_method', 'state', 'scope', 'resource' ) as $k ) {
			$fields[ $k ] = (string) ( $in[ $k ] ?? '' );
		}
		$this->view->render(
			'admin/mcp-consent',
			array(
				'site'     => get_bloginfo( 'name' ),
				'client'   => $req['client_name'],
				'host'     => (string) wp_parse_url( $req['redirect_uri'], PHP_URL_HOST ),
				'loopback' => RedirectUri::loopback( $req['redirect_uri'] ),
				'writes'   => ConnectorOptions::get()['writes'],
				'user'     => wp_get_current_user()->display_name,
				'fields'   => $fields,
				'post_url' => admin_url( 'admin-post.php' ),
			)
		);
		exit;
	}

	/** Answers the well-known addresses at the site root, for clients that look there. */
	public function well_known(): void {
		$path = (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared with fixed paths only.
		if ( ! str_contains( $path, '/.well-known/' ) || ! ConnectorOptions::get()['on'] ) {
			return;
		}
		$home   = rtrim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
		$issuer = (string) wp_parse_url( $this->oauth->issuer, PHP_URL_PATH );
		$mcp    = (string) wp_parse_url( $this->oauth->mcp_url, PHP_URL_PATH );
		$data   = match ( $path ) {
			$home . '/.well-known/oauth-protected-resource' . $mcp, $home . '/.well-known/oauth-protected-resource' => $this->oauth->resource_metadata(),
			$home . '/.well-known/oauth-authorization-server' . $issuer, $home . '/.well-known/openid-configuration' . $issuer => $this->metadata(),
			default => null,
		};
		if ( null === $data ) {
			return;
		}
		status_header( 200 );
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Access-Control-Allow-Origin: *' );
		echo wp_json_encode( $data, JSON_UNESCAPED_SLASHES );
		exit;
	}

	/** 404 while the connector is off, or null. */
	private static function off(): ?ApiResponse {
		return ConnectorOptions::get()['on'] ? null : ApiResponse::error( 'bkb_mcp_off', 'The connector is off.', 404 );
	}

	/**
	 * JSON that any origin may read (metadata and OAuth answers hold nothing secret of the site).
	 *
	 * @param array<string, mixed>  $data    The answer.
	 * @param int                   $status  HTTP status.
	 * @param array<string, string> $headers More headers.
	 */
	private static function open( array $data, int $status = 200, array $headers = array() ): ApiResponse {
		return ApiResponse::json( $data, $status, array( 'Access-Control-Allow-Origin' => '*' ) + $headers );
	}

	/**
	 * Sends the browser to the client's address.
	 *
	 * @param string $url The address, already checked against the client's registered ones.
	 */
	private static function go( string $url ): never {
		wp_redirect( $url ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- the client's registered redirect address.
		exit;
	}
}
