<?php
/**
 * Price as text.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Pricing;

/**
 * Writes an amount with the currency of the settings, like 1 234 €.
 */
interface MoneyFormat {

	/**
	 * The amount as text.
	 *
	 * @param float $amount Amount.
	 */
	public function format( float $amount ): string;
}
