<?php
/**
 * The answer of another server.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core\Http;

/**
 * The status, the headers (names in lower case) and the body.
 */
final class HttpResponse {

	/**
	 * The answer.
	 *
	 * @param int                   $status  HTTP status.
	 * @param string                $body    The body.
	 * @param array<string, string> $headers Headers, names in lower case.
	 */
	public function __construct(
		public readonly int $status,
		public readonly string $body,
		public readonly array $headers = array()
	) {
	}

	/**
	 * One header, or '' when the answer has none.
	 *
	 * @param string $name The name, in any case.
	 */
	public function header( string $name ): string {
		return $this->headers[ strtolower( $name ) ] ?? '';
	}

	/**
	 * The body as JSON: an array, or null when it is not a JSON object or list.
	 *
	 * @return array<mixed>|null
	 */
	public function json(): ?array {
		$data = json_decode( $this->body, true );
		return is_array( $data ) ? $data : null;
	}
}
