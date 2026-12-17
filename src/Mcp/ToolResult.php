<?php
/**
 * What a tool gives back.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Mcp;

/**
 * The text of a tool's answer, with the same data as JSON when there is any.
 */
final class ToolResult {

	/**
	 * A result.
	 *
	 * @param string                    $text       The answer as text.
	 * @param array<string, mixed>|null $structured The same answer as data, or null.
	 * @param bool                      $error      Whether the call failed.
	 */
	public function __construct(
		public readonly string $text,
		public readonly ?array $structured = null,
		public readonly bool $error = false
	) {
	}

	/**
	 * The result as MCP sends it.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		$out = array(
			'content' => array(
				array(
					'type' => 'text',
					'text' => $this->text,
				),
			),
			'isError' => $this->error,
		);
		if ( null !== $this->structured ) {
			$out['structuredContent'] = $this->structured;
		}
		return $out;
	}
}
