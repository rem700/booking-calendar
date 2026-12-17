<?php
/**
 * Tests of the assistant's core.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Ai;

use PHPUnit\Framework\TestCase;
use Shootbook\Tests\Fakes\MemoryAi;
use Shootbook\Tests\Fakes\ScriptedHttp;
use Shootbook\Ai\AiError;
use Shootbook\Ai\Assistant;
use Shootbook\Ai\Claude;
use Shootbook\Ai\ClientReview;
use Shootbook\Ai\KeyBox;
use Shootbook\Ai\Masker;
use Shootbook\Ai\MessageReader;
use Shootbook\Ai\Models;
use Shootbook\Ai\ReplyDraft;
use Shootbook\Core\Http\HttpError;
use Shootbook\Core\Http\HttpResponse;

/**
 * Hiding contacts, the key box, prices, and the calls to the API.
 */
final class AiTest extends TestCase {

	/**
	 * A message of the API with a JSON answer.
	 *
	 * @param array<string, mixed> $json  The answer.
	 * @param string               $stop  Stop reason.
	 * @param string               $model Model that answered.
	 */
	private static function message( array $json, string $stop = 'end_turn', string $model = 'claude-opus-5-5' ): HttpResponse {
		return new HttpResponse(
			200,
			(string) json_encode( // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- no WordPress in unit tests.

				array(
					'model'       => $model,
					'stop_reason' => $stop,
					'content'     => array(
						array(
							'type'     => 'thinking',
							'thinking' => '',
						),
						array(
							'type' => 'text',
							'text' => (string) json_encode( // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- no WordPress in unit tests.
								$json
							),
						),
					),
					'usage'       => array(
						'input_tokens'            => 1000,
						'cache_read_input_tokens' => 2000,
						'output_tokens'           => 500,
					),
				)
			)
		);
	}

	private static function draft( string $situation = 'Request: Anna, anna@example.com, +36 30 123 4567, 2027-01-12 14:00' ): ReplyDraft {
		return new ReplyDraft( 'Studio: Test Studio', $situation, 'Russian', 'Russian', 'offer 15:00' );
	}

	public function test_contacts_are_hidden_and_put_back(): void {
		$m    = new Masker();
		$text = $m->mask( 'Anna anna@example.com, tel +36 30 123 4567, again anna@example.com, on 2027-01-12 at 14:00, 630 €, 12-01-2027' );
		$this->assertSame( 'Anna [EMAIL_1], tel [PHONE_1], again [EMAIL_1], on 2027-01-12 at 14:00, 630 €, 12-01-2027', $text );
		$this->assertSame( array( 'a' => 'Write to anna@example.com' ), $m->unmask_all( array( 'a' => 'Write to [EMAIL_1]' ) ) );
	}

	public function test_the_key_box_opens_only_with_its_secret(): void {
		$box    = new KeyBox( 'secret one' );
		$sealed = $box->seal( 'sk-ant-123' );
		$this->assertStringStartsWith( 'sb1:', $sealed );
		$this->assertStringNotContainsString( 'sk-ant', $sealed );
		$this->assertSame( 'sk-ant-123', $box->open( $sealed ) );
		$this->assertSame( '', ( new KeyBox( 'secret two' ) )->open( $sealed ) );
		$this->assertSame( '', $box->open( 'sk-ant-123' ) );
		$this->assertSame( '', $box->seal( '' ) );
	}

	public function test_cost_follows_the_price_list(): void {
		$usage = array(
			'input_tokens'            => 1000000,
			'cache_read_input_tokens' => 1000000,
			'output_tokens'           => 100000,
		);
		$this->assertEqualsWithDelta( 4 + 0.2 + 2, Models::cost( 'claude-opus-5-5', $usage ), 0.0001 );
		$this->assertEqualsWithDelta( 0.5 + 0.025 + 0.25, Models::cost( 'claude-haiku-5-5', $usage ), 0.0001 );
		$this->assertSame( Models::DEFAULT, Models::valid( 'gpt' ) );
	}

	public function test_a_draft_is_asked_with_hidden_contacts_and_comes_back_with_them(): void {
		$http = new ScriptedHttp(
			self::message(
				array(
					'reply'       => 'Анна, 15:00 свободно. Пишите на [EMAIL_1].',
					'translation' => '',
				)
			)
		);
		$ai   = new MemoryAi();
		$out  = ( new Assistant( new Claude( $http ), $ai ) )->run( self::draft(), 7 );

		$this->assertSame( 'Анна, 15:00 свободно. Пишите на anna@example.com.', $out['reply'] );
		$req  = $http->sent[0];
		$body = $http->body();
		$this->assertSame( Claude::URL, $req->url );
		$this->assertSame( 'sk-test', $req->headers['x-api-key'] );
		$this->assertSame( Claude::VERSION, $req->headers['anthropic-version'] );
		$this->assertSame( Claude::FALLBACK_BETA, $req->headers['anthropic-beta'] );
		$this->assertSame( 'default', $body['fallbacks'] );
		$this->assertSame( 'claude-opus-5-5', $body['model'] );
		$this->assertSame( 'json_schema', $body['output_config']['format']['type'] );
		$this->assertSame( 'medium', $body['output_config']['effort'] );
		$this->assertArrayNotHasKey( 'thinking', $body );
		$this->assertSame( array( 'type' => 'ephemeral' ), $body['system'][1]['cache_control'] );
		$this->assertStringNotContainsString( 'anna@example.com', ( is_string( $req->body ) ? $req->body : '' ) );
		$this->assertStringNotContainsString( '123 4567', ( is_string( $req->body ) ? $req->body : '' ) );
		$this->assertStringContainsString( '[PHONE_1]', $body['messages'][0]['content'] );
		$this->assertStringContainsString( 'offer 15:00', $body['messages'][0]['content'] );

		$this->assertCount( 1, $ai->journal );
		$this->assertSame( 'reply', $ai->journal[0]['feature'] );
		$this->assertSame( 7, $ai->journal[0]['client'] );
		$this->assertSame( 3000, $ai->journal[0]['input'] );
		$this->assertEqualsWithDelta( ( 1000 * 4 + 2000 * 0.2 + 500 * 20 ) / 1000000, $ai->journal[0]['cost'], 0.000001 );
	}

	public function test_without_masking_contacts_go_as_they_are_and_haiku_has_no_fallback(): void {
		$http = new ScriptedHttp(
			self::message(
				array(
					'reply'       => 'Hi',
					'translation' => '',
				),
				'end_turn',
				'claude-haiku-5-5'
			)
		);
		$ai   = new MemoryAi( 'sk-test', 0, 0, false, 'claude-haiku-5-5' );
		( new Assistant( new Claude( $http ), $ai ) )->run( self::draft() );
		$this->assertStringContainsString( 'anna@example.com', ( is_string( $http->sent[0]->body ) ? $http->sent[0]->body : '' ) );
		$this->assertArrayNotHasKey( 'fallbacks', $http->body() );
		$this->assertArrayNotHasKey( 'anthropic-beta', $http->sent[0]->headers );
	}

	public function test_no_key_and_a_used_limit_stop_before_any_call(): void {
		$http = new ScriptedHttp( self::message( array() ) );
		foreach ( array(
			'no_key' => new MemoryAi( '' ),
			'limit'  => new MemoryAi( 'sk-test', 5, 5 ),
		) as $reason => $ai ) {
			try {
				( new Assistant( new Claude( $http ), $ai ) )->run( self::draft() );
				$this->fail( 'no error' );
			} catch ( AiError $e ) {
				$this->assertSame( $reason, $e->reason );
			}
		}
		$this->assertSame( array(), $http->sent );
	}

	public function test_api_errors_are_named_and_noted(): void {
		$cases = array(
			'key'        => new HttpResponse( 401, '{"type":"error","error":{"type":"authentication_error","message":"invalid x-api-key"}}' ),
			'credit'     => new HttpResponse( 400, '{"type":"error","error":{"type":"invalid_request_error","message":"Your credit balance is too low"}}' ),
			'busy'       => new HttpResponse( 529, '{"type":"error","error":{"type":"overloaded_error","message":"Overloaded"}}' ),
			'connection' => new HttpError( 'http_request_failed', 'timeout' ),
			'refusal'    => self::message( array(), 'refusal' ),
			'answer'     => self::message(
				array(
					'reply'       => '',
					'translation' => '',
				)
			),
		);
		foreach ( $cases as $reason => $answer ) {
			$ai = new MemoryAi();
			try {
				( new Assistant( new Claude( new ScriptedHttp( $answer ) ), $ai ) )->run( self::draft() );
				$this->fail( 'no error for ' . $reason );
			} catch ( AiError $e ) {
				$this->assertSame( $reason, $e->reason );
				$this->assertSame( $reason, $ai->journal[0]['error'] );
			}
		}
	}

	public function test_a_token_limit_counts_first_and_cuts_the_answer_to_what_is_left(): void {
		$http       = new ScriptedHttp(
			new HttpResponse( 200, '{"input_tokens":3000}' ),
			self::message(
				array(
					'reply'       => 'Hi',
					'translation' => '',
				)
			)
		);
		$ai         = new MemoryAi();
		$ai->tokens = 10000;
		$ai->used   = 2000;
		( new Assistant( new Claude( $http ), $ai ) )->run( self::draft() );

		$this->assertSame( Claude::COUNT_URL, $http->sent[0]->url );
		$count = (array) json_decode( ( is_string( $http->sent[0]->body ) ? $http->sent[0]->body : '' ), true );
		$this->assertSame( array( 'model', 'system', 'messages' ), array_keys( $count ) );
		$body = $http->body();
		$this->assertSame( Claude::URL, $http->sent[1]->url );
		$this->assertLessThan( 10000 - 2000 - 3000, $body['max_tokens'] );
		$this->assertGreaterThan( 4000, $body['max_tokens'] );
		$this->assertArrayNotHasKey( 'fallbacks', $body );
		$this->assertSame( 2000 + 3500, $ai->used );
	}

	public function test_a_token_limit_stops_a_call_that_would_not_fit(): void {
		$http       = new ScriptedHttp( new HttpResponse( 200, '{"input_tokens":3000}' ) );
		$ai         = new MemoryAi();
		$ai->tokens = 10000;
		$ai->used   = 6000;
		try {
			( new Assistant( new Claude( $http ), $ai ) )->run( self::draft() );
			$this->fail( 'no error' );
		} catch ( AiError $e ) {
			$this->assertSame( 'limit', $e->reason );
		}
		$this->assertCount( 1, $http->sent );
		$ai->used = 9000;
		$this->assertTrue( ( new Assistant( new Claude( $http ), $ai ) )->over_limit() );
	}

	public function test_a_message_is_read_into_known_values_only(): void {
		$reader = new MessageReader( 'Studio', 'Hi, I am Anna (@anna.ph), 2 hours in Hall A on Jan 12 at 2pm', '2026-12-17 (Thursday)', array( 'standard' ), array( 'hall-a', 'hall-b' ), array( '1', '2', 'p:day' ), array( 'en', 'ru' ) );
		$http   = new ScriptedHttp(
			self::message(
				array(
					'name'      => 'Anna',
					'instagram' => '@anna.ph',
					'email'     => '',
					'phone'     => '',
					'lang'      => 'en',
					'service'   => 'premium',
					'location'  => 'hall-a',
					'date'      => '2027-01-12',
					'time'      => '2pm',
					'hours'     => '2',
					'summary'   => 'Wants 2 hours in Hall A.',
					'task'      => '',
				)
			)
		);
		$out    = ( new Assistant( new Claude( $http ), new MemoryAi() ) )->run( $reader );
		$this->assertSame( 'anna.ph', $out['instagram'] );
		$this->assertSame( '', $out['service'] );
		$this->assertSame( 'hall-a', $out['location'] );
		$this->assertSame( '', $out['time'] );
		$this->assertSame( '2', $out['hours'] );
		$this->assertSame( 'low', $http->body()['output_config']['effort'] );
		$schema = $http->body()['output_config']['format']['schema'];
		$this->assertSame( array( '', 'hall-a', 'hall-b' ), $schema['properties']['location']['enum'] );
		$this->assertFalse( $schema['additionalProperties'] );
	}

	public function test_a_review_suggests_only_a_known_stage_and_a_future_due_date(): void {
		$review = new ClientReview( 'Studio', 'Client: Anna, stage new', '2026-12-17 (Thursday)', array( 'new', 'replied' ), 'Russian' );
		$ok     = $review->read(
			array(
				'summary' => 'S',
				'waiting' => 'W',
				'next'    => 'N',
				'stage'   => 'replied',
				'task'    => 'Call',
				'due'     => '2026-12-18',
			)
		);
		$this->assertSame( array( 'replied', 'Call', '2026-12-18' ), array( $ok['stage'], $ok['task'], $ok['due'] ) );
		$bad = $review->read(
			array(
				'summary' => 'S',
				'waiting' => 'W',
				'next'    => 'N',
				'stage'   => 'vip',
				'task'    => '',
				'due'     => '2026-12-01',
			)
		);
		$this->assertSame( array( '', '', '' ), array( $bad['stage'], $bad['task'], $bad['due'] ) );
	}
}
