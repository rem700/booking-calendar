<?php
/**
 * Price of a booking.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Pricing;

/**
 * Works out a price from the prices in the settings.
 *
 * A package with a price replaces the price per hour of the service; the options are added
 * on top in both cases, per hour where the option says so.
 */
final class PriceCalculator {

	/**
	 * Sets up the calculator with the priced parts of the settings.
	 *
	 * @param list<array<string, mixed>> $services Services: id, price per hour.
	 * @param list<array<string, mixed>> $packages Packages: id, price.
	 * @param list<array<string, mixed>> $options  Options: id, type (yesno or choice), price, per_hour, choices (id, price).
	 */
	public function __construct(
		private readonly array $services,
		private readonly array $packages,
		private readonly array $options
	) {
	}

	/**
	 * From the settings.
	 *
	 * @param array<string, mixed> $cfg All settings.
	 */
	public static function from_config( array $cfg ): self {
		return new self(
			array_values( (array) ( $cfg['services'] ?? array() ) ),
			array_values( (array) ( $cfg['packages'] ?? array() ) ),
			array_values( (array) ( $cfg['options'] ?? array() ) )
		);
	}

	/**
	 * The price, or null when neither the package nor the service has one.
	 *
	 * @param string               $service Service id.
	 * @param float                $hours   Session length.
	 * @param array<string, mixed> $opts    Chosen options: id => '1' for yes/no, or the choice id.
	 * @param string               $pack    Package id, or ''.
	 */
	public function amount( string $service, float $hours, array $opts, string $pack = '' ): ?float {
		$svc = self::find( $this->services, $service );
		$pk  = '' === $pack ? null : self::find( $this->packages, $pack );
		if ( $pk && (float) ( $pk['price'] ?? 0 ) > 0 ) {
			$amount = (float) $pk['price'];
		} elseif ( $svc && (float) ( $svc['price'] ?? 0 ) > 0 ) {
			$amount = (float) $svc['price'] * $hours;
		} else {
			return null;
		}
		foreach ( $this->options as $o ) {
			$id = (string) ( $o['id'] ?? '' );
			if ( ! isset( $opts[ $id ] ) ) {
				continue;
			}
			$add = 0.0;
			if ( 'choice' === ( $o['type'] ?? '' ) ) {
				$ch  = self::find( array_values( (array) ( $o['choices'] ?? array() ) ), (string) $opts[ $id ] );
				$add = $ch ? (float) ( $ch['price'] ?? 0 ) : 0.0;
			} elseif ( '1' === (string) $opts[ $id ] ) {
				$add = (float) ( $o['price'] ?? 0 );
			}
			$amount += ! empty( $o['per_hour'] ) ? $add * $hours : $add;
		}
		return round( $amount, 2 );
	}

	/**
	 * The item with this id, or null.
	 *
	 * @param list<mixed> $items Items with an id.
	 * @param string      $id    Id to find.
	 * @return array<string, mixed>|null
	 */
	private static function find( array $items, string $id ): ?array {
		foreach ( $items as $item ) {
			if ( is_array( $item ) && isset( $item['id'] ) && (string) $item['id'] === $id ) {
				return $item;
			}
		}
		return null;
	}
}
