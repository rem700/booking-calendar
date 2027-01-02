<?php
/**
 * Summary for the morning.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Crm;

use DateTime;
use Shootbook\Booking\BookingRepository;
use Shootbook\Catalog\Catalog;
use Shootbook\Core\Mail\Outbox;
use Shootbook\Core\Settings;
use Shootbook\Crm\StageLabels;
use Shootbook\WordPress\SiteProfile;
use Shootbook\WordPress\TableClientRepository;

/**
 * What needs attention today: sent by e-mail and given by the REST address.
 */
final class Digest {

	/**
	 * Sets up the service.
	 *
	 * @param Settings          $settings The settings.
	 * @param SiteProfile       $site     Name, addresses and languages of the site.
	 * @param Catalog           $catalog  Services, locations, packages and options.
	 * @param BookingRepository $bookings The requests.
	 * @param Outbox            $outbox   E-mails of the plugin.
	 * @param StageLabels       $stages   Names of the stages.
	 */
	public function __construct(
		private readonly Settings $settings,
		private readonly SiteProfile $site,
		private readonly Catalog $catalog,
		private readonly BookingRepository $bookings,
		private readonly Outbox $outbox,
		private readonly StageLabels $stages
	) {
	}

	/**
	 * What needs attention.
	 *
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	public function data(): array {
		global $wpdb;
		$tz        = wp_timezone();
		$now       = time();
		$today     = new DateTime( 'today', $tz );
		$tom       = ( clone $today )->modify( '+2 days' );
		$sum       = function ( int $id ): array {
			$b   = $this->bookings->get( (int) $id );
			$cid = (int) get_post_meta( $id, '_bkb_client', true );
			return array(
				'id'      => (int) $id,
				'client'  => $cid,
				'name'    => $b['name'],
				'service' => $b['service'] ? $this->catalog->service_label( $b['service'], $this->site->admin_language() ) : '',
				'when'    => wp_date( 'j.m H:i', (int) $b['start'], wp_timezone() ),
				'url'     => admin_url( 'post.php?post=' . $id . '&action=edit' ),
			);
		};
		$q         = static function ( array $args ): array {
			return array_map(
				static fn ( $id ): int => is_object( $id ) ? $id->ID : $id,
				get_posts(
					array_merge(
						array(
							'post_type'      => 'bk_booking',
							'post_status'    => 'any',
							'posts_per_page' => 50,
							'fields'         => 'ids',
							'lang'           => '',
						),
						$args
					)
				)
			);
		};
		$new       = $q(
			array(
				'date_query' => array(
					array(
						'after'  => gmdate( 'Y-m-d H:i:s', $now - DAY_IN_SECONDS ),
						'column' => 'post_date_gmt',
					),
				),
			)
		);
		$wait      = $q(
			array(
				'date_query' => array(
					array(
						'before' => gmdate( 'Y-m-d H:i:s', $now - DAY_IN_SECONDS ),
						'column' => 'post_date_gmt',
					),
				),
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => '_bkb_status',
						'value' => 'pending',
					),
				),
			)
		);
		$soon      = $q(
			array(
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
			'key'   => '_bkb_status',
			'value' => 'confirmed',
				),
					array(
				'key'     => '_bkb_start',
				'value'   => array( $today->getTimestamp(), $tom->getTimestamp() ),
				'compare' => 'BETWEEN',
				'type'    => 'NUMERIC',
				),
				),
				'meta_key'   => '_bkb_start', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'orderby'    => 'meta_value_num',
				'order'      => 'ASC',
			)
		);
		$end_today = gmdate( 'Y-m-d H:i:s', ( clone $today )->modify( '+1 day' )->getTimestamp() );
		$tasks     = $wpdb->get_results( $wpdb->prepare( 'SELECT e.*, c.name FROM ' . TableClientRepository::table( 'events' ) . ' e LEFT JOIN ' . TableClientRepository::table( 'clients' ) . " c ON c.id = e.client_id WHERE e.type = 'task' AND e.done = 0 AND e.due IS NOT NULL AND e.due < %s ORDER BY e.due LIMIT 50", $end_today ), ARRAY_A ); // phpcs:ignore WordPress.DB
		$quiet     = $wpdb->get_results( $wpdb->prepare( 'SELECT id, name, stage, last_contact FROM ' . TableClientRepository::table( 'clients' ) . " WHERE stage IN ('new','replied') AND last_contact < %s ORDER BY last_contact LIMIT 30", gmdate( 'Y-m-d H:i:s', $now - 3 * DAY_IN_SECONDS ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
		return array(
			'new'   => array_map( $sum, $new ),
			'wait'  => array_map( $sum, $wait ),
			'soon'  => array_map( $sum, $soon ),
			'tasks' => array_map(
				fn( $t ) => array(
					'client' => (int) $t['client_id'],
					'name'   => (string) $t['name'],
					'task'   => $t['body'],
					'due'    => self::time( $t['due'], 'j.m' ),
					'late'   => strtotime( $t['due'] . ' UTC' ) < $today->getTimestamp(),
				),
				$tasks
			),
			'quiet' => array_map(
				fn( $c ) => array(
					'client' => (int) $c['id'],
					'name'   => $c['name'],
					'stage'  => $this->stages->of( $c['stage'] ),
					'since'  => self::time( $c['last_contact'], 'j.m' ),
				),
				$quiet
			),
		);
	}

	/**
	 * The summary as the text of an e-mail; empty when there is nothing to report.
	 *
	 * @param array<string, mixed> $d What data() gives.
	 */
	public static function text( array $d ): string {
		$out  = array();
		$line = fn( $x ) => '• ' . $x['name'] . ( $x['service'] ? ', ' . $x['service'] : '' ) . ' — ' . $x['when'] . "\n  " . $x['url'];
		if ( $d['new'] ) {
			$out[] = __( 'New requests in the last 24 hours:', 'shootbook' ) . "\n" . implode( "\n", array_map( $line, $d['new'] ) );
		}
		if ( $d['wait'] ) {
			$out[] = __( 'Waiting for an answer for more than a day:', 'shootbook' ) . "\n" . implode( "\n", array_map( $line, $d['wait'] ) );
		}
		if ( $d['soon'] ) {
			$out[] = __( 'Bookings today and tomorrow:', 'shootbook' ) . "\n" . implode( "\n", array_map( $line, $d['soon'] ) );
		}
		if ( $d['tasks'] ) {
			$out[] = __( 'Tasks:', 'shootbook' ) . "\n" . implode(
				"\n",
				array_map( fn( $t ) => '• ' . ( $t['late'] ? __( 'overdue', 'shootbook' ) . ', ' : '' ) . $t['due'] . ': ' . $t['task'] . ( $t['name'] ? ' (' . $t['name'] . ')' : '' ) . "\n  " . self::client_url( $t['client'] ), $d['tasks'] )
			);
		}
		if ( $d['quiet'] ) {
			$out[] = __( 'No contact for a while, a good time to remind them about you:', 'shootbook' ) . "\n" . implode(
				"\n",
				array_map( fn( $c ) => '• ' . $c['name'] . ' — ' . $c['stage'] . ', ' . __( 'last contact', 'shootbook' ) . ' ' . $c['since'] . "\n  " . self::client_url( $c['client'] ), $d['quiet'] )
			);
		}
		return implode( "\n\n", $out );
	}

	/**
	 * Sends the summary once a day after the chosen hour (hourly task bkb_crm_tick).
	 */
	public function send_when_due(): void {
		$cfg = (array) $this->settings->get( 'crm' );
		if ( empty( $cfg['digest'] ) ) {
			return;
		}
		$tz    = wp_timezone();
		$today = wp_date( 'Y-m-d', null, $tz );
		if ( get_option( 'bkb_digest_last' ) === $today || (int) wp_date( 'G', null, $tz ) < (int) $cfg['digest_hour'] ) {
			return;
		}
		update_option( 'bkb_digest_last', $today, false );
		$text = self::text( $this->data() );
		if ( '' === $text ) {
			return; // Nothing to report: no e-mail.
		}
		$this->outbox->send(
			$this->site->notify_emails(),
			/* translators: 1: date, 2: site name */
			sprintf( __( 'Summary %1$s: %2$s', 'shootbook' ), wp_date( 'j.m', null, $tz ), $this->site->name() ),
			$text . "\n\n" . __( 'All clients:', 'shootbook' ) . ' ' . admin_url( 'edit.php?post_type=bk_booking&page=bkb-clients' ) . "\n"
		);
	}

	/**
	 * A UTC datetime from the database, shown in the site time zone.
	 *
	 * @param string|null $utc Y-m-d H:i:s, UTC.
	 * @param string      $fmt Date format.
	 */
	public static function time( ?string $utc, string $fmt = 'j.m.Y H:i' ): string {
		return $utc ? (string) wp_date( $fmt, (int) strtotime( $utc . ' UTC' ), wp_timezone() ) : '';
	}

	/**
	 * The address of a client card.
	 *
	 * @param int $id Client id.
	 */
	public static function client_url( int $id ): string {
		return admin_url( 'edit.php?post_type=bk_booking&page=bkb-clients&client=' . (int) $id );
	}
}
