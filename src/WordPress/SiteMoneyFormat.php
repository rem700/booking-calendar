<?php
/**
 * Price as text on this site.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Pricing\MoneyFormat;

/**
 * The currency from the settings and the site's number format (bkb_format_price()).
 */
final class SiteMoneyFormat implements MoneyFormat {

	/**
	 * The amount as text.
	 *
	 * @param float $amount Amount.
	 */
	public function format( float $amount ): string {
		return (string) bkb_format_price( $amount );
	}
}
