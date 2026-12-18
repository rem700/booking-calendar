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
 *
 * Price rules change the price per hour of a service, or the extra price of an option or of one
 * of its choices, when the booking matches their conditions: services, locations, weekdays,
 * dates, a time of day and a length from some hours. Of the rules that match, the first one that
 * sets a price gives the price, and the percents and sums of all of them are added to it.
 * A session that crosses the border of a time of day is counted part by part.
 * Package prices are not changed by the rules.
 */
final class PriceCalculator {

	/**
	 * Sets up the calculator with the priced parts of the settings.
	 *
	 * @param list<array<string, mixed>> $services Services: id, price per hour.
	 * @param list<array<string, mixed>> $packages Packages: id, price.
	 * @param list<array<string, mixed>> $options  Options: id, type (yesno or choice), price, per_hour, choices (id, price).
	 * @param list<array<string, mixed>> $rules    Price rules: target (service or option), option, choice, mode (set, percent or add), value,
	 *                                             and the conditions services, locations, days (1 Monday … 7 Sunday), from and to (hours),
	 *                                             date_from and date_to (YYYY-MM-DD), min_hours.
	 */
	public function __construct(
		private readonly array $services,
		private readonly array $packages,
		private readonly array $options,
		private readonly array $rules = array()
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
			array_values( (array) ( $cfg['options'] ?? array() ) ),
			array_values( array_filter( (array) ( $cfg['price_rules'] ?? array() ), 'is_array' ) )
		);
	}

	/**
	 * The price, or null when neither the package nor the service has one.
	 *
	 * @param string               $service  Service id.
	 * @param float                $hours    Session length.
	 * @param array<string, mixed> $opts     Chosen options: id => '1' for yes/no, or the choice id.
	 * @param string               $pack     Package id, or ''.
	 * @param string               $date     The day, YYYY-MM-DD, or '' when not known yet.
	 * @param string               $time     The start, HH:MM, or '' when not known (rules with a time of day are then left out).
	 * @param string               $location Location id, or ''.
	 */
	public function amount( string $service, float $hours, array $opts, string $pack = '', string $date = '', string $time = '', string $location = '' ): ?float {
		$at    = array(
			'service'  => $service,
			'location' => $location,
			'hours'    => $hours,
			'date'     => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : '',
			'start'    => self::hours_of( $time ),
		);
		$parts = $this->parts( $at['start'], $hours );
		$svc   = self::find( $this->services, $service );
		$pk    = '' === $pack ? null : self::find( $this->packages, $pack );
		if ( $pk && (float) ( $pk['price'] ?? 0 ) > 0 ) {
			$amount = (float) $pk['price'];
		} else {
			$base  = $svc ? (float) ( $svc['price'] ?? 0 ) : 0.0;
			$match = fn( array $r ): bool => 'option' !== ( $r['target'] ?? 'service' );
			if ( $base <= 0 && ! $this->sets_price( $match, $at, $parts ) ) {
				return null;
			}
			$amount = 0.0;
			foreach ( $parts as [ $from, $len ] ) {
				$amount += $this->rate( $base, $match, $at, $from ) * $len;
			}
		}
		foreach ( $this->options as $o ) {
			$id = (string) ( $o['id'] ?? '' );
			if ( ! isset( $opts[ $id ] ) ) {
				continue;
			}
			$choice = '';
			if ( 'choice' === ( $o['type'] ?? '' ) ) {
				$ch = self::find( array_values( (array) ( $o['choices'] ?? array() ) ), (string) $opts[ $id ] );
				if ( ! $ch ) {
					continue;
				}
				$choice = (string) $ch['id'];
				$base   = (float) ( $ch['price'] ?? 0 );
			} elseif ( '1' === (string) $opts[ $id ] ) {
				$base = (float) ( $o['price'] ?? 0 );
			} else {
				continue;
			}
			$match = fn( array $r ): bool => 'option' === ( $r['target'] ?? '' ) && (string) ( $r['option'] ?? '' ) === $id
				&& in_array( (string) ( $r['choice'] ?? '' ), array( '', $choice ), true );
			if ( ! empty( $o['per_hour'] ) ) {
				foreach ( $parts as [ $from, $len ] ) {
					$amount += $this->rate( $base, $match, $at, $from ) * $len;
				}
			} else {
				$amount += $this->rate( $base, $match, $at, $at['start'] );
			}
		}
		return round( $amount, 2 );
	}

	/**
	 * The price after the rules that match at this moment of the session.
	 *
	 * @param float                $base  Price from the settings.
	 * @param callable             $about Whether a rule is about this price.
	 * @param array<string, mixed> $at    The booking.
	 * @param float|null           $from  Hour of the day, or null when not known.
	 */
	private function rate( float $base, callable $about, array $at, ?float $from ): float {
		$set = null;
		$pct = 0.0;
		$add = 0.0;
		foreach ( $this->rules as $r ) {
			if ( ! $about( $r ) || ! $this->applies( $r, $at, $from ) ) {
				continue;
			}
			$v = (float) ( $r['value'] ?? 0 );
			switch ( $r['mode'] ?? '' ) {
				case 'set':
					$set ??= $v;
					break;
				case 'percent':
					$pct += $v;
					break;
				default:
					$add += $v;
			}
		}
		return max( 0.0, ( $set ?? $base ) * ( 1 + $pct / 100 ) + $add );
	}

	/**
	 * Whether a rule that sets a price matches some part of the session.
	 *
	 * @param callable                         $about Whether a rule is about this price.
	 * @param array<string, mixed>             $at    The booking.
	 * @param list<array{0: ?float, 1: float}> $parts Parts of the session.
	 */
	private function sets_price( callable $about, array $at, array $parts ): bool {
		foreach ( $this->rules as $r ) {
			if ( 'set' !== ( $r['mode'] ?? '' ) || ! $about( $r ) ) {
				continue;
			}
			foreach ( $parts as [ $from ] ) {
				if ( $this->applies( $r, $at, $from ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Whether the conditions of a rule hold.
	 *
	 * @param array<string, mixed> $r    The rule.
	 * @param array<string, mixed> $at   The booking.
	 * @param float|null           $from Hour of the day, or null when not known.
	 */
	private function applies( array $r, array $at, ?float $from ): bool {
		$in = fn( string $k, string $v ): bool => empty( $r[ $k ] ) || in_array( $v, array_map( 'strval', (array) $r[ $k ] ), true );
		if ( ! $in( 'services', $at['service'] ) || ! $in( 'locations', $at['location'] ) ) {
			return false;
		}
		if ( (float) ( $r['min_hours'] ?? 0 ) > $at['hours'] ) {
			return false;
		}
		$df = (string) ( $r['date_from'] ?? '' );
		$dt = (string) ( $r['date_to'] ?? '' );
		if ( ( '' !== $df || '' !== $dt || ! empty( $r['days'] ) ) && '' === $at['date'] ) {
			return false;
		}
		if ( ( '' !== $df && $at['date'] < $df ) || ( '' !== $dt && $at['date'] > $dt ) ) {
			return false;
		}
		if ( ! empty( $r['days'] ) ) {
			$wd = (int) gmdate( 'N', (int) strtotime( $at['date'] . ' 12:00 UTC' ) );
			if ( ! in_array( $wd, array_map( 'intval', (array) $r['days'] ), true ) ) {
				return false;
			}
		}
		$t = self::span( $r );
		if ( null === $t ) {
			return true;
		}
		if ( null === $from ) {
			return false;
		}
		$h = fmod( $from, 24.0 );
		return $t[0] < $t[1] ? ( $h >= $t[0] && $h < $t[1] ) : ( $h >= $t[0] || $h < $t[1] );
	}

	/**
	 * The parts of the session cut at the borders of the times of day of the rules: start hour and length.
	 *
	 * @param float|null $start Start hour, or null when not known.
	 * @param float      $hours Session length.
	 * @return list<array{0: ?float, 1: float}>
	 */
	private function parts( ?float $start, float $hours ): array {
		if ( null === $start ) {
			return array( array( null, $hours ) );
		}
		$end  = $start + $hours;
		$cuts = array( $start, $end );
		foreach ( $this->rules as $r ) {
			$t = self::span( $r );
			if ( null === $t ) {
				continue;
			}
			foreach ( array( $t[0], $t[1], $t[0] + 24, $t[1] + 24 ) as $c ) {
				if ( $c > $start && $c < $end ) {
					$cuts[] = $c;
				}
			}
		}
		$cuts = array_values( array_unique( $cuts, SORT_REGULAR ) );
		sort( $cuts );
		$out = array();
		$n   = count( $cuts );
		for ( $i = 0; $i < $n - 1; $i++ ) {
			$out[] = array( $cuts[ $i ], $cuts[ $i + 1 ] - $cuts[ $i ] );
		}
		return $out;
	}

	/**
	 * The time of day of a rule as [from, to] in hours, or null when it has none.
	 * An empty end is the end of the day; an end before the start goes past midnight.
	 *
	 * @param array<string, mixed> $r The rule.
	 * @return array{0: float, 1: float}|null
	 */
	private static function span( array $r ): ?array {
		$f = $r['from'] ?? null;
		$t = $r['to'] ?? null;
		if ( ( null === $f || '' === $f ) && ( null === $t || '' === $t ) ) {
			return null;
		}
		$f = null === $f || '' === $f ? 0.0 : (float) $f;
		$t = null === $t || '' === $t || 0.0 === (float) $t ? 24.0 : (float) $t;
		return $f === $t ? null : array( $f, $t );
	}

	/**
	 * "14:30" as 14.5, or null.
	 *
	 * @param string $time HH:MM.
	 */
	private static function hours_of( string $time ): ?float {
		if ( ! preg_match( '/^(\d{1,2}):(\d{2})$/', $time, $m ) ) {
			return null;
		}
		return (int) $m[1] + (int) $m[2] / 60;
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
