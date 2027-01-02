<?php
/**
 * Texts of the form and the e-mails.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Texts;

use Shootbook\Core\Settings;

/**
 * The default texts are in lang/, one file per language. The site owner's own texts from the settings go on top.
 * Placeholders of the e-mails: {name} {summary} {where} {calendar} {book_url} {site} {signature} {address} {url}.
 */
final class FormTexts {

	/** Languages the form speaks. */
	public const LANGUAGES = array(
		'en' => 'English',
		'de' => 'Deutsch',
		'hu' => 'Magyar',
		'ru' => 'Русский',
		'uk' => 'Українська',
	);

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
	 * Codes of the languages the form speaks.
	 *
	 * @return list<string>
	 */
	public static function languages(): array {
		return array_keys( self::LANGUAGES );
	}

	/**
	 * Names of the languages by code.
	 *
	 * @return array<string, string>
	 */
	public static function language_names(): array {
		return self::LANGUAGES;
	}

	/**
	 * The default texts in a language; English for an unknown one.
	 *
	 * @param string $lang Language code.
	 * @return array<string, string>
	 */
	public static function defaults( string $lang ): array {
		return self::load( $lang )['texts'];
	}

	/**
	 * Names of the months and of the days of the week.
	 *
	 * @param string $lang Language code.
	 * @return array{0: list<string>, 1: list<string>}
	 */
	public static function calendar_words( string $lang ): array {
		$words = self::load( $lang );
		return array( $words['months'], $words['weekdays'] );
	}

	/**
	 * Texts for a language: defaults with the site owner's changes on top.
	 *
	 * @param string $lang Language code.
	 * @return array<string, mixed>
	 */
	public function in( string $lang ): array {
		$texts           = self::defaults( $lang );
		$own             = (array) ( ( (array) $this->settings->get( 'texts' ) )[ $lang ] ?? array() );
		$texts           = array_merge( $texts, array_intersect_key( $own, $texts ) );
		$words           = self::calendar_words( $lang );
		$texts['months'] = $words[0];
		$texts['wd']     = $words[1];
		return $texts;
	}

	/**
	 * Puts the values in place of {placeholders}.
	 *
	 * @param mixed                $tpl  The template.
	 * @param array<string, mixed> $vars Values by name.
	 */
	public static function fill( mixed $tpl, array $vars ): string {
		return strtr( (string) $tpl, array_combine( array_map( fn( $k ) => '{' . $k . '}', array_keys( $vars ) ), array_values( $vars ) ) );
	}

	/**
	 * "1 h", "30 min", "1 h 30 min" in the page language.
	 *
	 * @param mixed                $m Minutes.
	 * @param array<string, mixed> $t Texts of the form.
	 */
	public static function minutes( mixed $m, array $t ): string {
		$m = (int) $m;
		$h = intdiv( $m, 60 );
		$r = $m % 60;
		$s = array();
		if ( $h ) {
			$s[] = $h . ' ' . $t['h_unit'];
		}
		if ( $r ) {
			$s[] = $r . ' ' . $t['min_unit'];
		}
		return implode( ' ', $s );
	}

	/**
	 * A length in hours as text, like bkb_fmt_minutes().
	 *
	 * @param mixed                $h Hours.
	 * @param array<string, mixed> $t Texts of the form.
	 */
	public static function hours( mixed $h, array $t ): string {
		return self::minutes( (int) round( (float) $h * 60 ), $t );
	}

	/**
	 * The file of a language.
	 *
	 * @param string $lang Language code.
	 * @return array{texts: array<string, string>, months: list<string>, weekdays: list<string>}
	 */
	private static function load( string $lang ): array {
		static $loaded = array();
		$code          = isset( self::LANGUAGES[ $lang ] ) ? $lang : 'en';
		if ( ! isset( $loaded[ $code ] ) ) {
			$loaded[ $code ] = require __DIR__ . '/lang/' . $code . '.php';
		}
		return $loaded[ $code ];
	}
}
