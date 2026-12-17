<?php
/**
 * An HTTP client with set answers, for tests.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Fakes;

use Shootbook\Core\Http\HttpClient;
use Shootbook\Core\Http\HttpError;
use Shootbook\Core\Http\HttpRequest;
use Shootbook\Core\Http\HttpResponse;
/**
 * An HTTP client that answers with what the test set and keeps the requests.
 */
final class ScriptedHttp implements HttpClient {

	/**
	 * Requests sent.
	 *
	 * @var list<HttpRequest>
	 */
	public array $sent = array();

	/**
	 * Answers still to give.
	 *
	 * @var list<HttpResponse|HttpError>
	 */
	private array $answers;

	public function __construct( HttpResponse|HttpError ...$answers ) {
		$this->answers = array_values( $answers );
	}

	public function send( HttpRequest $request ): HttpResponse {
		$this->sent[] = $request;
		$answer       = count( $this->answers ) > 1 ? array_shift( $this->answers ) : $this->answers[0];
		if ( $answer instanceof HttpError ) {
			throw $answer;
		}
		return $answer;
	}

	/**
	 * The body of the last request.
	 *
	 * @return array<string, mixed>
	 */
	public function body(): array {
		$last = end( $this->sent );
		return $last && is_string( $last->body ) ? (array) json_decode( $last->body, true ) : array();
	}
}
