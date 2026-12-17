<?php
/**
 * Settings and spending of the assistant.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Ai;

/**
 * Where the key, the chosen model, the monthly limit and the spending are kept.
 */
interface AiSettings {

	/** The API key, or ''. */
	public function key(): string;

	/** The model id. */
	public function model(): string;

	/** The most the assistant may spend in a calendar month, in US dollars; 0 for no limit. */
	public function monthly_limit(): float;

	/** The most tokens (input and output together) the assistant may use in a calendar month; 0 for no limit. */
	public function token_limit(): int;

	/** Tokens used this calendar month. */
	public function tokens_used(): int;

	/** Whether e-mail addresses and phone numbers are hidden from the model. */
	public function mask_contacts(): bool;

	/** What the assistant spent this calendar month, in US dollars. */
	public function spent(): float;

	/**
	 * Notes one call: adds its cost to the month and writes it to the journal.
	 *
	 * @param array{feature: string, model: string, input: int, output: int, cost: float, client: int, error: string} $entry The call.
	 */
	public function record( array $entry ): void;
}
