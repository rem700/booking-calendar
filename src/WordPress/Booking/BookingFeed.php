<?php
/**
 * Calendar feed of the bookings.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Booking;

use Shootbook\Booking\BookingRepository;
use Shootbook\Core\Api\ApiRequest;
use Shootbook\Core\Api\ApiResponse;
use Shootbook\WordPress\SiteProfile;

/**
 * A private address with the confirmed bookings for any calendar app.
 */
final class BookingFeed {

	/**
	 * Sets up the service.
	 *
	 * @param BookingIcs        $ics      Bookings as iCal events.
	 * @param BookingSummary    $summary  Bookings as text.
	 * @param SiteProfile       $site     Name, addresses and languages of the site.
	 * @param BookingRepository $bookings The requests.
	 */
	public function __construct(
		private readonly BookingIcs $ics,
		private readonly BookingSummary $summary,
		private readonly SiteProfile $site,
		private readonly BookingRepository $bookings
	) {
	}

	/**
	 * The secret part of the feed address; made on first use, a new one makes the old address stop working.
	 *
	 * @param bool $renew Make a new one.
	 */
	public static function key( bool $renew = false ): string {
		$k = (string) get_option( 'bkb_feed_key', '' );
		if ( '' === $k || $renew ) {
			$k = wp_generate_password( 32, false );
			update_option( 'bkb_feed_key', $k, false );
		}
		return $k;
	}

	/**
	 * The address of the feed.
	 */
	public static function url(): string {
		return add_query_arg( 'key', self::key(), rest_url( 'bk-booking/v1/feed' ) );
	}

	/**
	 * Confirmed bookings from 60 days ago on, as one calendar.
	 */
	public function ics(): string {
		$ids    = get_posts(
			array(
				'post_type'      => 'bk_booking',
				'post_status'    => 'publish',
				'posts_per_page' => 1000, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- the whole calendar of the studio.
				'fields'         => 'ids',
				'lang'           => '',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
			'key'   => '_bkb_status',
			'value' => 'confirmed',
				),
					array(
				'key'     => '_bkb_end',
				'value'   => time() - 60 * DAY_IN_SECONDS,
				'compare' => '>',
				'type'    => 'NUMERIC',
				),
				),
			)
		);
		$events = array();
		foreach ( $ids as $id ) {
			$b        = $this->bookings->get( (int) $id );
			$events[] = $this->ics->event( $b, $this->summary->team_title( $b ), $this->summary->team_text( $b ) );
		}
		return BookingIcs::calendar( $events, 'PUBLISH', $this->site->name() );
	}

	/**
	 * GET /bk-booking/v1/feed?key=…
	 *
	 * @param ApiRequest $r The request.
	 */
	public function handle( ApiRequest $r ): ApiResponse {
		if ( ! hash_equals( self::key(), (string) $r->param( 'key' ) ) ) {
			return ApiResponse::error( 'forbidden', 'forbidden', 403 );
		}
		return ApiResponse::raw(
			$this->ics(),
			'text/calendar; charset=utf-8',
			200,
			array(
				'Cache-Control'       => 'no-store',
				'Content-Disposition' => 'inline; filename="bookings.ics"',
			)
		);
	}
}
