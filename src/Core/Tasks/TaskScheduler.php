<?php
/**
 * Scheduled tasks.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core\Tasks;

/**
 * Keeps the times of the plugin's recurring tasks. When a task is due, the action with its name
 * runs (do_action( $hook )).
 */
interface TaskScheduler {

	/**
	 * When the task runs next, or null when it is not scheduled.
	 *
	 * @param string $hook The task's action.
	 */
	public function next( string $hook ): ?int;

	/**
	 * Schedules the task.
	 *
	 * @param string $hook       The task's action.
	 * @param string $recurrence hourly, twicedaily, daily or weekly.
	 * @param int    $first      Unix time of the first run.
	 */
	public function schedule( string $hook, string $recurrence, int $first ): void;

	/**
	 * Stops the task.
	 *
	 * @param string $hook The task's action.
	 */
	public function clear( string $hook ): void;
}
