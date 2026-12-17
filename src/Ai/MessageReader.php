<?php
/**
 * Reads a message into the fields of a request.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Ai;

/**
 * Takes what a client wrote on Instagram, by e-mail or what the admin noted from a call,
 * and fills the form of a request added by hand. The admin checks the form and saves it.
 */
final class MessageReader implements AiTask {

	/**
	 * Sets up the task.
	 *
	 * @param string             $studio    The studio, as text.
	 * @param string             $text      The message or the chat.
	 * @param string             $today     Today in the studio's time zone, like 2026-12-17 (Thursday).
	 * @param array<int, string> $services  Service ids.
	 * @param array<int, string> $locations Location ids.
	 * @param array<int, string> $durations Session lengths and packages as form values, like "2" or "p:half-day".
	 * @param array<int, string> $langs     Language codes the client may speak in, like en, ru.
	 */
	public function __construct(
		private readonly string $studio,
		private readonly string $text,
		private readonly string $today,
		private readonly array $services,
		private readonly array $locations,
		private readonly array $durations,
		private readonly array $langs
	) {
	}

	/** A short name for the journal. */
	public function feature(): string {
		return 'read';
	}

	/** The instructions of this task. */
	public function instructions(): string {
		return Instructions::BASE . "\n\n" . <<<'TXT'
Your task: read the message below and fill in a booking request from it.
- Use "" for anything the message does not say. Do not guess a date, a time, a service or contacts.
- Dates are YYYY-MM-DD and times HH:MM, in the studio's time zone. Work out words like "next Saturday" from today's date. A date that has passed this year means next year.
- "service", "location" and "hours" must be one of the ids from the studio data or "".
- "instagram" is the handle without @. Contacts marked like [EMAIL_1] or [PHONE_1] go in as they are.
- "lang" is the language the client writes in, from the given codes, or "".
- "summary" is one or two sentences in the admin's language about what the client wants, for the request.
- "task" is a short to-do for the admin if something is still open (for example: ask which day suits them), else "".
TXT;
	}

	/** The studio, as text. */
	public function studio(): string {
		return $this->studio;
	}

	/** The data of this call. */
	public function prompt(): string {
		return 'Today: ' . $this->today . "\n\nThe message:\n<<<\n" . $this->text . "\n>>>";
	}

	/**
	 * The JSON schema of the answer.
	 *
	 * @return array<string, mixed>
	 */
	public function schema(): array {
		$str = array( 'type' => 'string' );
		return array(
			'type'                 => 'object',
			'properties'           => array(
				'name'      => $str,
				'instagram' => $str,
				'email'     => $str,
				'phone'     => $str,
				'lang'      => array(
					'type' => 'string',
					'enum' => array_values( array_unique( array_merge( array( '' ), $this->langs ) ) ),
				),
				'service'   => array(
					'type' => 'string',
					'enum' => array_values( array_unique( array_merge( array( '' ), $this->services ) ) ),
				),
				'location'  => array(
					'type' => 'string',
					'enum' => array_values( array_unique( array_merge( array( '' ), $this->locations ) ) ),
				),
				'date'      => $str,
				'time'      => $str,
				'hours'     => array(
					'type' => 'string',
					'enum' => array_values( array_unique( array_merge( array( '' ), $this->durations ) ) ),
				),
				'summary'   => $str,
				'task'      => $str,
			),
			'required'             => array( 'name', 'instagram', 'email', 'phone', 'lang', 'service', 'location', 'date', 'time', 'hours', 'summary', 'task' ),
			'additionalProperties' => false,
		);
	}

	/** How hard the model thinks. */
	public function effort(): string {
		return 'low';
	}

	/**
	 * The answer, checked and cleaned.
	 *
	 * @param array<string, mixed> $answer The decoded JSON answer.
	 * @return array<string, mixed>
	 * @throws AiError When the answer cannot be used.
	 */
	public function read( array $answer ): array {
		$s   = static fn ( string $k ): string => trim( (string) ( $answer[ $k ] ?? '' ) );
		$one = static fn ( string $v, array $allowed ): string => in_array( $v, $allowed, true ) ? $v : '';
		$out = array(
			'name'      => $s( 'name' ),
			'instagram' => ltrim( $s( 'instagram' ), '@' ),
			'email'     => $s( 'email' ),
			'phone'     => $s( 'phone' ),
			'lang'      => $one( $s( 'lang' ), $this->langs ),
			'service'   => $one( $s( 'service' ), $this->services ),
			'location'  => $one( $s( 'location' ), $this->locations ),
			'date'      => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $s( 'date' ) ) ? $s( 'date' ) : '',
			'time'      => preg_match( '/^\d{2}:\d{2}$/', $s( 'time' ) ) ? $s( 'time' ) : '',
			'hours'     => $one( $s( 'hours' ), $this->durations ),
			'summary'   => $s( 'summary' ),
			'task'      => $s( 'task' ),
		);
		return $out;
	}
}
