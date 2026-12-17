<?php
/**
 * Claude models the assistant can use, with their prices.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Ai;

/**
 * The models, their names and list prices in US dollars per million tokens
 * (platform.claude.com/docs/en/about-claude/pricing, December 2026).
 */
final class Models {

	public const DEFAULT = 'claude-opus-5-5';

	/**
	 * Model id => name, input price, output price, and whether the API can retry a declined request on another model.
	 *
	 * @var array<string, array{0: string, 1: float, 2: float, 3: bool}>
	 */
	public const LIST = array(
		'claude-opus-5-5'   => array( 'Claude Opus 5.5', 4.0, 20.0, true ),
		'claude-sonnet-5-5' => array( 'Claude Sonnet 5.5', 2.0, 10.0, true ),
		'claude-haiku-5-5'  => array( 'Claude Haiku 5.5', 0.10, 0.50, false ),
	);

	/**
	 * A known model id, or the default one.
	 *
	 * @param string $id Model id.
	 */
	public static function valid( string $id ): string {
		return isset( self::LIST[ $id ] ) ? $id : self::DEFAULT;
	}

	/**
	 * Names for a select.
	 *
	 * @return array<string, string>
	 */
	public static function names(): array {
		return array_map( static fn ( array $m ): string => $m[0], self::LIST );
	}

	/**
	 * Whether the API may run a declined request again on another model.
	 *
	 * @param string $id Model id.
	 */
	public static function has_fallback( string $id ): bool {
		return self::LIST[ self::valid( $id ) ][3];
	}

	/**
	 * What one answer cost, in US dollars, from the usage the API returned. Reading the cache costs
	 * a twentieth of the input price, writing it a quarter more. Haiku 5.5 costs five times more
	 * for prompts over 100 000 tokens.
	 *
	 * @param string               $id    Model that answered.
	 * @param array<string, mixed> $usage The "usage" of the answer.
	 */
	public static function cost( string $id, array $usage ): float {
		$m      = self::LIST[ self::valid( $id ) ];
		$in     = (int) ( $usage['input_tokens'] ?? 0 );
		$read   = (int) ( $usage['cache_read_input_tokens'] ?? 0 );
		$write  = (int) ( $usage['cache_creation_input_tokens'] ?? 0 );
		$out    = (int) ( $usage['output_tokens'] ?? 0 );
		$factor = ( 'claude-haiku-5-5' === $id && $in + $read + $write > 100000 ) ? 5.0 : 1.0;
		$input  = $m[1] * $factor;
		$output = $m[2] * $factor;
		return ( $in * $input + $read * $input * 0.05 + $write * $input * 1.25 + $out * $output ) / 1000000;
	}
}
