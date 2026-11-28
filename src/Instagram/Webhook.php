<?php
/**
 * What Instagram sends to the webhook.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Instagram;

/**
 * Checks the signature of a webhook call and reads the messages in it.
 */
final class Webhook {

	/**
	 * Whether the body was signed with the app secret.
	 *
	 * @param string $raw       Body of the request.
	 * @param string $secret    App secret.
	 * @param string $signature The X-Hub-Signature-256 header.
	 */
	public static function signed( string $raw, string $secret, string $signature ): bool {
		return '' !== $secret && hash_equals( 'sha256=' . hash_hmac( 'sha256', $raw, $secret ), $signature );
	}

	/**
	 * The messages of a webhook call. Deleted messages and other events are left out.
	 *
	 * @param array<mixed> $payload The decoded body.
	 * @param string       $own     Instagram id of the studio.
	 * @return list<DirectMessage>
	 */
	public static function messages( array $payload, string $own ): array {
		$out = array();
		foreach ( (array) ( $payload['entry'] ?? array() ) as $entry ) {
			foreach ( (array) ( ( (array) $entry )['messaging'] ?? array() ) as $m ) {
				$m   = (array) $m;
				$msg = $m['message'] ?? null;
				if ( ! is_array( $msg ) || ! empty( $msg['is_deleted'] ) || empty( $msg['mid'] ) ) {
					continue;
				}
				$from     = (string) ( $m['sender']['id'] ?? '' );
				$to       = (string) ( $m['recipient']['id'] ?? '' );
				$incoming = empty( $msg['is_echo'] ) && $from !== $own;
				$out[]    = new DirectMessage( (string) $msg['mid'], $incoming ? $from : $to, $incoming, $msg, (int) floor( ( $m['timestamp'] ?? 0 ) / 1000 ) );
			}
		}
		return $out;
	}
}
