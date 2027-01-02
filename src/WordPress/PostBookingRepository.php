<?php
/**
 * Requests as posts.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Booking\BookingRepository;
use Shootbook\Booking\BookingStatus;
use Shootbook\Catalog\Catalog;
use Shootbook\Crm\VisitSource;

/**
 * Keeps each request as a private bk_booking post with _bkb_* meta fields.
 *
 * Other parts of the plugin (Google Calendar, the calendar feed) follow changes of these
 * fields, so they are written one by one in the same order as before.
 */
final class PostBookingRepository implements BookingRepository {

	public const POST_TYPE = 'bk_booking';

	/**
	 * Meta fields of a request, read by get(). The last ones were saved by version 1.
	 */
	private const FIELDS = array( 'date', 'time', 'service', 'location', 'hours', 'pack', 'opts', 'price', 'name', 'email', 'phone', 'details', 'slang', 'msg', 'ui', 'page', 'form', 'extra', 'flex', 'start', 'end', 'status', 'pkg', 'loc', 'h', 'ph', 'smk', 'vid', 'guests' );

	/**
	 * Sets up the service.
	 *
	 * @param Catalog     $catalog Services, locations, packages and options.
	 * @param SiteProfile $site Name, languages and addresses of the site.
	 */
	public function __construct(
		private readonly Catalog $catalog,
		private readonly SiteProfile $site
	) {
	}

	/**
	 * A request as an array (also reads requests saved by version 1).
	 *
	 * @param int $id Request id.
	 * @return array<string, mixed>
	 */
	public function get( int $id ): array {
		$o = array( 'id' => $id ) + array_combine( self::FIELDS, array_map( static fn ( string $k ) => get_post_meta( $id, '_bkb_' . $k, true ), self::FIELDS ) );
		if ( '' === $o['service'] && '' !== $o['pkg'] ) {
			$o['service']  = $o['pkg'];
			$o['location'] = $o['loc'];
			$o['hours']    = $o['h'];
			$o['details']  = $o['guests'];
			$o['opts']     = array_filter(
				array(
					'ph'  => $o['ph'],
					'smk' => $o['smk'] ? '1' : '0',
					'vid' => $o['vid'] ? '1' : '0',
				),
				static fn ( $v ) => '' !== $v
			);
		}
		$o['opts']  = is_array( $o['opts'] ) ? $o['opts'] : array();
		$o['extra'] = is_array( $o['extra'] ) ? $o['extra'] : array();
		return $o;
	}

	/**
	 * Confirmed requests as busy intervals. A request waiting for an answer does not take the time:
	 * the owner decides which of several requests for the same time to confirm.
	 *
	 * @param int $from Start, Unix time.
	 * @param int $to   End, Unix time.
	 * @return list<array<int|string, mixed>>
	 */
	public function busy_between( int $from, int $to ): array {
		$ids = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'any',
				'posts_per_page' => 500, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- a month of requests.
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => '_bkb_status',
						'value' => BookingStatus::Confirmed->value,
					),
					array(
						'key'     => '_bkb_start',
						'value'   => array( $from - 86400, $to ),
						'compare' => 'BETWEEN',
						'type'    => 'NUMERIC',
					),
				),
				'fields'         => 'ids',
				'lang'           => '',
			)
		);
		$out = array();
		foreach ( $ids as $id ) {
			$id  = (int) $id;
			$loc = (string) get_post_meta( $id, '_bkb_location', true );
			if ( '' === $loc ) {
				$loc = (string) get_post_meta( $id, '_bkb_loc', true ); // Saved by version 1.
			}
			$out[] = array(
				(int) get_post_meta( $id, '_bkb_start', true ),
				(int) get_post_meta( $id, '_bkb_end', true ),
				'loc' => $loc,
			);
		}
		return $out;
	}

	/**
	 * Saves a new request waiting for an answer.
	 *
	 * @param array<string, mixed> $data    The request's fields.
	 * @param int                  $start   Start, Unix time.
	 * @param int                  $end     End with preparation, Unix time.
	 * @param string               $service Service id for the title.
	 */
	public function create( array $data, int $start, int $end, string $service ): ?int {
		$id = wp_insert_post(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => trim( sprintf( '%s %s — %s — %s', $data['date'] ?? '', $data['time'] ?? '', $service ? $this->catalog->service_label( $service, 'en' ) : $this->site->name(), $data['name'] ?? '' ) ),
			),
			true
		);
		if ( is_wp_error( $id ) || ! $id ) {
			return null;
		}
		foreach ( $data as $k => $v ) {
			update_post_meta( $id, '_bkb_' . $k, $v );
		}
		update_post_meta( $id, '_bkb_start', $start );
		update_post_meta( $id, '_bkb_end', $end );
		update_post_meta( $id, '_bkb_status', BookingStatus::Pending->value );
		return $id;
	}

	/**
	 * Sets the status.
	 *
	 * @param int           $id     Request id.
	 * @param BookingStatus $status New status.
	 */
	public function set_status( int $id, BookingStatus $status ): void {
		update_post_meta( $id, '_bkb_status', $status->value );
	}

	/**
	 * Gives the request another time; the date and time at the start of the title follow.
	 *
	 * @param int    $id    Request id.
	 * @param string $date  New date, Y-m-d.
	 * @param string $time  New start, H:i.
	 * @param int    $start New start, Unix time.
	 * @param int    $end   New end, Unix time.
	 */
	public function reschedule( int $id, string $date, string $time, int $start, int $end ): void {
		$was = (string) get_post_meta( $id, '_bkb_date', true ) . ' ' . (string) get_post_meta( $id, '_bkb_time', true );
		update_post_meta( $id, '_bkb_date', $date );
		update_post_meta( $id, '_bkb_time', $time );
		delete_post_meta( $id, '_bkb_flex' ); // The time is set now.
		update_post_meta( $id, '_bkb_end', $end );
		update_post_meta( $id, '_bkb_start', $start );
		delete_post_meta( $id, '_bkb_reminded' );
		$title = (string) get_the_title( $id );
		if ( '' !== trim( $was ) && str_starts_with( $title, $was ) ) {
			wp_update_post(
				array(
					'ID'         => $id,
					'post_title' => $date . ' ' . $time . substr( $title, strlen( $was ) ),
				)
			);
		}
	}

	/**
	 * The client the request belongs to, or 0.
	 *
	 * @param int $id Request id.
	 */
	public function client( int $id ): int {
		return (int) get_post_meta( $id, '_bkb_client', true );
	}

	/**
	 * Links the request to a client.
	 *
	 * @param int $id        Request id.
	 * @param int $client_id Client id.
	 */
	public function set_client( int $id, int $client_id ): void {
		update_post_meta( $id, '_bkb_client', $client_id );
	}

	/**
	 * Where the visitor came from, cleaned.
	 *
	 * @param int $id Request id.
	 * @return array<string, string>
	 */
	public function source( int $id ): array {
		return VisitSource::clean( (string) get_post_meta( $id, '_bkb_src', true ), 'sanitize_text_field' );
	}

	/**
	 * When the request was made, UTC, or null.
	 *
	 * @param int $id Request id.
	 */
	public function created( int $id ): ?string {
		$post = get_post( $id );
		return $post ? (string) $post->post_date_gmt : null;
	}
}
