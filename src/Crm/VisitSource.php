<?php
/**
 * Where a visitor came from.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Crm;

/**
 * The first visit the browser remembered: s utm_source, m utm_medium, c utm_campaign,
 * r referring host, l landing path, g Google Ads click, f Facebook click.
 */
final class VisitSource {

	public const KEYS = array( 's', 'm', 'c', 'r', 'l', 'g', 'f' );

	/**
	 * Referring sites by a part of the host name.
	 */
	private const SITES = array(
		'instagram'   => 'Instagram',
		'facebook'    => 'Facebook',
		'fb.'         => 'Facebook',
		'google.'     => 'Google',
		'bing.'       => 'Bing',
		'yandex.'     => 'Yandex',
		'duckduckgo'  => 'DuckDuckGo',
		'tiktok'      => 'TikTok',
		'youtube'     => 'YouTube',
		't.me'        => 'Telegram',
		'telegram'    => 'Telegram',
		'chatgpt'     => 'ChatGPT',
		'openai'      => 'ChatGPT',
		'perplexity'  => 'Perplexity',
		'claude.ai'   => 'Claude',
		'tripadvisor' => 'Tripadvisor',
	);

	/**
	 * The record's known fields, each cut to 150 characters by $clean.
	 *
	 * @param string   $json  The record as the browser sent it.
	 * @param callable $clean Makes a value safe: fn( string ): string.
	 * @phpstan-param callable(string): string $clean
	 * @return array<string, string>
	 */
	public static function clean( string $json, callable $clean ): array {
		$j = json_decode( $json, true );
		if ( ! is_array( $j ) ) {
			return array();
		}
		$out = array();
		foreach ( self::KEYS as $k ) {
			if ( isset( $j[ $k ] ) && is_scalar( $j[ $k ] ) && '' !== (string) $j[ $k ] ) {
				$out[ $k ] = mb_substr( $clean( (string) $j[ $k ] ), 0, 150 );
			}
		}
		return $out;
	}

	/**
	 * A short name for the source, like "Instagram", "Google" or "newsletter / email",
	 * or null for a direct visit.
	 *
	 * @param array<string, mixed> $src A cleaned record.
	 */
	public static function label( array $src ): ?string {
		if ( ! empty( $src['s'] ) ) {
			return $src['s'] . ( ! empty( $src['m'] ) ? ' / ' . $src['m'] : '' );
		}
		if ( ! empty( $src['g'] ) ) {
			return 'Google Ads';
		}
		$host = strtolower( (string) preg_replace( '/^(www|m|l|lm)\./', '', (string) ( $src['r'] ?? '' ) ) );
		if ( '' !== $host ) {
			foreach ( self::SITES as $part => $name ) {
				if ( str_contains( $host, $part ) ) {
					return $name;
				}
			}
			return $host;
		}
		if ( ! empty( $src['f'] ) ) {
			return 'Facebook / Instagram';
		}
		return null;
	}
}
