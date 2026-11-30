<?php
/**
 * The plugin's recurring tasks.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core\Tasks;

use Shootbook\Core\Clock;

/**
 * Makes sure a task is scheduled while it is needed and stopped when it is not.
 */
final class RecurringTasks {

	/**
	 * Scheduled tasks of the plugin: removing old requests, reminders, the morning summary,
	 * Instagram and Google Calendar.
	 */
	public const HOOKS = array( 'bkb_cleanup', 'bkb_remind', 'bkb_crm_tick', 'bkb_ig_hourly', 'bkb_ig_daily', 'bkb_gcal_hourly' );

	/**
	 * The tasks.
	 *
	 * @param TaskScheduler $scheduler Where the times are kept.
	 * @param Clock         $clock     Current time.
	 */
	public function __construct( private readonly TaskScheduler $scheduler, private readonly Clock $clock ) {
	}

	/**
	 * Schedules the task when it is needed and not scheduled yet, and stops it when it is not needed.
	 *
	 * @param string $hook       The task's action.
	 * @param string $recurrence hourly, twicedaily, daily or weekly.
	 * @param int    $delay      Seconds from now to the first run.
	 * @param bool   $needed     Whether the task should run.
	 */
	public function keep( string $hook, string $recurrence, int $delay, bool $needed = true ): void {
		$next = $this->scheduler->next( $hook );
		if ( $needed && null === $next ) {
			$this->scheduler->schedule( $hook, $recurrence, $this->clock->now() + $delay );
		} elseif ( ! $needed && null !== $next ) {
			$this->scheduler->clear( $hook );
		}
	}

	/** Stops all the plugin's tasks (deactivation); they are set up again on the next page load. */
	public function stop_all(): void {
		foreach ( self::HOOKS as $hook ) {
			$this->scheduler->clear( $hook );
		}
	}
}
