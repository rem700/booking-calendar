<?php
/**
 * Text of a Direct message for the client history.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Instagram;

/**
 * The message text, or what was attached: "[photo]", "[reel]" and so on.
 */
final class MessageText {

	/**
	 * Sets up the texts.
	 *
	 * @param array<string, string> $labels Words for image, video, audio, share, story_mention, ig_reel,
	 *                                      reply_story (a reply to a story) and message (an empty message).
	 */
	public function __construct( private readonly array $labels ) {
	}

	/**
	 * Text for the history.
	 *
	 * @param array<string, mixed> $msg A message from the webhook or from the conversations.
	 */
	public function of( array $msg ): string {
		$text = trim( (string) ( $msg['text'] ?? ( $msg['message'] ?? '' ) ) );
		$att  = $msg['attachments']['data'] ?? ( $msg['attachments'] ?? array() );
		foreach ( (array) $att as $a ) {
			$a     = (array) $a;
			$type  = (string) ( $a['type'] ?? ( isset( $a['image_data'] ) ? 'image' : ( isset( $a['video_data'] ) ? 'video' : 'file' ) ) );
			$text .= ( '' === $text ? '' : "\n" ) . '[' . ( $this->label( $type ) ?? $type ) . ']';
		}
		if ( ! empty( $msg['reply_to']['story'] ) ) {
			$text = '[' . $this->label( 'reply_story' ) . '] ' . $text;
		}
		return '' === $text ? '[' . $this->label( 'message' ) . ']' : $text;
	}

	/**
	 * A word for an attachment type, or null when there is none.
	 *
	 * @param string $key Type.
	 */
	private function label( string $key ): ?string {
		return $this->labels[ $key ] ?? null;
	}
}
