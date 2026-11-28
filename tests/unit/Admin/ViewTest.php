<?php
/**
 * Tests of the templates.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Admin;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Shootbook\Admin\View;

/**
 * Rendering templates with their data.
 */
final class ViewTest extends TestCase {

	private function view(): View {
		return new View( __DIR__ . '/templates/' );
	}

	public function test_template_gets_its_data(): void {
		$this->assertSame( 'Hi, Kate &amp; Co!', $this->view()->capture( 'admin/hello', array( 'name' => 'Kate & Co' ) ) );
	}

	public function test_template_sees_only_its_data(): void {
		$this->assertSame( 'file,v', $this->view()->capture( 'admin/scope', array( 'name' => 'x' ) ) );
	}

	/**
	 * Names that are not templates.
	 *
	 * @return array<string, array{string}>
	 */
	public static function bad_names(): array {
		return array(
			'missing'   => array( 'admin/nope' ),
			'parent'    => array( '../ViewTest' ),
			'absolute'  => array( '/etc/passwd' ),
			'extension' => array( 'admin/hello.php' ),
		);
	}

	/**
	 * A bad name is refused.
	 *
	 * @param string $name Template name.
	 * @dataProvider bad_names
	 */
	public function test_bad_names_are_refused( string $name ): void {
		$this->expectException( InvalidArgumentException::class );
		$this->view()->capture( $name );
	}
}
