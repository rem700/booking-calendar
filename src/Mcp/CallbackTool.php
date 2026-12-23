<?php
/**
 * A tool made from a function.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Mcp;

use Closure;

/**
 * A tool whose call is a closure: the site's tools are made this way.
 */
final class CallbackTool implements Tool {

	/**
	 * A tool.
	 *
	 * @param string                                    $name        The name.
	 * @param string                                    $title       The title.
	 * @param string                                    $description What it does.
	 * @param array<string, mixed>                      $properties  JSON schema of each argument.
	 * @param list<string>                              $required    Required arguments.
	 * @param bool                                      $read_only   Whether it only reads.
	 * @param Closure(array<string, mixed>): ToolResult $run         The call.
	 */
	public function __construct(
		private readonly string $name,
		private readonly string $title,
		private readonly string $description,
		private readonly array $properties,
		private readonly array $required,
		private readonly bool $read_only,
		private readonly Closure $run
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
	 * The JSON schema of the arguments.
	 *
	 * @return array<string, mixed>
	 */
	public function input_schema(): array {
		$schema = array(
			'type'                 => 'object',
			'properties'           => $this->properties ? $this->properties : new \stdClass(),
			'additionalProperties' => false,
		);
		if ( $this->required ) {
			$schema['required'] = $this->required;
		}
		return $schema;
	}

	/** Whether the tool only reads. A tool that changes something is listed only when changes are allowed. */
	public function read_only(): bool {
		return $this->read_only;
	}

	/**
	 * Runs the tool.
	 *
	 * @param array<string, mixed> $args The arguments, as Claude sent them.
	 * @throws ToolError When the arguments cannot be used.
	 */
	public function call( array $args ): ToolResult {
		foreach ( $this->required as $k ) {
			if ( ! isset( $args[ $k ] ) || '' === $args[ $k ] ) {
				throw new ToolError( 'Missing argument: ' . $k ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- a message for Claude, not HTML.
			}
		}
		return ( $this->run )( $args );
	}
}
