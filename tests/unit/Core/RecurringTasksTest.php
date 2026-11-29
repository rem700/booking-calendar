<?php
/**
 * Tests of the recurring tasks.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Tests\Core;

use PHPUnit\Framework\TestCase;
use Shootbook\Core\Tasks\RecurringTasks;
use Shootbook\Core\Tasks\TaskScheduler;
use Shootbook\Tests\Fakes\FixedClock;

/**
 * A task is scheduled once while it is needed and stopped when it is not.
 */
final class RecurringTasksTest extends TestCase {

	/**
	 * Tasks kept in memory: hook => [recurrence, next run].
	 *
	 * @var array<string, array{0: string, 1: int}>
	 */
	public array $tasks = array();

	private function tasks(): RecurringTasks {
		$self = $this;
		return new RecurringTasks(
			new class( $self ) implements TaskScheduler {
				public function __construct( private RecurringTasksTest $t ) {
				}
				public function next( string $hook ): ?int {
					return $this->t->tasks[ $hook ][1] ?? null;
				}
				public function schedule( string $hook, string $recurrence, int $first ): void {
					$this->t->tasks[ $hook ] = array( $recurrence, $first );
				}
				public function clear( string $hook ): void {
					unset( $this->t->tasks[ $hook ] );
				}
			},
			new FixedClock( 1000 )
		);
	}

	public function test_schedules_once_from_now(): void {
		$t = $this->tasks();
		$t->keep( 'bkb_remind', 'hourly', 300 );
		$this->assertSame( array( 'bkb_remind' => array( 'hourly', 1300 ) ), $this->tasks );
		$this->tasks['bkb_remind'][1] = 5000;
		$t->keep( 'bkb_remind', 'hourly', 300 );
		$this->assertSame( 5000, $this->tasks['bkb_remind'][1] );
	}

	public function test_stops_a_task_that_is_not_needed(): void {
		$t = $this->tasks();
		$t->keep( 'bkb_gcal_hourly', 'hourly', 600, false );
		$this->assertArrayNotHasKey( 'bkb_gcal_hourly', $this->tasks );
		$t->keep( 'bkb_gcal_hourly', 'hourly', 600 );
		$this->assertArrayHasKey( 'bkb_gcal_hourly', $this->tasks );
		$t->keep( 'bkb_gcal_hourly', 'hourly', 600, false );
		$this->assertArrayNotHasKey( 'bkb_gcal_hourly', $this->tasks );
	}

	public function test_stop_all_clears_the_plugins_tasks_only(): void {
		$t = $this->tasks();
		foreach ( RecurringTasks::HOOKS as $hook ) {
			$t->keep( $hook, 'daily', 60 );
		}
		$this->tasks['other_plugin'] = array( 'daily', 1 );
		$t->stop_all();
		$this->assertSame( array( 'other_plugin' => array( 'daily', 1 ) ), $this->tasks );
	}
}
