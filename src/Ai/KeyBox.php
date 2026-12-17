<?php
/**
 * Keeps the API key encrypted.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Ai;

/**
 * Encrypts the key with libsodium. The secret comes from the site's configuration file,
 * so a copy of the database alone does not give the key away.
 */
final class KeyBox {

	private const PREFIX = 'sb1:';

	/**
	 * Sets up the box.
	 *
	 * @param string $secret A long secret of the site, like the salts in wp-config.php.
	 */
	public function __construct( private readonly string $secret ) {
	}

	/**
	 * The key, encrypted, as text for the database.
	 *
	 * @param string $plain The API key.
	 */
	public function seal( string $plain ): string {
		if ( '' === $plain ) {
			return '';
		}
		$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		return self::PREFIX . base64_encode( $nonce . sodium_crypto_secretbox( $plain, $nonce, $this->key() ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- stored binary.
	}

	/**
	 * The key again, or '' when the text is empty, damaged or was sealed with another secret.
	 *
	 * @param string $sealed What seal() gave.
	 */
	public function open( string $sealed ): string {
		if ( ! str_starts_with( $sealed, self::PREFIX ) ) {
			return '';
		}
		$raw = base64_decode( substr( $sealed, strlen( self::PREFIX ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- stored binary.
		if ( false === $raw || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
			return '';
		}
		$plain = sodium_crypto_secretbox_open( substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), $this->key() );
		return false === $plain ? '' : $plain;
	}

	/** The encryption key made from the secret. */
	private function key(): string {
		return sodium_crypto_generichash( 'shootbook-ai-key|' . $this->secret, '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES );
	}
}
