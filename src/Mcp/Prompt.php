<?php
/**
 * A prompt that the owner picks in the Claude app.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Mcp;

/**
 * One MCP prompt: a ready task, like a draft reply to a request, filled with the studio's data.
 */
interface Prompt {

	/** The name, like draft_reply. */
	public function name(): string;

	/** A short title for people. */
	public function title(): string;

	/** What the prompt does. */
	public function description(): string;

	/**
	 * The arguments: name, description, required.
	 *
	 * @return list<array{name: string, description: string, required: bool}>
	 */
	public function arguments(): array;

	/**
	 * The text that goes to Claude.
	 *
	 * @param array<string, string> $args The arguments.
	 * @throws ToolError When the arguments cannot be used.
	 */
	public function text( array $args ): string;
}
