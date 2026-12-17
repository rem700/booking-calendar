<?php
/**
 * A failed call to Claude.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Ai;

/**
 * Why the assistant could not answer. The reason is a short code, the message is for the admin.
 */
final class AiError extends \RuntimeException {

	/**
	 * Makes the error.
	 *
	 * @param string $reason  no_key, limit, key, credit, busy, refusal, connection, answer or api.
	 * @param string $message What happened, in words.
	 */
	public function __construct( public readonly string $reason, string $message ) {
		parent::__construct( $message );
	}
}
