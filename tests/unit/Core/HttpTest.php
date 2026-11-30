<?php
/**
 * Tests of a request and an answer.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Core;

use PHPUnit\Framework\TestCase;
use Shootbook\Core\Http\HttpRequest;
use Shootbook\Core\Http\HttpResponse;

/**
 * What a request carries and how an answer is read.
 */
final class HttpTest extends TestCase {

	public function test_a_json_request_has_the_body_and_the_content_type(): void {
		$r = HttpRequest::json( 'PATCH', 'https://api.example.test/x', array( 'a' => 'é' ), array( 'Authorization' => 'Bearer t' ) );
		$this->assertSame( 'PATCH', $r->method );
		$this->assertIsString( $r->body );
		$this->assertSame( array( 'a' => 'é' ), json_decode( $r->body, true ) );
		$this->assertSame(
			array(
				'Authorization' => 'Bearer t',
				'Content-Type'  => 'application/json',
			),
			$r->headers
		);
		$this->assertFalse( $r->public_only );
	}

	public function test_a_form_request_keeps_the_fields_and_the_timeout(): void {
		$r = HttpRequest::form( 'https://oauth.example.test/token', array( 'code' => 'c' ), 10 );
		$this->assertSame( 'POST', $r->method );
		$this->assertSame( array( 'code' => 'c' ), $r->body );
		$this->assertSame( 10.0, $r->timeout );
		$this->assertNull( HttpRequest::get( 'https://example.test/' )->body );
	}

	public function test_an_answer_gives_json_and_headers(): void {
		$a = new HttpResponse( 200, '{"ok":true}', array( 'content-type' => 'application/json' ) );
		$this->assertSame( array( 'ok' => true ), $a->json() );
		$this->assertSame( 'application/json', $a->header( 'Content-Type' ) );
		$this->assertSame( '', $a->header( 'X-Missing' ) );
		$this->assertNull( ( new HttpResponse( 502, 'Bad gateway' ) )->json() );
		$this->assertNull( ( new HttpResponse( 200, 'true' ) )->json() );
	}
}
