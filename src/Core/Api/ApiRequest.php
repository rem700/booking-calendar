<?php
/**
 * A request to the plugin's API.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core\Api;

/**
 * The method, the parameters (from the path, the query, the form and a JSON body), the raw body
 * and the headers.
 */
final class ApiRequest {

	/**
	 * Headers with names in lower case and "_" for "-".
	 *
	 * @var array<string, string>
	 */
	private array $headers = array();

	/**
	 * The request.
	 *
	 * @param string                $method  GET or POST.
	 * @param array<string, mixed>  $params  All parameters.
	 * @param array<string, mixed>  $query   The query parameters.
	 * @param string                $body    The raw body.
	 * @param array<string, string> $headers Headers, names in any case.
	 * @param array<mixed>|null     $json    The JSON body, or null when the request has none.
	 */
	public function __construct(
		public readonly string $method,
		private readonly array $params = array(),
		private readonly array $query = array(),
		public readonly string $body = '',
		array $headers = array(),
		private readonly ?array $json = null
	) {
		foreach ( $headers as $name => $value ) {
			$this->headers[ self::header_key( (string) $name ) ] = $value;
		}
	}

	/**
	 * One parameter, or null.
	 *
	 * @param string $name The name.
	 */
	public function param( string $name ): mixed {
		return $this->params[ $name ] ?? null;
	}

	/**
	 * The query parameters.
	 *
	 * @return array<string, mixed>
	 */
	public function query(): array {
		return $this->query;
	}

	/**
	 * The JSON body, or null when the request has none.
	 *
	 * @return array<mixed>|null
	 */
	public function json(): ?array {
		return $this->json;
	}

	/**
	 * One header, or ''.
	 *
	 * @param string $name Like "X-Hub-Signature-256" or "x_hub_signature_256".
	 */
	public function header( string $name ): string {
		return $this->headers[ self::header_key( $name ) ] ?? '';
	}

	/**
	 * The name of a header as it is kept.
	 *
	 * @param string $name The name.
	 */
	private static function header_key( string $name ): string {
		return str_replace( '-', '_', strtolower( $name ) );
	}
}
