<?php
/**
 * A short summary of a client and the next step.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Ai;

/**
 * Reads the card and the history of a client and says what happened, what the client waits for
 * and what to do next. It may suggest a stage and a task; the admin applies them with a button.
 */
final class ClientReview implements AiTask {

	/**
	 * Sets up the task.
	 *
	 * @param string             $studio     The studio, as text.
	 * @param string             $situation  The client card and the history, as text.
	 * @param string             $today      Today, like 2026-12-17 (Thursday).
	 * @param array<int, string> $stages     Stage ids, in order.
	 * @param string             $admin_lang Name of the admin's language.
	 */
	public function __construct(
		private readonly string $studio,
		private readonly string $situation,
		private readonly string $today,
		private readonly array $stages,
		private readonly string $admin_lang
	) {
	}

	/** A short name for the journal. */
	public function feature(): string {
		return 'summary';
	}

	/** The instructions of this task. */
	public function instructions(): string {
		return Instructions::BASE . "\n\n" . <<<'TXT'
Your task: look at this client's card and history and help the admin decide what to do next.
- "summary": two or three sentences about the client and what happened so far.
- "waiting": who waits for whom now and since when, one sentence (for example: the client waits for an answer since Monday).
- "next": the one next step for the admin, one sentence.
- "stage": the stage the client should be in now, if it differs from the current one, else "". Only suggest a stage the history clearly supports.
- "task": a to-do with a due date, if one is needed and there is no such open task yet, else "" for both "task" and "due". "due" is YYYY-MM-DD, not before today.
- Write all text in the admin's language. Use only facts from the data.
TXT;
	}

	/** The studio, as text. */
	public function studio(): string {
		return $this->studio;
	}

	/** The data of this call. */
	public function prompt(): string {
		return 'Today: ' . $this->today . "\nAdmin's language: " . $this->admin_lang . "\n\n" . $this->situation;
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
				'summary' => $str,
				'waiting' => $str,
				'next'    => $str,
				'stage'   => array(
					'type' => 'string',
					'enum' => array_values( array_merge( array( '' ), $this->stages ) ),
				),
				'task'    => $str,
				'due'     => $str,
			),
			'required'             => array( 'summary', 'waiting', 'next', 'stage', 'task', 'due' ),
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
		$s    = static fn ( string $k ): string => trim( (string) ( $answer[ $k ] ?? '' ) );
		$task = $s( 'task' );
		$due  = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $s( 'due' ) ) && $s( 'due' ) >= substr( $this->today, 0, 10 ) ? $s( 'due' ) : '';
		return array(
			'summary' => $s( 'summary' ),
			'waiting' => $s( 'waiting' ),
			'next'    => $s( 'next' ),
			'stage'   => in_array( $s( 'stage' ), $this->stages, true ) ? $s( 'stage' ) : '',
			'task'    => $task,
			'due'     => '' !== $task ? $due : '',
		);
	}
}
