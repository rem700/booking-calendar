<?php
/**
 * Tests of the fixed admin language.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Core;

use PHPUnit\Framework\TestCase;
use Shootbook\WordPress\AdminLanguage;

/**
 * The admin_lang setting picks the locale and the bundled script translations.
 */
final class AdminLanguageTest extends TestCase {

	public function test_locale_of_each_setting(): void {
		$this->assertSame( 'ru_RU', AdminLanguage::locale( 'ru' ) );
		$this->assertSame( 'en_US', AdminLanguage::locale( 'en' ) );
		$this->assertSame( '', AdminLanguage::locale( '' ) );
		$this->assertSame( '', AdminLanguage::locale( 'de' ) );
	}

	public function test_script_translations_come_from_the_plugin_folder_in_the_chosen_language(): void {
		$lang = new AdminLanguage( '/plugins/bk-booking/languages/' );
		$hash = str_repeat( 'a1', 16 );

		$this->assertSame(
			'/plugins/bk-booking/languages/shootbook-ru_RU-' . $hash . '.json',
			$lang->script_translation_file( '/wp-content/languages/plugins/shootbook-de_DE-' . $hash . '.json', 'ru_RU' )
		);
	}

	public function test_other_files_keep_their_name(): void {
		$lang = new AdminLanguage( '/l/' );

		$this->assertSame( '/l/other.json', $lang->script_translation_file( '/x/other.json', 'ru_RU' ) );
	}
}
