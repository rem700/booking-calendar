<?php
/**
 * One message in Instagram Direct.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Instagram;

/**
 * A message between the studio and one person, as Instagram gave it.
 */
final class DirectMessage {

	/**
	 * Makes the message.
	 *
	 * @param string               $mid      Instagram message id.
	 * @param string               $person   The other person (not the studio).
	 * @param bool                 $incoming From the client (true) or from the studio (false).
	 * @param array<string, mixed> $raw      The message as Instagram gave it.
	 * @param int                  $time     Unix time of the message.
	 */
	public function __construct(
		public readonly string $mid,
		public readonly string $person,
		public readonly bool $incoming,
		public readonly array $raw,
		public readonly int $time
	) {
	}
}
