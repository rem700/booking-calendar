<?php
/**
 * Runs the assistant's tasks.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Ai;

/**
 * Checks the key and the monthly limit, hides contacts, asks Claude, puts contacts back and notes the cost.
 */
final class Assistant {

	/** The longest answer, in tokens, thinking included. */
	public const MAX_OUTPUT = 16000;

	/** With a token limit, fewer tokens than this left for the answer stop the call. */
	public const MIN_OUTPUT = 1500;

	/**
	 * Sets up the assistant.
	 *
	 * @param Claude     $claude   The API.
	 * @param AiSettings $settings Key, model, limit, spending.
	 */
	public function __construct( private readonly Claude $claude, private readonly AiSettings $settings ) {
	}

	/** Whether a key is saved. */
	public function ready(): bool {
		return '' !== $this->settings->key();
	}

	/** Whether this month's limit in dollars or in tokens is used up. */
	public function over_limit(): bool {
		$limit  = $this->settings->monthly_limit();
		$tokens = $this->settings->token_limit();
		return ( $limit > 0 && $this->settings->spent() >= $limit )
			|| ( $tokens > 0 && $tokens - $this->settings->tokens_used() < self::MIN_OUTPUT );
	}

	/**
	 * Runs a task.
	 *
	 * @param AiTask $task   The task.
	 * @param int    $client The client it is about, for the journal; 0 for none.
	 * @return array<string, mixed> The answer of the task.
	 * @throws AiError When there is no key, the limit is reached or Claude did not answer.
	 */
	public function run( AiTask $task, int $client = 0 ): array {
		$key = $this->settings->key();
		if ( '' === $key ) {
			throw new AiError( 'no_key', 'no key' );
		}
		if ( $this->over_limit() ) {
			throw new AiError( 'limit', 'limit' );
		}
		$model  = Models::valid( $this->settings->model() );
		$masker = $this->settings->mask_contacts() ? new Masker() : null;
		$studio = $masker ? $masker->mask( $task->studio() ) : $task->studio();
		$prompt = $masker ? $masker->mask( $task->prompt() ) : $task->prompt();
		$body   = array(
			'model'         => $model,
			'max_tokens'    => self::MAX_OUTPUT,
			'system'        => array(
				array(
					'type' => 'text',
					'text' => $task->instructions(),
				),
				array(
					'type'          => 'text',
					'text'          => $studio,
					'cache_control' => array( 'type' => 'ephemeral' ),
				),
			),
			'messages'      => array(
				array(
					'role'    => 'user',
					'content' => $prompt,
				),
			),
			'output_config' => array(
				'effort' => $task->effort(),
				'format' => array(
					'type'   => 'json_schema',
					'schema' => $task->schema(),
				),
			),
		);
		$entry  = array(
			'feature' => $task->feature(),
			'model'   => $model,
			'input'   => 0,
			'output'  => 0,
			'cost'    => 0.0,
			'client'  => $client,
			'error'   => '',
		);
		try {
			$tokens = $this->settings->token_limit();
			if ( $tokens > 0 ) {
				// A hard limit: count the input first, then let the answer use only what is left.
				// A declined request is not run again on another model, so nothing is spent twice.
				$left  = $tokens - $this->settings->tokens_used();
				$input = $this->claude->count(
					$key,
					array(
						'model'    => $model,
						'system'   => $body['system'],
						'messages' => $body['messages'],
					)
				) + (int) ceil( strlen( (string) json_encode( $task->schema() ) ) / 2 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- the core runs without WordPress too.
				if ( $left - $input < self::MIN_OUTPUT ) {
					throw new AiError( 'limit', 'token limit' );
				}
				$body['max_tokens'] = min( self::MAX_OUTPUT, $left - $input );
			} elseif ( Models::has_fallback( $model ) ) {
				$body['fallbacks'] = 'default';
			}
			$message = $this->claude->send( $key, $body );
			$usage   = (array) ( $message['usage'] ?? array() );
			$used    = Models::valid( (string) ( $message['model'] ?? $model ) );

			$entry['model']  = $used;
			$entry['input']  = (int) ( $usage['input_tokens'] ?? 0 ) + (int) ( $usage['cache_read_input_tokens'] ?? 0 ) + (int) ( $usage['cache_creation_input_tokens'] ?? 0 );
			$entry['output'] = (int) ( $usage['output_tokens'] ?? 0 );
			$entry['cost']   = Models::cost( $used, $usage );

			$json = json_decode( Claude::text( $message ), true );
			if ( ! is_array( $json ) ) {
				throw new AiError( 'answer', 'not JSON' );
			}
			$answer = $task->read( $json );
		} catch ( AiError $e ) {
			$entry['error'] = $e->reason;
			$this->settings->record( $entry );
			throw $e;
		}
		$this->settings->record( $entry );
		$out = $masker ? $masker->unmask_all( $answer ) : $answer;
		return is_array( $out ) ? $out : array();
	}
}
