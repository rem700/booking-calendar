<?php
/**
 * Tests of an API request and answer.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Core;

use PHPUnit\Framework\TestCase;
use Shootbook\Core\Api\ApiRequest;
use Shootbook\Core\Api\ApiResponse;

/**
 * How a request is read and what an answer sends.
 */
final class ApiTest extends TestCase {

	public function test_headers_are_found_by_any_spelling(): void {
		$r = new ApiRequest( 'POST', array( 'key' => 'k' ), array( 'key' => 'k' ), '{}', array( 'X-Hub-Signature-256' => 'sha256=1' ), array() );
		$this->assertSame( 'sha256=1', $r->header( 'x_hub_signature_256' ) );
		$this->assertSame( 'sha256=1', $r->header( 'X-HUB-SIGNATURE-256' ) );
		$this->assertSame( '', $r->header( 'Authorization' ) );
		$this->assertSame( 'k', $r->param( 'key' ) );
		$this->assertNull( $r->param( 'missing' ) );
		$this->assertSame( array(), $r->json() );
		$this->assertNull( ( new ApiRequest( 'GET' ) )->json() );
	}

	public function test_an_error_is_sent_as_wordpress_sends_one(): void {
		$e = ApiResponse::error( 'fields', 'fields', 422 );
		$this->assertTrue( $e->is_error() );
		$this->assertSame(
			array(
				'code'    => 'fields',
				'message' => 'fields',
				'data'    => array( 'status' => 422 ),
			),
			$e->body()
		);
	}

	public function test_json_and_raw_answers(): void {
		$j = ApiResponse::json( array( 'ok' => true ), 200, array( 'Cache-Control' => 'no-store' ) );
		$this->assertFalse( $j->is_error() );
		$this->assertSame( array( 'ok' => true ), $j->body() );
		$this->assertNull( $j->raw );
		$f = ApiResponse::raw( 'BEGIN:VCALENDAR', 'text/calendar; charset=utf-8', 200, array( 'Cache-Control' => 'no-store' ) );
		$this->assertSame( 'BEGIN:VCALENDAR', $f->raw );
		$this->assertSame(
			array(
				'Content-Type'  => 'text/calendar; charset=utf-8',
				'Cache-Control' => 'no-store',
			),
			$f->headers
		);
	}
}
