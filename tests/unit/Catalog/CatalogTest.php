<?php
/**
 * Services, locations, packages and options of the settings.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Catalog;

use PHPUnit\Framework\TestCase;
use Shootbook\Catalog\Catalog;
use Shootbook\Core\Labels;
use Shootbook\Tests\Fakes\ArraySettings;
use Shootbook\Texts\FormTexts;

/**
 * Names in a language and what can be booked at a location.
 */
final class CatalogTest extends TestCase {

	private function catalog(): Catalog {
		return new Catalog(
			new ArraySettings(
				array(
					'services' => array(
						array(
							'id'    => 'portrait',
							'label' => array(
								'en' => 'Portrait',
								'ru' => '',
							),
						),
					),
					'packages' => array(
						array( 'id' => 'day' ),
						array(
							'id'        => 'hall-day',
							'locations' => array( 'hall-a' ),
						),
					),
					'options'  => array(
						array( 'id' => 'light' ),
						array(
							'id'        => 'smoke',
							'locations' => array( 'hall-a' ),
						),
					),
				)
			)
		);
	}

	public function test_a_name_falls_back_to_english_and_then_to_the_id(): void {
		$this->assertSame( 'Portrait', $this->catalog()->service_label( 'portrait', 'ru' ) );
		$this->assertSame( 'gone', $this->catalog()->service_label( 'gone', 'ru' ) );
		$this->assertSame( 'day', $this->catalog()->package_label( 'day', 'en' ) );
		$this->assertSame( 'Foto', Labels::pick( array( 'de' => 'Foto' ), 'ru', 'id' ) );
	}

	public function test_packages_and_options_follow_the_location(): void {
		$catalog = $this->catalog();

		$this->assertNotNull( $catalog->package_at( 'day', 'hall-b' ) );
		$this->assertNotNull( $catalog->package_at( 'hall-day', 'hall-a' ) );
		$this->assertNull( $catalog->package_at( 'hall-day', 'hall-b' ) );
		$this->assertNull( $catalog->package_at( '', 'hall-a' ) );
		$this->assertSame( array( 'light', 'smoke' ), array_column( $catalog->options_for( 'hall-a' ), 'id' ) );
		$this->assertSame( array( 'light' ), array_column( $catalog->options_for( 'hall-b' ), 'id' ) );
	}

	public function test_every_language_has_the_same_texts(): void {
		$keys = array_keys( FormTexts::defaults( 'en' ) );
		foreach ( FormTexts::languages() as $lang ) {
			$this->assertSame( array(), array_diff( $keys, array_keys( FormTexts::defaults( $lang ) ) ), $lang );
		}
		$this->assertSame( FormTexts::defaults( 'en' ), FormTexts::defaults( 'xx' ) );
	}
}
