<?php
/**
 * A tool call that cannot be done.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Mcp;

use RuntimeException;

/**
 * Thrown by a tool when its arguments are wrong. The message goes back to Claude.
 */
final class ToolError extends RuntimeException {
}
