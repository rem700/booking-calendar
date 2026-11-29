<?php
/**
 * Tests of an e-mail.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Core;

use PHPUnit\Framework\TestCase;
use Shootbook\Core\Mail\Email;

/**
 * The addresses of an e-mail.
 */
final class EmailTest extends TestCase {

	public function test_one_address_or_several_as_a_list(): void {
		$this->assertSame( array( 'a@example.test' ), ( new Email( 'a@example.test', 'S', 'B' ) )->recipients() );
		$this->assertSame( array( 'a@example.test', 'b@example.test' ), ( new Email( ' a@example.test, b@example.test ,', 'S', 'B' ) )->recipients() );
		$this->assertSame( array( 'a@example.test', 'b@example.test' ), ( new Email( array( 'a@example.test', ' ', 'b@example.test' ), 'S', 'B' ) )->recipients() );
	}

	public function test_keeps_what_it_was_given(): void {
		$e = new Email( array( 'a@example.test' ), 'Subject', 'Text', array( 'Reply-To: X <x@example.test>' ), array( '/tmp/booking.ics' ) );
		$this->assertSame( array( 'a@example.test' ), $e->to );
		$this->assertSame( array( 'Reply-To: X <x@example.test>' ), $e->headers );
		$this->assertSame( array( '/tmp/booking.ics' ), $e->attachments );
	}
}
