<?php
/**
 * What can be booked.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Catalog;

use Shootbook\Core\Labels;
use Shootbook\Core\Settings;

/**
 * Services, locations, packages and options from the settings, found by id.
 */
final class Catalog {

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
	 * A service, or null.
	 *
	 * @param mixed $id Id.
	 * @return array<string, mixed>|null
	 */
	public function service( mixed $id ): ?array {
		return Labels::find( $this->settings->get( 'services' ), $id );
	}

	/**
	 * A location, or null.
	 *
	 * @param mixed $id Id.
	 * @return array<string, mixed>|null
	 */
	public function location( mixed $id ): ?array {
		return Labels::find( $this->settings->get( 'locations' ), $id );
	}

	/**
	 * Name of a service in a language; the id when the service is gone.
	 *
	 * @param mixed  $id   Id.
	 * @param string $lang Language code.
	 */
	public function service_label( mixed $id, string $lang ): string {
		$s = $this->service( $id );
		return $s ? Labels::pick( $s['label'] ?? array(), $lang, (string) $s['id'] ) : (string) $id;
	}

	/**
	 * Name of a location in a language; the id when the location is gone.
	 *
	 * @param mixed  $id   Id.
	 * @param string $lang Language code.
	 */
	public function location_label( mixed $id, string $lang ): string {
		$s = $this->location( $id );
		return $s ? Labels::pick( $s['label'] ?? array(), $lang, (string) $s['id'] ) : (string) $id;
	}

	/**
	 * A package, or null.
	 *
	 * @param mixed $id Id.
	 * @return array<string, mixed>|null
	 */
	public function package( mixed $id ): ?array {
		return '' === (string) $id ? null : Labels::find( $this->settings->get( 'packages' ), $id );
	}

	/**
	 * A package with this id that can be booked at a location, or null.
	 *
	 * @param mixed $id  Id.
	 * @param mixed $loc Location id.
	 * @return array<string, mixed>|null
	 */
	public function package_at( mixed $id, mixed $loc ): ?array {
		$p    = $this->package( $id );
		$only = $p ? array_filter( (array) ( $p['locations'] ?? array() ) ) : array();
		return ( $p && ( ! $only || in_array( (string) $loc, $only, true ) ) ) ? $p : null;
	}

	/**
	 * Name of a package in a language; the id when the package is gone.
	 *
	 * @param mixed  $id   Id.
	 * @param string $lang Language code.
	 */
	public function package_label( mixed $id, string $lang ): string {
		$p = $this->package( $id );
		return $p ? Labels::pick( $p['label'] ?? array(), $lang, (string) $p['id'] ) : (string) $id;
	}

	/**
	 * Options that apply at a location.
	 *
	 * @param mixed $loc Location id.
	 * @return list<array<string, mixed>>
	 */
	public function options_for( mixed $loc ): array {
		$out = array();
		foreach ( (array) $this->settings->get( 'options' ) as $o ) {
			$only = array_filter( (array) ( $o['locations'] ?? array() ) );
			if ( ! $only || in_array( $loc, $only, true ) ) {
				$out[] = $o;
			}
		}
		return $out;
	}
}
