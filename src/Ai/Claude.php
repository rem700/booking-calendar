<?php
/**
 * The Claude API.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Ai;

use Shootbook\Core\Http\HttpClient;
use Shootbook\Core\Http\HttpError;
use Shootbook\Core\Http\HttpRequest;

/**
 * Sends one request to the Messages API with the studio's own key and returns the answer.
 * The plugin ships without Composer packages and also runs inside Shootbook Server, so it
 * calls the HTTP API through the plugin's own HTTP client instead of the PHP SDK.
 */
final class Claude {

	public const URL = 'https://api.anthropic.com/v1/messages';

	public const COUNT_URL = 'https://api.anthropic.com/v1/messages/count_tokens';

	public const VERSION = '2026-10-21';

	/** Beta header for "fallbacks": run a declined request again on another model. */
	public const FALLBACK_BETA = 'server-side-fallback-2026-07-01';

	/**
	 * Sets up the client.
	 *
	 * @param HttpClient $http Sends the request.
	 */
	public function __construct( private readonly HttpClient $http ) {
	}

	/**
	 * Sends a request.
	 *
	 * @param string               $key  The API key.
	 * @param array<string, mixed> $body The request body.
	 * @return array<string, mixed> The message.
	 * @throws AiError When the API refuses or cannot be reached.
	 */
	public function send( string $key, array $body ): array {
		return $this->post( self::URL, $key, $body );
	}

	/**
	 * Posts JSON to the API.
	 *
	 * @param string               $url  Address.
	 * @param string               $key  The API key.
	 * @param array<string, mixed> $body The request body.
	 * @return array<string, mixed> The answer.
	 * @throws AiError When the API refuses or cannot be reached.
	 */
	private function post( string $url, string $key, array $body ): array {
		$headers = array(
			'x-api-key'         => $key,
			'anthropic-version' => self::VERSION,
		);
		if ( isset( $body['fallbacks'] ) ) {
			$headers['anthropic-beta'] = self::FALLBACK_BETA;
		}
		try {
			$res = $this->http->send( HttpRequest::json( 'POST', $url, $body, $headers, 120 ) );
		} catch ( HttpError $e ) {
			throw new AiError( 'connection', $e->getMessage() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- shown escaped.
		}
		$data = $res->json();
		if ( $res->status >= 400 || null === $data ) {
			$msg = is_array( $data ) && isset( $data['error']['message'] ) ? (string) $data['error']['message'] : 'HTTP ' . $res->status;
			throw new AiError( self::reason( $res->status, $msg ), $msg ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- shown escaped.
		}
		return $data;
	}

	/**
	 * How many input tokens a request would use. Counting is free and does not run the model.
	 *
	 * @param string               $key  The API key.
	 * @param array<string, mixed> $body Model, system and messages of the request.
	 * @throws AiError When the API refuses or cannot be reached.
	 */
	public function count( string $key, array $body ): int {
		$data = $this->post( self::COUNT_URL, $key, $body );
		return (int) ( $data['input_tokens'] ?? 0 );
	}

	/**
	 * A short code for an error of the API.
	 *
	 * @param int    $status  HTTP status.
	 * @param string $message The API's message.
	 */
	private static function reason( int $status, string $message ): string {
		if ( 401 === $status || 403 === $status ) {
			return 'key';
		}
		if ( 400 === $status && false !== stripos( $message, 'credit' ) ) {
			return 'credit';
		}
		if ( 429 === $status || 529 === $status || $status >= 500 ) {
			return 'busy';
		}
		return 'api';
	}

	/**
	 * The text of a message: its text blocks, joined. Thinking and other blocks are left out.
	 *
	 * @param array<string, mixed> $message The message.
	 * @throws AiError When the model declined or the answer was cut off.
	 */
	public static function text( array $message ): string {
		$stop = (string) ( $message['stop_reason'] ?? '' );
		if ( 'refusal' === $stop ) {
			throw new AiError( 'refusal', 'refusal' );
		}
		if ( 'max_tokens' === $stop ) {
			throw new AiError( 'answer', 'max_tokens' );
		}
		$out = '';
		foreach ( (array) ( $message['content'] ?? array() ) as $block ) {
			if ( is_array( $block ) && 'text' === ( $block['type'] ?? '' ) ) {
				$out .= (string) ( $block['text'] ?? '' );
			}
		}
		return $out;
	}
}
