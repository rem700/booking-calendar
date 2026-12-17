<?php
/**
 * A draft of a reply to a client.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Ai;

/**
 * Writes a reply to a request or a message in the client's language, with a translation
 * into the admin's language. Nothing is sent: the admin reads it, changes it and sends it.
 */
final class ReplyDraft implements AiTask {

	/**
	 * Sets up the task.
	 *
	 * @param string $studio      The studio, as text.
	 * @param string $situation   The request, the client card and the history, as text.
	 * @param string $client_lang Name of the language to write in, like Russian.
	 * @param string $admin_lang  Name of the admin's language.
	 * @param string $wish        What the admin wants to say, in their words; may be ''.
	 * @param string $examples    The studio's ready-made replies, as examples of its tone; may be ''.
	 */
	public function __construct(
		private readonly string $studio,
		private readonly string $situation,
		private readonly string $client_lang,
		private readonly string $admin_lang,
		private readonly string $wish = '',
		private readonly string $examples = ''
	) {
	}

	/** A short name for the journal. */
	public function feature(): string {
		return 'reply';
	}

	/** The instructions of this task. */
	public function instructions(): string {
		return Instructions::BASE . "\n\n" . <<<'TXT'
Your task: write the next message from the studio to this client.
- Answer what the client asked or what the request needs now (confirm details, offer free times from the list, ask what is missing). Use only facts from the studio data, the request and the history. Never invent prices, free times, addresses or promises.
- If a free time is needed, offer only times from "Free start times". If none fit, say so and ask which other day suits them.
- Write as a person from the studio: short, warm, plain. No subject line, no placeholders in brackets. Contacts marked like [EMAIL_1] or [PHONE_1] may be used as they are.
- If the admin gave a wish, follow it.
- "reply" is the message in the client's language. "translation" is the same message in the admin's language, or "" when both languages are the same.
TXT;
	}

	/** The studio, as text. */
	public function studio(): string {
		return $this->studio;
	}

	/** The data of this call. */
	public function prompt(): string {
		$p = $this->situation . "\n\nWrite in: " . $this->client_lang . "\nAdmin's language: " . $this->admin_lang;
		if ( '' !== trim( $this->examples ) ) {
			$p .= "\n\nThe studio's ready-made replies, to match their tone:\n" . $this->examples;
		}
		if ( '' !== trim( $this->wish ) ) {
			$p .= "\n\nThe admin's wish for this message:\n" . $this->wish;
		}
		return $p;
	}

	/**
	 * The JSON schema of the answer.
	 *
	 * @return array<string, mixed>
	 */
	public function schema(): array {
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'reply'       => array( 'type' => 'string' ),
				'translation' => array( 'type' => 'string' ),
			),
			'required'             => array( 'reply', 'translation' ),
			'additionalProperties' => false,
		);
	}

	/** How hard the model thinks. */
	public function effort(): string {
		return 'medium';
	}

	/**
	 * The answer, checked and cleaned.
	 *
	 * @param array<string, mixed> $answer The decoded JSON answer.
	 * @return array<string, mixed>
	 * @throws AiError When the answer cannot be used.
	 */
	public function read( array $answer ): array {
		$reply = trim( (string) ( $answer['reply'] ?? '' ) );
		if ( '' === $reply ) {
			throw new AiError( 'answer', 'empty reply' );
		}
		return array(
			'reply'       => $reply,
			'translation' => trim( (string) ( $answer['translation'] ?? '' ) ),
		);
	}
}
