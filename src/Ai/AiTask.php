<?php
/**
 * One thing the assistant is asked to do.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Ai;

/**
 * A task: what the model is told, about what, and how its answer is read.
 */
interface AiTask {

	/** A short name for the journal, like reply or summary. */
	public function feature(): string;

	/** The instructions; the same for every call of this task. */
	public function instructions(): string;

	/** What the studio is: services, prices, halls. Kept in the cache between calls. */
	public function studio(): string;

	/** This call's question and data. */
	public function prompt(): string;

	/**
	 * The JSON schema of the answer.
	 *
	 * @return array<string, mixed>
	 */
	public function schema(): array;

	/** How hard the model thinks: low or medium. */
	public function effort(): string;

	/**
	 * The answer, checked and cleaned.
	 *
	 * @param array<string, mixed> $answer The decoded JSON answer.
	 * @return array<string, mixed>
	 */
	public function read( array $answer ): array;
}
