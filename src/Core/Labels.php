<?php
/**
 * Texts that differ by language.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core;

/**
 * Picks the text of a language from array( lang => text ), and an item of the settings by its id.
 */
final class Labels {

	/**
	 * Text in the given language from array( lang => text ), falling back to English, then to anything.
	 *
	 * @param mixed  $labels   Labels.
	 * @param string $lang     Language code.
	 * @param string $fallback What to give when there is no text.
	 */
	public static function pick( mixed $labels, string $lang, string $fallback = '' ): string {
		if ( ! is_array( $labels ) ) {
			return '' !== (string) $labels ? (string) $labels : $fallback;
		}
		foreach ( array( $lang, 'en' ) as $l ) {
			if ( isset( $labels[ $l ] ) && '' !== trim( (string) $labels[ $l ] ) ) {
				return (string) $labels[ $l ];
			}
		}
		foreach ( $labels as $v ) {
			if ( '' !== trim( (string) $v ) ) {
				return (string) $v;
			}
		}
		return $fallback;
	}

	/**
	 * The item of a list with this id, or null.
	 *
	 * @param mixed $items The items.
	 * @param mixed $id   Id.
	 * @return array<string, mixed>|null
	 */
	public static function find( mixed $items, mixed $id ): ?array {
		foreach ( (array) $items as $item ) {
			if ( isset( $item['id'] ) && (string) $item['id'] === (string) $id ) {
				return $item;
			}
		}
		return null;
	}
}
