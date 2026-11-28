<?php
/**
 * E-mail addresses.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core;

/**
 * Says whether an e-mail address can be written to.
 */
interface EmailCheck {

	/**
	 * Whether the address is valid.
	 *
	 * @param string $email Address.
	 */
	public function valid( string $email ): bool;
}
