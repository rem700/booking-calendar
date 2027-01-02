<?php
/**
 * Regular work with the requests.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Booking;

use Shootbook\Core\Settings;
use Shootbook\Core\Tasks\RecurringTasks;

/**
 * Removes old requests and reminds clients the day before a confirmed booking.
 */
final class BookingTasks {

	/**
	 * Sets up the service.
	 *
	 * @param Settings       $settings The settings.
	 * @param BookingMails   $mails    E-mails about requests.
	 * @param RecurringTasks $tasks    Recurring tasks.
	 */
	public function __construct(
		private readonly Settings $settings,
		private readonly BookingMails $mails,
		private readonly RecurringTasks $tasks
	) {
	}

	/**
	 * Keeps the tasks scheduled.
	 */
	public function schedule(): void {
		$this->tasks->keep( 'bkb_cleanup', 'daily', HOUR_IN_SECONDS );
		$this->tasks->keep( 'bkb_remind', 'hourly', 300 );
	}

	/**
	 * Removes requests older than the settings allow (daily task bkb_cleanup).
	 */
	public function remove_old(): void {
		$ids = get_posts(
			array(
				'post_type'      => 'bk_booking',
				'post_status'    => 'any',
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => '_bkb_end',
						'value'   => time() - DAY_IN_SECONDS * (int) $this->settings->get( 'retention_days' ),
						'compare' => '<',
						'type'    => 'NUMERIC',
					),
				),
			)
		);
		foreach ( $ids as $id ) {
			wp_delete_post( $id, true );
		}
	}

	/**
	 * Writes to the clients of tomorrow (hourly task bkb_remind).
	 */
	public function remind(): void {
		if ( ! $this->settings->get( 'reminder' ) ) {
			return;
		}
		$ids = get_posts(
			array(
				'post_type'      => 'bk_booking',
				'post_status'    => 'any',
				'posts_per_page' => 50,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
			'key'   => '_bkb_status',
			'value' => 'confirmed',
				),
					array(
				'key'     => '_bkb_start',
				'value'   => array( time() + 12 * HOUR_IN_SECONDS, time() + 30 * HOUR_IN_SECONDS ),
				'compare' => 'BETWEEN',
				'type'    => 'NUMERIC',
				),
					array(
				'key'     => '_bkb_reminded',
				'compare' => 'NOT EXISTS',
				),
				),
			)
		);
		foreach ( $ids as $id ) {
			update_post_meta( $id, '_bkb_reminded', time() );
			$this->mails->to_client( $id, 'reminder' );
		}
	}
}
