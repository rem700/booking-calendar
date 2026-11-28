<?php
/**
 * Tests of the service container.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Core;

use PHPUnit\Framework\TestCase;
use Shootbook\Core\Container;
use Shootbook\Core\ContainerException;
use stdClass;

/**
 * The container makes each service once and finds the services it depends on.
 */
final class ContainerTest extends TestCase {

	public function test_makes_a_service_once(): void {
		$c     = new Container();
		$calls = 0;
		$c->set(
			'clock',
			static function () use ( &$calls ) {
				++$calls;
				return new stdClass();
			}
		);

		$this->assertSame( $c->get( 'clock' ), $c->get( 'clock' ) );
		$this->assertSame( 1, $calls );
	}

	public function test_a_factory_gets_its_dependencies_from_the_container(): void {
		$c = new Container();
		$c->set( 'tz', static fn () => 'Europe/Budapest' );
		$c->set( 'schedule', static fn ( Container $c ) => array( 'tz' => $c->get( 'tz' ) ) );

		$this->assertSame( array( 'tz' => 'Europe/Budapest' ), $c->get( 'schedule' ) );
	}

	public function test_set_replaces_a_service_already_made(): void {
		$c = new Container();
		$c->set( 'mailer', static fn () => 'real' );
		$c->get( 'mailer' );
		$c->set( 'mailer', static fn () => 'fake' );

		$this->assertSame( 'fake', $c->get( 'mailer' ) );
	}

	public function test_has(): void {
		$c = new Container();
		$c->set( 'a', static fn () => null );

		$this->assertTrue( $c->has( 'a' ) );
		$this->assertFalse( $c->has( 'b' ) );
	}

	public function test_a_service_made_as_null_is_kept(): void {
		$c     = new Container();
		$calls = 0;
		$c->set(
			'none',
			static function () use ( &$calls ) {
				++$calls;
				return null;
			}
		);
		$c->get( 'none' );
		$c->get( 'none' );

		$this->assertSame( 1, $calls );
	}

	public function test_an_unknown_service_is_an_error(): void {
		$this->expectException( ContainerException::class );
		( new Container() )->get( 'nothing' );
	}

	public function test_a_service_that_needs_itself_is_an_error(): void {
		$c = new Container();
		$c->set( 'a', static fn ( Container $c ) => $c->get( 'b' ) );
		$c->set( 'b', static fn ( Container $c ) => $c->get( 'a' ) );

		$this->expectException( ContainerException::class );
		$this->expectExceptionMessage( 'depends on itself' );
		$c->get( 'a' );
	}
}
