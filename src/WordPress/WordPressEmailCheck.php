<?php
/**
 * E-mail addresses on WordPress.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Core\EmailCheck;

/**
 * Checks addresses with is_email().
 */
final class WordPressEmailCheck implements EmailCheck {

	/**
	 * Whether the address is valid.
	 *
	 * @param string $email Address.
	 */
	public function valid( string $email ): bool {
		return (bool) is_email( $email );
	}
}
