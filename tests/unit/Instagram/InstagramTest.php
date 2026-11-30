<?php
/**
 * Tests of reading Instagram Direct.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Instagram;

use PHPUnit\Framework\TestCase;
use Shootbook\Instagram\Conversations;
use Shootbook\Instagram\MessageText;
use Shootbook\Instagram\ReplyWindow;
use Shootbook\Instagram\Webhook;

/**
 * Message texts, the webhook, the hourly check and the 24 hours to answer.
 */
final class InstagramTest extends TestCase {

	private function text(): MessageText {
		return new MessageText(
			array(
				'image'       => 'photo',
				'ig_reel'     => 'reel',
				'reply_story' => 'reply to a story',
				'message'     => 'message',
			)
		);
	}

	public function test_text_with_attachments(): void {
		$t = $this->text();
		$this->assertSame( 'Hi', $t->of( array( 'text' => ' Hi ' ) ) );
		$this->assertSame(
			'Look' . "\n" . '[photo]' . "\n" . '[reel]',
			$t->of(
				array(
					'message'     => 'Look',
					'attachments' => array( 'data' => array( array( 'image_data' => array() ), array( 'type' => 'ig_reel' ) ) ),
				)
			)
		);
		$this->assertSame( '[sticker]', $t->of( array( 'attachments' => array( array( 'type' => 'sticker' ) ) ) ) );
		$this->assertSame(
			'[reply to a story] Nice',
			$t->of(
				array(
					'text'     => 'Nice',
					'reply_to' => array( 'story' => array( 'id' => '1' ) ),
				)
			)
		);
		$this->assertSame( '[message]', $t->of( array() ) );
	}

	public function test_webhook_signature(): void {
		$sig = 'sha256=' . hash_hmac( 'sha256', '{"a":1}', 'secret' );
		$this->assertTrue( Webhook::signed( '{"a":1}', 'secret', $sig ) );
		$this->assertFalse( Webhook::signed( '{"a":2}', 'secret', $sig ) );
		$this->assertFalse( Webhook::signed( '{"a":1}', '', 'sha256=' . hash_hmac( 'sha256', '{"a":1}', '' ) ) );
	}

	public function test_webhook_messages(): void {
		$payload = array(
			'entry' => array(
				array(
					'messaging' => array(
						array(
							'sender'    => array( 'id' => 'client' ),
							'recipient' => array( 'id' => 'studio' ),
							'timestamp' => 1796295600123,
							'message'   => array(
								'mid'  => 'm1',
								'text' => 'Hello',
							),
						),
						array(
							'sender'    => array( 'id' => 'studio' ),
							'recipient' => array( 'id' => 'client' ),
							'message'   => array(
								'mid'     => 'm2',
								'is_echo' => true,
							),
						),
						array(
							'sender'  => array( 'id' => 'client' ),
							'message' => array(
								'mid'        => 'm3',
								'is_deleted' => true,
							),
						),
						array( 'read' => array( 'mid' => 'm1' ) ),
					),
				),
			),
		);
		$m       = Webhook::messages( $payload, 'studio' );
		$this->assertCount( 2, $m );
		$this->assertSame( array( 'm1', 'client', true, 1796295600 ), array( $m[0]->mid, $m[0]->person, $m[0]->incoming, $m[0]->time ) );
		$this->assertSame( 'Hello', $m[0]->raw['text'] );
		$this->assertSame( array( 'm2', 'client', false ), array( $m[1]->mid, $m[1]->person, $m[1]->incoming ) );
	}

	public function test_conversations_since_a_moment_oldest_first(): void {
		$since  = (int) strtotime( '2026-12-03T10:00:00+0000' );
		$answer = array(
			'data' => array(
				array(
					'updated_time' => '2026-12-03T12:00:00+0000',
					'messages'     => array(
						'data' => array(
							array(
								'id'           => 'new',
								'created_time' => '2026-12-03T12:00:00+0000',
								'from'         => array( 'id' => 'studio' ),
								'to'           => array( 'data' => array( array( 'id' => 'client' ) ) ),
							),
							array(
								'id'           => 'mid',
								'created_time' => '2026-12-03T11:00:00+0000',
								'from'         => array( 'id' => 'client' ),
							),
							array(
								'id'           => 'old',
								'created_time' => '2026-12-03T09:00:00+0000',
								'from'         => array( 'id' => 'client' ),
							),
						),
					),
				),
				array(
					'updated_time' => '2026-12-01T12:00:00+0000',
					'messages'     => array( 'data' => array( array( 'id' => 'skipped' ) ) ),
				),
			),
		);
		$m      = Conversations::messages( $answer, $since, 'studio' );
		$this->assertSame( array( 'mid', 'new' ), array_map( fn( $x ) => $x->mid, $m ) );
		$this->assertSame( array( 'client', true ), array( $m[0]->person, $m[0]->incoming ) );
		$this->assertSame( array( 'client', false ), array( $m[1]->person, $m[1]->incoming ) );
	}

	public function test_reply_window(): void {
		$now = (int) strtotime( '2026-12-03 12:00:00 UTC' );
		$this->assertSame( (int) strtotime( '2026-12-04 11:00:00 UTC' ), ReplyWindow::until( '2026-12-03 11:00:00', $now ) );
		$this->assertSame( 0, ReplyWindow::until( '2026-12-02 11:00:00', $now ) );
		$this->assertSame( 0, ReplyWindow::until( null, $now ) );
		$this->assertSame( 0, ReplyWindow::until( '', $now ) );
	}
}
