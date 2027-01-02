<?php
/**
 * Tests of the upgrade from older versions.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Core;

use PHPUnit\Framework\TestCase;
use Shootbook\WordPress\Upgrade;

/**
 * Settings from before 2.4.0 keep working as they did.
 */
final class UpgradeTest extends TestCase {

	public function test_old_settings_keep_the_admin_in_russian_and_get_the_ipar_source(): void {
		$cfg = Upgrade::from_before_2_4( array( 'studio' => 'X' ) );

		$this->assertSame( 'ru', $cfg['admin_lang'] );
		$this->assertSame( array( 'sources' => 'IPAR' ), $cfg['crm'] );
		$this->assertSame( 'X', $cfg['studio'] );
	}

	public function test_choices_already_made_stay(): void {
		$cfg = Upgrade::from_before_2_4(
			array(
				'admin_lang' => '',
				'crm'        => array(
					'sources' => 'Instagram',
					'digest'  => true,
				),
			)
		);

		$this->assertSame( '', $cfg['admin_lang'] );
		$this->assertSame(
			array(
				'sources' => 'Instagram',
				'digest'  => true,
			),
			$cfg['crm']
		);
	}

	public function test_empty_sources_get_ipar(): void {
		$cfg = Upgrade::from_before_2_4( array( 'crm' => array( 'sources' => '  ' ) ) );

		$this->assertSame( 'IPAR', $cfg['crm']['sources'] );
	}
}
