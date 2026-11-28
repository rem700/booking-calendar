<?php
/**
 * Prices of the site.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Pricing;

use Shootbook\Core\Hooks;
use Shootbook\Core\Settings;

/**
 * The price of a booking from the settings, after the bkb_price filter.
 */
final class Prices {

	/**
	 * Sets up the service.
	 *
	 * @param Settings $settings Settings of the site.
	 * @param Hooks    $hooks    The plugin's hooks.
	 */
	public function __construct(
		private readonly Settings $settings,
		private readonly Hooks $hooks
	) {
	}

	/**
	 * The price, or null for no price.
	 *
	 * @param string               $service Service id.
	 * @param float                $hours   Session length.
	 * @param array<string, mixed> $opts    Chosen options.
	 * @param string               $pack    Package id, or ''.
	 */
	public function amount( string $service, float $hours, array $opts, string $pack = '' ): ?float {
		$amount = PriceCalculator::from_config( $this->settings->all() )->amount( $service, $hours, $opts, $pack );
		$amount = $this->hooks->filter( 'bkb_price', $amount, $service, $hours, $opts, $pack );
		return null === $amount ? null : (float) $amount;
	}
}
