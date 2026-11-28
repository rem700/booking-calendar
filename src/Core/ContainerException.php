<?php
/**
 * Error of the service container.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core;

use RuntimeException;

/**
 * Thrown for an unknown service or a service that depends on itself.
 */
final class ContainerException extends RuntimeException {
}
