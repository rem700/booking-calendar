<?php
/**
 * Lists and counts of the CRM for the admin screens.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Booking\BookingRepository;

/**
 * The read side of the CRM tables: the client list with search and stages, open tasks,
 * and the report by source, stage and lost reason.
 */
final class CrmQueries {

	/**
	 * Sets up the service.
	 *
	 * @param BookingRepository $bookings The requests.
	 */
	public function __construct( private readonly BookingRepository $bookings ) {
	}

	/**
	 * The client's latest request that still exists, for the client card.
	 *
	 * @param int $client_id Client id.
	 * @return array<string, mixed>|null
	 */
	public function latest_booking( int $client_id ): ?array {
		global $wpdb;
		$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT booking_id FROM ' . TableClientRepository::table( 'events' ) . " WHERE client_id = %d AND type = 'request' AND booking_id > 0 ORDER BY created DESC, id DESC LIMIT 5", $client_id ) ); // phpcs:ignore WordPress.DB
		foreach ( $ids as $id ) {
			if ( get_post( (int) $id ) && 'trash' !== get_post_status( (int) $id ) ) {
				return $this->bookings->get( (int) $id );
			}
		}
		return null;
	}

	/**
	 * One page of clients, newest contact first, with the number of requests of each.
	 *
	 * @param string $stage  Only this stage, or '' for all.
	 * @param string $search Words in the name, e-mail, Instagram, phone or notes, or ''.
	 * @param int    $page   Page from 1.
	 * @param int    $per    Clients per page.
	 * @return array{total: int, rows: list<array<string, mixed>>}
	 */
	public function clients( string $stage, string $search, int $page, int $per ): array {
		global $wpdb;
		$ct    = TableClientRepository::table( 'clients' );
		$et    = TableClientRepository::table( 'events' );
		$where = '1=1';
		$args  = array();
		if ( '' !== $stage ) {
			$where .= ' AND c.stage = %s';
			$args[] = $stage;
		}
		if ( '' !== $search ) {
			$like   = '%' . $wpdb->esc_like( $search ) . '%';
			$where .= ' AND (c.name LIKE %s OR c.email LIKE %s OR c.instagram LIKE %s OR c.phone LIKE %s OR c.notes LIKE %s)';
			array_push( $args, $like, $like, $like, $like, $like );
		}
		$sql_where = $args ? $wpdb->prepare( $where, $args ) : $where; // phpcs:ignore WordPress.DB
		$total     = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $ct c WHERE $sql_where" ); // phpcs:ignore WordPress.DB
		$rows      = $wpdb->get_results( "SELECT c.*, (SELECT COUNT(*) FROM $et e WHERE e.client_id = c.id AND e.type = 'request') AS requests FROM $ct c WHERE $sql_where ORDER BY c.last_contact DESC LIMIT " . (int) $per . ' OFFSET ' . (int) ( ( $page - 1 ) * $per ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return array(
			'total' => $total,
			'rows'  => array_values( (array) $rows ),
		);
	}

	/**
	 * Clients in each stage, all of them or those in touch since a moment.
	 *
	 * @param string|null $since UTC time like 2026-01-01 00:00:00, or null for all.
	 * @return array<string, int>
	 */
	public function stage_counts( ?string $since = null ): array {
		global $wpdb;
		$ct   = TableClientRepository::table( 'clients' );
		$rows = null === $since
			? $wpdb->get_results( "SELECT stage, COUNT(*) n FROM $ct GROUP BY stage", OBJECT_K ) // phpcs:ignore WordPress.DB
			: $wpdb->get_results( $wpdb->prepare( "SELECT stage, COUNT(*) n FROM $ct WHERE last_contact >= %s GROUP BY stage", $since ), OBJECT_K ); // phpcs:ignore WordPress.DB
		$out  = array();
		foreach ( (array) $rows as $k => $r ) {
			$out[ (string) $k ] = (int) $r->n;
		}
		return $out;
	}

	/**
	 * Tasks not done that are due before a moment or have no due date, with the client's name.
	 *
	 * @param string $until UTC time like 2026-12-04 00:00:00.
	 * @return list<array<string, mixed>>
	 */
	public function open_tasks( string $until ): array {
		global $wpdb;
		$ct = TableClientRepository::table( 'clients' );
		$et = TableClientRepository::table( 'events' );
		return array_values( (array) $wpdb->get_results( $wpdb->prepare( "SELECT e.*, c.name FROM $et e LEFT JOIN $ct c ON c.id = e.client_id WHERE e.type = 'task' AND e.done = 0 AND (e.due IS NULL OR e.due < %s) ORDER BY e.due IS NULL, e.due LIMIT 30", $until ), ARRAY_A ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Requests by source since a moment: requests, clients and how many were confirmed.
	 *
	 * @param string $since   UTC time.
	 * @param string $unknown Name of requests without a source.
	 * @param string $confirm Words of the "request confirmed" history entry in the admin language.
	 * @return list<array{src: string, requests: int, confirmed: int, clients: int}>
	 */
	public function sources( string $since, string $unknown, string $confirm ): array {
		global $wpdb;
		$et = TableClientRepository::table( 'events' );
		// phpcs:disable WordPress.DB -- table names are the plugin's own.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT IF(r.source = '', %s, r.source) AS src, COUNT(*) AS requests,
					SUM(EXISTS(SELECT 1 FROM $et s WHERE s.booking_id = r.booking_id AND s.booking_id > 0 AND s.type = 'status' AND (s.body LIKE %s OR s.body LIKE %s OR s.body LIKE %s)) OR EXISTS(SELECT 1 FROM {$wpdb->postmeta} pm WHERE pm.post_id = r.booking_id AND r.booking_id > 0 AND pm.meta_key = '_bkb_status' AND pm.meta_value = 'confirmed')) AS confirmed,
					COUNT(DISTINCT r.client_id) AS clients
				FROM $et r WHERE r.type = 'request' AND r.created >= %s GROUP BY src ORDER BY requests DESC",
				$unknown,
				'%подтвержд%', // Written by versions before the translation.
				'%Request confirmed%',
				'%' . $wpdb->esc_like( $confirm ) . '%',
				$since
			),
			ARRAY_A
		);
		// phpcs:enable
		$out = array();
		foreach ( (array) $rows as $r ) {
			$out[] = array(
				'src'       => (string) $r['src'],
				'requests'  => (int) $r['requests'],
				'confirmed' => (int) $r['confirmed'],
				'clients'   => (int) $r['clients'],
			);
		}
		return $out;
	}

	/**
	 * Why clients were lost, since a moment.
	 *
	 * @param string $since     UTC time.
	 * @param string $no_reason Name of a loss without a reason.
	 * @return list<array{r: string, n: int}>
	 */
	public function lost_reasons( string $since, string $no_reason ): array {
		global $wpdb;
		$ct   = TableClientRepository::table( 'clients' );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT IF(lost_reason = '', %s, lost_reason) r, COUNT(*) n FROM $ct WHERE stage = 'lost' AND last_contact >= %s GROUP BY r ORDER BY n DESC", $no_reason, $since ), ARRAY_A ); // phpcs:ignore WordPress.DB
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$out[] = array(
				'r' => (string) $r['r'],
				'n' => (int) $r['n'],
			);
		}
		return $out;
	}
}
