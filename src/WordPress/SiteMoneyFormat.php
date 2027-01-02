<?php
/**
 * Price as text on this site.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Core\Settings;
use Shootbook\Pricing\MoneyFormat;

/**
 * The currency from the settings and the site's number format.
 */
final class SiteMoneyFormat implements MoneyFormat {

	/**
	 * Sets up the service.
	 *
	 * @param Settings $settings The settings.
	 */
	public function __construct(
		private readonly Settings $settings
	) {
	}

	/**
	 * 1 234 €, € 1 234 or 1 234.50 €, with the site's number format.
	 *
	 * @param float $amount Amount.
	 */
	public function format( float $amount ): string {
		$p   = (array) $this->settings->get( 'price' );
		$num = number_format_i18n( $amount, floor( $amount ) == $amount ? 0 : 2 ); // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
		$cur = (string) ( $p['currency'] ?? '' );
		if ( '' === $cur ) {
			return $num;
		}
		return ! empty( $p['before'] ) ? $cur . "\u{00A0}" . $num : $num . "\u{00A0}" . $cur;
	}
}
