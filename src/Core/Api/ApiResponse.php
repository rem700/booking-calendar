<?php
/**
 * The answer of the plugin's API.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core\Api;

/**
 * JSON data, a raw body such as a calendar file, or an error. An error is sent as
 * {"code", "message", "data": {"status"}}, as WordPress sends a WP_Error.
 */
final class ApiResponse {

	/**
	 * The answer.
	 *
	 * @param int                   $status  HTTP status.
	 * @param mixed                 $data    JSON data.
	 * @param array<string, string> $headers Extra headers.
	 * @param string|null           $raw     A raw body in place of JSON.
	 * @param string                $code    The error code; '' for an answer that is not an error.
	 * @param string                $message The error message.
	 */
	private function __construct(
		public readonly int $status,
		public readonly mixed $data,
		public readonly array $headers = array(),
		public readonly ?string $raw = null,
		public readonly string $code = '',
		public readonly string $message = ''
	) {
	}

	/**
	 * JSON data.
	 *
	 * @param mixed                 $data    The data.
	 * @param int                   $status  HTTP status.
	 * @param array<string, string> $headers Extra headers.
	 */
	public static function json( mixed $data, int $status = 200, array $headers = array() ): self {
		return new self( $status, $data, $headers );
	}

	/**
	 * A raw body.
	 *
	 * @param string                $body         The body.
	 * @param string                $content_type Its type, such as "text/calendar; charset=utf-8".
	 * @param int                   $status       HTTP status.
	 * @param array<string, string> $headers      Extra headers.
	 */
	public static function raw( string $body, string $content_type, int $status = 200, array $headers = array() ): self {
		return new self( $status, null, array( 'Content-Type' => $content_type ) + $headers, $body );
	}

	/**
	 * An error.
	 *
	 * @param string $code    A short code, such as "fields".
	 * @param string $message What went wrong.
	 * @param int    $status  HTTP status.
	 */
	public static function error( string $code, string $message, int $status ): self {
		return new self( $status, null, array(), null, $code, $message );
	}

	/** Whether this is an error. */
	public function is_error(): bool {
		return '' !== $this->code;
	}

	/** What is sent as JSON: the data, or the error. */
	public function body(): mixed {
		return $this->is_error()
			? array(
				'code'    => $this->code,
				'message' => $this->message,
				'data'    => array( 'status' => $this->status ),
			)
			: $this->data;
	}
}
