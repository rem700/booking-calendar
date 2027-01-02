<?php
/**
 * Bookings to Google.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Google;

use Shootbook\Calendar\Google\GoogleError;
use Shootbook\Calendar\Google\GoogleSync;
use Shootbook\WordPress\MetaEventLinks;
use Shootbook\WordPress\OptionGoogleAccount;
use WP_Error;

/**
 * Every change that matters, whichever screen or add-on made it, is collected during the page load
 * and sent once at the end. What Google did not take is tried again every hour.
 */
final class GoogleQueue {

	/**
	 * Bookings changed in this page load.
	 *
	 * @var array<int, true>
	 */
	private array $changed = array();

	/**
	 * Sets up the service.
	 *
	 * @param OptionGoogleAccount $account The Google account of the site.
	 * @param GoogleSync          $sync    Sends one booking.
	 * @param GoogleClient        $google  Calls to Google.
	 */
	public function __construct(
		private readonly OptionGoogleAccount $account,
		private readonly GoogleSync $sync,
		private readonly GoogleClient $google
	) {
	}

	/**
	 * Puts one booking into Google as it is now: adds, changes or removes its event.
	 *
	 * @param int $id Booking ID.
	 * @return true|WP_Error
	 */
	public function push( int $id ): bool|WP_Error {
		try {
			$this->sync->push( (int) $id );
		} catch ( GoogleError $e ) {
			return new WP_Error( $e->error_code, $e->getMessage() );
		}
		return true;
	}

	/**
	 * Mark every booking that should be in Google, or still has an event there, to be sent again.
	 */
	public static function mark_all(): int {
		$ids = get_posts(
			array(
				'post_type'      => 'bk_booking',
				'post_status'    => 'any',
				'posts_per_page' => 1000, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- IDs only, bookings that Google should have.
				'fields'         => 'ids',
				'lang'           => '',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'OR',
					array(
			'key'     => '_bkb_gcal_id',
			'compare' => 'EXISTS',
				),
					array(
						array(
				'key'     => '_bkb_status',
				'value'   => array( 'pending', 'confirmed' ),
				'compare' => 'IN',
					),
						array(
					'key'     => '_bkb_end',
					'value'   => time(),
					'compare' => '>',
					'type'    => 'NUMERIC',
					),
					),
				),
			)
		);
		foreach ( $ids as $id ) {
			update_post_meta( $id, '_bkb_gcal_dirty', time() );
		}
		return count( $ids );
	}

	/**
	 * Bookings waiting to be sent: IDs.
	 *
	 * @param int $limit How many at most.
	 * @return list<int>
	 */
	public static function waiting( int $limit = 50 ): array {
		return array_values(
			get_posts(
				array(
					'post_type'      => 'bk_booking',
					'post_status'    => 'any',
					'posts_per_page' => $limit,
					'fields'         => 'ids',
					'lang'           => '',
					'meta_key'       => '_bkb_gcal_dirty', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'orderby'            => 'meta_value_num',
				'order'              => 'ASC',
				)
			)
		);
	}

	/**
	 * Send what is waiting; stops at the first network error so a broken connection is not hammered.
	 *
	 * @param int $limit How many at most.
	 */
	public function send_waiting( int $limit = 50 ): int {
		if ( ! $this->account->connected() ) {
			return 0;
		}
		return $this->sync->push_all( self::waiting( $limit ) );
	}

	/**
	 * Sends the booking at the end of the page load.
	 *
	 * @param int $id Booking ID.
	 */
	public function add( int $id ): void {
		if ( ! $this->account->connected() || 'bk_booking' !== get_post_type( $id ) ) {
			return;
		}
		$this->changed[ $id ] = true;
		if ( ! has_action( 'shutdown', 'bkb_gcal_flush_queue' ) ) {
			add_action( 'shutdown', 'bkb_gcal_flush_queue', 5 );
		}
	}

	/**
	 * Sends the changes of this page load.
	 */
	public function flush(): void {
		$ids           = array_keys( $this->changed );
		$this->changed = array();
		foreach ( $ids as $id ) {
			$this->push( $id );
		}
	}

	/**
	 * Notices a new status, time, location, service or name of a request.
	 *
	 * @param mixed  $mid Id of the meta row.
	 * @param int    $id  Booking ID.
	 * @param string $key Meta key.
	 */
	public function meta_changed( mixed $mid, int $id, string $key ): void {
		if ( in_array( $key, array( '_bkb_status', '_bkb_start', '_bkb_end', '_bkb_location', '_bkb_service', '_bkb_name' ), true ) ) {
			$this->add( $id );
		}
	}

	/**
	 * A request deleted for good: its event goes right away, while the request is still there to read.
	 *
	 * @param int $id Booking ID.
	 */
	public function before_delete( int $id ): void {
		if ( 'bk_booking' !== get_post_type( $id ) || '' === (string) get_post_meta( $id, '_bkb_gcal_id', true ) || ! $this->account->connected() ) {
			return;
		}
		MetaEventLinks::remember( (string) get_post_meta( $id, '_bkb_gcal_uid', true ) );
		$cal = (string) get_post_meta( $id, '_bkb_gcal_cal', true );
		$this->google->request( 'DELETE', $this->account->events_path( '' !== $cal ? $cal : null ) . '/' . rawurlencode( (string) get_post_meta( $id, '_bkb_gcal_id', true ) ) );
		unset( $this->changed[ $id ] );
	}
}
