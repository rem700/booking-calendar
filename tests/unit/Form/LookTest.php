<?php
/**
 * Tests of the look of a form.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Form;

use PHPUnit\Framework\TestCase;
use Shootbook\Form\Look;

/**
 * Themes, colours and sizes.
 */
final class LookTest extends TestCase {

	public function test_a_look_saved_before_themes_stays_classic(): void {
		$old   = array( 'ink' => '#151517' );
		$shown = array(
			'numbers' => false,
			'onecol'  => true,
		);
		$this->assertSame( 'classic', Look::clean( $old )['theme'] );
		$this->assertSame( array(), Look::classes( $old ) );
		$this->assertSame( array( 'bkb-nonum', 'bkb-onecol' ), Look::classes( $shown ) );
	}

	public function test_unknown_values_become_the_defaults(): void {
		$c = Look::clean(
			array(
				'theme'  => 'neutral',
				'scheme' => 'pink',
				'size'   => 99,
				'width'  => 'wide',
			)
		);
		$this->assertSame( 'light', $c['scheme'] );
		$this->assertSame( 20, $c['size'] );
		$this->assertSame( '', $c['width'] );
		$this->assertTrue( $c['price'] );
	}

	public function test_only_changed_colours_are_kept(): void {
		$c = Look::clean(
			array(
				'colors' => array(
					'light' => array(
						'bg'      => Look::PALETTES['light']['bg'],
						'primary' => '#8A4B2A',
						'text'    => 'red;}body{display:none',
						'other'   => '#123456',
					),
				),
			)
		);
		$this->assertSame( array( 'primary' => '#8a4b2a' ), $c['colors']['light'] );
		$this->assertSame( array(), $c['colors']['dark'] );
	}

	public function test_css_has_the_colours_and_no_foreign_rules(): void {
		$css = Look::css(
			array(
				'theme'     => 'neutral',
				'body_font' => 'Inter;}</style><script>',
				'colors'    => array( 'dark' => array( 'bg' => '#101010' ) ),
			),
			'hall'
		);
		$this->assertStringContainsString( '[data-form="hall"]', $css );
		$this->assertStringContainsString( '[data-scheme="dark"]){', $css );
		$this->assertStringContainsString( '--bkb-bg:#101010', $css );
		$this->assertStringNotContainsString( '<', $css );
		$this->assertStringNotContainsString( 'Inter;', str_replace( '--bkb-font:Interstylescript;', '', $css ) );
	}

	/** The colours of the themes themselves can be read. */
	public function test_palettes_have_enough_contrast(): void {
		$lum = static function ( string $hex ): float {
			$c = array();
			foreach ( array( 1, 3, 5 ) as $i ) {
				$x   = hexdec( substr( $hex, $i, 2 ) ) / 255;
				$c[] = $x <= 0.04045 ? $x / 12.92 : ( ( $x + 0.055 ) / 1.055 ) ** 2.4;
			}
			return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
		};
		foreach ( Look::PALETTES as $scheme => $p ) {
			foreach ( array( array( 'text', 'bg' ), array( 'text', 'surface' ), array( 'muted', 'bg' ), array( 'muted', 'surface' ), array( 'on-primary', 'primary' ), array( 'error', 'bg' ) ) as [ $a, $b ] ) {
				$x = $lum( $p[ $a ] );
				$y = $lum( $p[ $b ] );
				$this->assertGreaterThanOrEqual( 4.5, ( max( $x, $y ) + 0.05 ) / ( min( $x, $y ) + 0.05 ), "$scheme: $a on $b" );
			}
		}
	}
}
