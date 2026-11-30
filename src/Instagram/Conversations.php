<?php
/**
 * Conversations read in the hourly check.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Instagram;

/**
 * Reads the messages out of a me/conversations answer.
 */
final class Conversations {

	/**
	 * Messages written since a moment, the oldest first in each conversation.
	 *
	 * @param array<mixed> $answer The answer of me/conversations.
	 * @param int          $since  Unix time; older conversations and messages are left out.
	 * @param string       $own    Instagram id of the studio.
	 * @return list<DirectMessage>
	 */
	public static function messages( array $answer, int $since, string $own ): array {
		$out = array();
		foreach ( (array) ( $answer['data'] ?? array() ) as $conv ) {
			$conv = (array) $conv;
			if ( (int) strtotime( (string) ( $conv['updated_time'] ?? '' ) ) < $since ) {
				continue;
			}
			foreach ( array_reverse( (array) ( $conv['messages']['data'] ?? array() ) ) as $m ) {
				$m = (array) $m;
				$t = (int) strtotime( (string) ( $m['created_time'] ?? '' ) );
				if ( $t < $since ) {
					continue;
				}
				$from     = (string) ( $m['from']['id'] ?? '' );
				$incoming = $from !== $own;
				$other    = $incoming ? $from : (string) ( $m['to']['data'][0]['id'] ?? '' );
				$out[]    = new DirectMessage( (string) ( $m['id'] ?? '' ), $other, $incoming, $m, $t );
			}
		}
		return $out;
	}
}
