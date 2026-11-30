<?php
/**
 * Requests to other servers through WordPress.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Core\Http\HttpClient;
use Shootbook\Core\Http\HttpError;
use Shootbook\Core\Http\HttpRequest;
use Shootbook\Core\Http\HttpResponse;

/**
 * Sends with wp_remote_request() (wp_safe_remote_request() for public-only addresses), so the
 * site's proxy settings and the "pre_http_request" and "http_request_args" filters see every request.
 */
final class WordPressHttpClient implements HttpClient {

	/**
	 * Sends the request.
	 *
	 * @param HttpRequest $request The request.
	 * @throws HttpError When there is no answer.
	 */
	public function send( HttpRequest $request ): HttpResponse {
		$args = array(
			'method'  => $request->method,
			'timeout' => $request->timeout,
			'headers' => $request->headers,
		);
		if ( null !== $request->body ) {
			$args['body'] = $request->body;
		}
		$res = $request->public_only ? wp_safe_remote_request( $request->url, $args ) : wp_remote_request( $request->url, $args );
		if ( is_wp_error( $res ) ) {
			throw new HttpError( (string) $res->get_error_code(), $res->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- turned back into a WP_Error, never printed.
		}
		$headers = array();
		foreach ( wp_remote_retrieve_headers( $res ) as $name => $value ) {
			$headers[ strtolower( (string) $name ) ] = is_array( $value ) ? implode( ', ', $value ) : (string) $value;
		}
		return new HttpResponse( (int) wp_remote_retrieve_response_code( $res ), (string) wp_remote_retrieve_body( $res ), $headers );
	}
}
