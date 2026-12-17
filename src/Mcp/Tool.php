<?php
/**
 * A tool that Claude can call through the connector.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Mcp;

/**
 * One MCP tool: its name, what it does, its input and the call.
 */
interface Tool {

	/** The name Claude calls it by, like find_clients. */
	public function name(): string;

	/** A short title for people. */
	public function title(): string;

	/** What the tool does and when to use it, for the model. */
	public function description(): string;

	/**
	 * The JSON schema of the arguments.
	 *
	 * @return array<string, mixed>
	 */
	public function input_schema(): array;

	/** Whether the tool only reads. A tool that changes something is listed only when changes are allowed. */
	public function read_only(): bool;

	/**
	 * Runs the tool.
	 *
	 * @param array<string, mixed> $args The arguments, as Claude sent them.
	 * @throws ToolError When the arguments cannot be used.
	 */
	public function call( array $args ): ToolResult;
}
