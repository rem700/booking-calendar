<?php
/**
 * Scheduled tasks through WP-Cron.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Core\Tasks\TaskScheduler;

/**
 * Keeps the tasks with wp_schedule_event(), so a real cron of the hosting or a cron plugin runs them.
 */
final class WordPressTaskScheduler implements TaskScheduler {

	/**
	 * When the task runs next.
	 *
	 * @param string $hook The task's action.
	 */
	public function next( string $hook ): ?int {
		$next = wp_next_scheduled( $hook );
		return false === $next ? null : (int) $next;
	}

	/**
	 * Schedules the task.
	 *
	 * @param string $hook       The task's action.
	 * @param string $recurrence hourly, twicedaily, daily or weekly.
	 * @param int    $first      Unix time of the first run.
	 */
	public function schedule( string $hook, string $recurrence, int $first ): void {
		wp_schedule_event( $first, $recurrence, $hook );
	}

	/**
	 * Stops the task.
	 *
	 * @param string $hook The task's action.
	 */
	public function clear( string $hook ): void {
		wp_clear_scheduled_hook( $hook );
	}
}
