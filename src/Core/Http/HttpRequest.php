<?php
/**
 * A request to another server.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core\Http;

/**
 * The method, the address, the headers, the body and how long to wait. With $public_only the
 * address must lead to a public server, not to localhost or a private network (calendar links
 * that the site owner types in).
 */
final class HttpRequest {

	/**
	 * The request.
	 *
	 * @param string                           $method      GET, POST, PATCH or DELETE.
	 * @param string                           $url         The full address.
	 * @param array<string, string>            $headers     Headers, such as Authorization.
	 * @param string|array<string, mixed>|null $body    The body; an array is sent as form fields.
	 * @param float                            $timeout     Seconds to wait.
	 * @param bool                             $public_only Only public servers.
	 */
	public function __construct(
		public readonly string $method,
		public readonly string $url,
		public readonly array $headers = array(),
		public readonly string|array|null $body = null,
		public readonly float $timeout = 15,
		public readonly bool $public_only = false
	) {
	}

	/**
	 * A GET request.
	 *
	 * @param string                $url     The full address.
	 * @param array<string, string> $headers Headers.
	 * @param float                 $timeout Seconds to wait.
	 */
	public static function get( string $url, array $headers = array(), float $timeout = 15 ): self {
		return new self( 'GET', $url, $headers, null, $timeout );
	}

	/**
	 * A POST request with form fields.
	 *
	 * @param string               $url     The full address.
	 * @param array<string, mixed> $fields  The fields.
	 * @param float                $timeout Seconds to wait.
	 */
	public static function form( string $url, array $fields, float $timeout = 15 ): self {
		return new self( 'POST', $url, array(), $fields, $timeout );
	}

	/**
	 * A request with a JSON body.
	 *
	 * @param string                $method  POST, PATCH or DELETE.
	 * @param string                $url     The full address.
	 * @param mixed                 $data    What goes into the body.
	 * @param array<string, string> $headers Headers.
	 * @param float                 $timeout Seconds to wait.
	 */
	public static function json( string $method, string $url, mixed $data, array $headers = array(), float $timeout = 15 ): self {
		return new self( $method, $url, $headers + array( 'Content-Type' => 'application/json' ), (string) json_encode( $data ), $timeout ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- the core runs without WordPress too.
	}
}
