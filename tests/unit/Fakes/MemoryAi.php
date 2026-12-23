<?php
/**
 * Assistant settings in memory, for tests.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Fakes;

use Shootbook\Ai\AiSettings;
/**
 * Settings in memory.
 */
final class MemoryAi implements AiSettings {

	/**
	 * Calls noted.
	 *
	 * @var list<array<string, mixed>>
	 */
	public array $journal = array();

	public int $tokens = 0;

	public int $used = 0;

	public function __construct( public string $key = 'sk-test', public float $limit = 0, public float $spent = 0, public bool $mask = true, public string $model = 'claude-opus-5-5' ) {
	}

	public function token_limit(): int {
		return $this->tokens;
	}

	public function tokens_used(): int {
		return $this->used;
	}

	public function key(): string {
		return $this->key;
	}

	public function model(): string {
		return $this->model;
	}

	public function monthly_limit(): float {
		return $this->limit;
	}

	public function mask_contacts(): bool {
		return $this->mask;
	}

	public function spent(): float {
		return $this->spent;
	}

	public function record( array $entry ): void {
		$this->journal[] = $entry;
		$this->spent    += $entry['cost'];
		$this->used     += $entry['input'] + $entry['output'];
	}
}
