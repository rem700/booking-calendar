<?php
/**
 * Tests of the structure of a form.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Form;

use PHPUnit\Framework\TestCase;
use Shootbook\Form\Layout;

/**
 * The order of steps and fields, and conditions.
 */
final class LayoutTest extends TestCase {

	public function test_order_keeps_every_step_once(): void {
		$this->assertSame( array( 'slot', 'session', 'details' ), Layout::order( array( 'slot', 'slot', 'junk', 5 ), Layout::SECTIONS ) );
		$this->assertSame( Layout::SECTIONS, Layout::order( null, Layout::SECTIONS ) );
	}

	public function test_a_new_own_field_goes_last(): void {
		$list = Layout::fields(
			array(
				'order'  => array( 'email', 'x-a', 'x-deleted' ),
				'custom' => array( array( 'id' => 'a' ), array( 'id' => 'b' ) ),
			)
		);
		$this->assertSame( array( 'email', 'x-a' ), array_slice( $list, 0, 2 ) );
		$this->assertSame( 'x-b', end( $list ) );
		$this->assertNotContains( 'x-deleted', $list );
	}

	public function test_conditions(): void {
		$this->assertTrue( Layout::shown( array(), 'pro', '' ) );
		$both = array(
			'services'  => array( 'pro' ),
			'locations' => array( 'a' ),
		);
		$this->assertTrue( Layout::shown( $both, 'pro', 'a' ) );
		$this->assertFalse( Layout::shown( $both, 'pro', 'b' ) );
		$this->assertFalse( Layout::shown( $both, 'std', 'a' ) );
	}
}
