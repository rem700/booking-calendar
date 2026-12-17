<?php
/**
 * An OAuth error.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Mcp\OAuth;

use RuntimeException;

/**
 * An OAuth error code (invalid_grant, invalid_request…) with its description and HTTP status.
 */
final class OAuthError extends RuntimeException {

	/**
	 * An error.
	 *
	 * @param string $error       The OAuth error code.
	 * @param string $description What is wrong, for the developer.
	 * @param int    $status      The HTTP status.
	 * @param bool   $redirect    Whether the error may go back to the client's redirect address.
	 */
	public function __construct( public readonly string $error, string $description, public readonly int $status = 400, public readonly bool $redirect = false ) {
		parent::__construct( $description );
	}

	/**
	 * The error as JSON for the token and registration endpoints.
	 *
	 * @return array{error: string, error_description: string}
	 */
	public function to_array(): array {
		return array(
			'error'             => $this->error,
			'error_description' => $this->getMessage(),
		);
	}
}
