<?php
/**
 * A prompt made from a function.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Mcp;

use Closure;

/**
 * A prompt whose text is made by a closure.
 */
final class CallbackPrompt implements Prompt {

	/**
	 * A prompt.
	 *
	 * @param string                                                         $name        The name.
	 * @param string                                                         $title       The title.
	 * @param string                                                         $description What it does.
	 * @param list<array{name: string, description: string, required: bool}> $arguments   The arguments.
	 * @param Closure(array<string, string>): string                         $text        Makes the text.
	 */
	public function __construct(
		private readonly string $name,
		private readonly string $title,
		private readonly string $description,
		private readonly array $arguments,
		private readonly Closure $text
	) {
	}

	/** The name, like draft_reply. */
	public function name(): string {
		return $this->name;
	}

	/** A short title for people. */
	public function title(): string {
		return $this->title;
	}

	/** What the prompt does. */
	public function description(): string {
		return $this->description;
	}

	/**
	 * The arguments: name, description, required.
	 *
	 * @return list<array{name: string, description: string, required: bool}>
	 */
	public function arguments(): array {
		return $this->arguments;
	}

	/**
	 * The text that goes to Claude.
	 *
	 * @param array<string, string> $args The arguments.
	 * @throws ToolError When the arguments cannot be used.
	 */
	public function text( array $args ): string {
		return ( $this->text )( $args );
	}
}
