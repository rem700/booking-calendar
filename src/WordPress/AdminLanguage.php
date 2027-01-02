<?php
/**
 * Fixed language of the admin.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

/**
 * Keeps the plugin's admin in the language chosen in Settings → General, whatever the profile language is.
 * Used, for example, to keep the admin in Russian on sites that had it before 2.4.0.
 */
final class AdminLanguage {

	/**
	 * Locales by the value of the admin_lang setting.
	 */
	private const LOCALES = array(
		'en' => 'en_US',
		'ru' => 'ru_RU',
	);

	/**
	 * Sets up the admin language.
	 *
	 * @param string $languages_dir Folder of the bundled translations, with a slash at the end.
	 */
	public function __construct( private readonly string $languages_dir ) {
	}

	/**
	 * The locale for a value of the admin_lang setting, or '' to follow the profile.
	 *
	 * @param string $setting Value of admin_lang: '', 'en' or 'ru'.
	 */
	public static function locale( string $setting ): string {
		return self::LOCALES[ $setting ] ?? '';
	}

	/**
	 * Name of the bundled script translation file for the locale, from the file WordPress asked for.
	 *
	 * @param string $file   Path WordPress looks for, like …/shootbook-de_DE-<md5>.json.
	 * @param string $locale Locale to use instead.
	 */
	public function script_translation_file( string $file, string $locale ): string {
		return (string) preg_replace(
			'/shootbook-[A-Za-z_]+-([0-9a-f]{32})\.json$/',
			'shootbook-' . $locale . '-$1.json',
			$this->languages_dir . basename( $file )
		);
	}

	/**
	 * Loads the translations of the chosen language and keeps WordPress from loading others.
	 *
	 * @param string $setting Value of admin_lang: '', 'en' or 'ru'.
	 */
	public function apply( string $setting ): void {
		$locale = self::locale( $setting );
		if ( '' === $locale ) {
			return;
		}
		unload_textdomain( 'shootbook' );
		if ( 'en_US' !== $locale ) {
			load_textdomain( 'shootbook', $this->languages_dir . 'shootbook-' . $locale . '.mo' );
		}
		add_filter( 'override_load_textdomain', static fn ( $skip, $domain ) => 'shootbook' === $domain ? true : $skip, 10, 2 );
		add_filter(
			'load_script_translation_file',
			fn ( $file, $handle, $domain ) => 'shootbook' === $domain ? $this->script_translation_file( (string) $file, $locale ) : $file,
			10,
			3
		);
	}
}
