<?php
/**
 * The plugin's API addresses in the WordPress REST API.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Core\Api\ApiRequest;
use Shootbook\Core\Api\ApiResponse;
use Shootbook\Core\Api\Routes;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Adds the addresses with register_rest_route() under /wp-json/bk-booking/v1/.
 */
final class WordPressRoutes implements Routes {

	/**
	 * Adds an address.
	 *
	 * @param string                           $method     GET or POST.
	 * @param string                           $path       Like "/slots".
	 * @param callable(ApiRequest):ApiResponse $handler    What answers.
	 * @param string                           $capability The capability the user needs; '' for everybody.
	 */
	public function add( string $method, string $path, callable $handler, string $capability = '' ): void {
		if ( ! $path ) {
			return;
		}
		register_rest_route(
			self::NAMESPACE,
			$path,
			array(
				'methods'             => $method,
				'permission_callback' => '' === $capability ? '__return_true' : static fn (): bool => current_user_can( $capability ),
				'callback'            => static fn ( WP_REST_Request $r ) => self::answer( $handler( self::request( $r ) ) ),
			)
		);
	}

	/**
	 * The request as the plugin's classes read it.
	 *
	 * @param WP_REST_Request $r The WordPress request.
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $r
	 */
	public static function request( WP_REST_Request $r ): ApiRequest {
		$headers = array();
		foreach ( $r->get_headers() as $name => $values ) {
			$headers[ (string) $name ] = (string) ( is_array( $values ) ? reset( $values ) : $values );
		}
		if ( '' === ( $headers['authorization'] ?? '' ) && isset( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) ) {
			// Apache with CGI or FastCGI may pass the Authorization header only under this name.
			$headers['authorization'] = sanitize_text_field( wp_unslash( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) );
		}
		$json = $r->get_json_params();
		return new ApiRequest( $r->get_method(), $r->get_params(), $r->get_query_params(), (string) $r->get_body(), $headers, is_array( $json ) ? $json : null );
	}

	/**
	 * The answer as WordPress sends it. A raw body is printed on "rest_pre_serve_request".
	 *
	 * @param ApiResponse $a The answer.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function answer( ApiResponse $a ) {
		if ( $a->is_error() ) {
			return new WP_Error( $a->code, $a->message, array( 'status' => $a->status ) );
		}
		if ( null === $a->raw ) {
			return new WP_REST_Response( $a->data, $a->status, $a->headers );
		}
		$raw     = $a->raw;
		$headers = $a->headers;
		add_filter(
			'rest_pre_serve_request',
			static function () use ( $raw, $headers ): bool {
				foreach ( $headers as $name => $value ) {
					header( $name . ': ' . $value );
				}
				echo $raw; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a calendar file or plain text.
				return true;
			}
		);
		return new WP_REST_Response( null, $a->status );
	}
}
