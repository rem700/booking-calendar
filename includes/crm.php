<?php
/**
 * Clients: a small CRM on top of the booking requests.
 *
 * Two tables: clients (one row per e-mail) and events (requests, status changes,
 * notes, tasks). Events keep a text copy of each request, so the history stays
 * after old requests are removed by the retention setting.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BKB_CRM_DB', Shootbook\WordPress\TableClientRepository::DB_VERSION );

function bkb_crm_table( $name ) {
	return Shootbook\WordPress\TableClientRepository::table( (string) $name );
}

/** Pipeline stages, in order. */
function bkb_crm_stages() {
	$texts = bkb_service_of( Shootbook\Crm\CrmTexts::class );
	$out   = array();
	foreach ( Shootbook\Crm\Stage::cases() as $stage ) {
		$out[ $stage->value ] = $texts->stage( $stage );
	}
	return $out;
}

function bkb_crm_stage_label( $s ) {
	$st = bkb_crm_stages();
	return $st[ $s ] ?? $s;
}

/* ---------- tables ---------- */

function bkb_crm_install() {
	Shootbook\WordPress\TableClientRepository::install();
}

add_action(
	'plugins_loaded',
	function () {
		if ( get_option( 'bkb_crm_db' ) !== BKB_CRM_DB ) {
			bkb_crm_install();
		}
	}
);

/* Clients for the requests that came before the CRM: once, in the admin. */
add_action(
	'admin_init',
	function () {
		if ( get_option( 'bkb_crm_backfilled' ) ) {
			return;
		}
		update_option( 'bkb_crm_backfilled', time(), false );
		$ids = get_posts(
			array(
				'post_type'      => 'bk_booking',
				'post_status'    => 'any',
				'posts_per_page' => 1000,
				'orderby'        => 'date',
				'order'          => 'ASC',
				'fields'         => 'ids',
				'lang'           => '',
			)
		);
		foreach ( $ids as $id ) {
			if ( ! get_post_meta( $id, '_bkb_client', true ) ) {
				bkb_crm_from_booking( $id, true );
			}
		}
	}
);

/* ---------- reading and writing ---------- */

function bkb_crm_now() {
	return bkb_service_of( Shootbook\Crm\CrmJournal::class )->now();
}

/** A UTC datetime from the database, shown in the site time zone. */
function bkb_crm_time( $utc, $fmt = 'j.m.Y H:i' ) {
	return $utc ? wp_date( $fmt, strtotime( $utc . ' UTC' ), wp_timezone() ) : '';
}

function bkb_crm_client( $id ) {
	return bkb_service_of( Shootbook\Crm\ClientRepository::class )->find( (int) $id );
}

/** "@name", "name" or an instagram.com link: the bare handle in lower case. */
function bkb_crm_ig_handle( $v ) {
	return Shootbook\Crm\InstagramHandle::normalize( (string) $v );
}

function bkb_crm_client_by_instagram( $handle ) {
	return bkb_service_of( Shootbook\Crm\ClientRepository::class )->find_by_instagram( (string) $handle );
}

function bkb_crm_client_by_email( $email ) {
	return bkb_service_of( Shootbook\Crm\ClientRepository::class )->find_by_email( (string) $email );
}

function bkb_crm_update_client( $id, $data ) {
	bkb_service_of( Shootbook\Crm\ClientRepository::class )->update( (int) $id, (array) $data );
}

function bkb_crm_add_event( $client_id, $type, $body, $extra = array() ) {
	return bkb_service_of( Shootbook\Crm\CrmJournal::class )->add_event( (int) $client_id, (string) $type, (string) $body, (array) $extra );
}

function bkb_crm_events( $client_id ) {
	return bkb_service_of( Shootbook\Crm\ClientRepository::class )->events( (int) $client_id );
}

/** Change the stage and note it in the history. */
function bkb_crm_set_stage( $client_id, $stage, $reason = '', $booking_id = 0 ) {
	bkb_service_of( Shootbook\Crm\CrmJournal::class )->set_stage( (int) $client_id, (string) $stage, (string) $reason, (int) $booking_id );
}

/* ---------- where the visitor came from ---------- */

/** The first-visit record saved by the browser, cleaned. */
function bkb_crm_src_clean( $raw ) {
	return Shootbook\Crm\VisitSource::clean( (string) $raw, 'sanitize_text_field' );
}

/** A short name for the source: "Instagram", "Google", "newsletter / email"… */
function bkb_crm_src_label( $src ) {
	return Shootbook\Crm\VisitSource::label( (array) $src ) ?? __( 'Direct visit', 'shootbook' );
}

/* Save the first visit with the request. */
add_filter(
	'bkb_request_data',
	function ( $d, $p ) {
		$d['src'] = wp_json_encode( bkb_crm_src_clean( $p['src'] ?? '' ) );
		return $d;
	},
	5,
	2
);

/* A tiny script on public pages: remembers the first visit that came from somewhere. */
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( empty( bkb_cfg( 'crm' )['source'] ) ) {
			return;
		}
		wp_register_script( 'bkb-source', false, array(), BKB_VER, true );
		wp_enqueue_script( 'bkb-source' );
		wp_add_inline_script( 'bkb-source', "(function(){try{var k='bkb_src',o=JSON.parse(localStorage.getItem(k)||'null');if(o&&Date.now()-o.t<7776e6)return;var q=new URLSearchParams(location.search),r='';try{r=document.referrer?new URL(document.referrer).hostname:''}catch(e){}if(r===location.hostname)r='';var v={s:q.get('utm_source')||'',m:q.get('utm_medium')||'',c:q.get('utm_campaign')||'',r:r,g:q.get('gclid')?1:'',f:q.get('fbclid')?1:'',l:location.pathname,t:Date.now()};if(v.s||v.r||v.g||v.f)localStorage.setItem(k,JSON.stringify(v))}catch(e){}})();" );
	}
);

/* ---------- requests become clients ---------- */

/** Find or create the client of a request and add the request to the history. */
function bkb_crm_from_booking( $id, $backfill = false ) {
	return bkb_service_of( Shootbook\Crm\CrmJournal::class )->from_booking( (int) $id, (bool) $backfill );
}

add_action(
	'bkb_request_saved',
	function ( $id ) {
		bkb_crm_from_booking( $id );
	}
);

add_action(
	'bkb_status_changed',
	function ( $id, $s ) {
		bkb_service_of( Shootbook\Crm\CrmJournal::class )->status_changed( (int) $id, (string) $s );
	},
	10,
	2
);

add_action(
	'bkb_booking_moved',
	function ( $id, $old, $note ) {
		bkb_service_of( Shootbook\Crm\CrmJournal::class )->moved( (int) $id, (string) $note );
	},
	10,
	3
);

/* ---------- morning summary ---------- */

/** What needs attention: used by the e-mail and by the REST endpoint. */
function bkb_crm_digest_data() {
	global $wpdb;
	$tz    = wp_timezone();
	$now   = time();
	$today = new DateTime( 'today', $tz );
	$tom   = ( clone $today )->modify( '+2 days' );
	$sum   = function ( $id ) {
		$b   = bkb_get( $id );
		$cid = (int) get_post_meta( $id, '_bkb_client', true );
		return array(
			'id'      => (int) $id,
			'client'  => $cid,
			'name'    => $b['name'],
			'service' => $b['service'] ? bkb_service_label( $b['service'], bkb_admin_lang() ) : '',
			'when'    => wp_date( 'j.m H:i', (int) $b['start'], wp_timezone() ),
			'url'     => admin_url( 'post.php?post=' . $id . '&action=edit' ),
		);
	};
	$q = function ( $args ) {
		return get_posts(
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
		);
	};
	$new  = $q( array( 'date_query' => array( array( 'after' => gmdate( 'Y-m-d H:i:s', $now - DAY_IN_SECONDS ), 'column' => 'post_date_gmt' ) ) ) );
	$wait = $q(
		array(
			'date_query' => array( array( 'before' => gmdate( 'Y-m-d H:i:s', $now - DAY_IN_SECONDS ), 'column' => 'post_date_gmt' ) ),
			'meta_query' => array( array( 'key' => '_bkb_status', 'value' => 'pending' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		)
	);
	$soon = $q(
		array(
			'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array( 'key' => '_bkb_status', 'value' => 'confirmed' ),
				array( 'key' => '_bkb_start', 'value' => array( $today->getTimestamp(), $tom->getTimestamp() ), 'compare' => 'BETWEEN', 'type' => 'NUMERIC' ),
			),
			'meta_key'   => '_bkb_start', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'orderby'    => 'meta_value_num',
			'order'      => 'ASC',
		)
	);
	$end_today = gmdate( 'Y-m-d H:i:s', ( clone $today )->modify( '+1 day' )->getTimestamp() );
	$tasks     = $wpdb->get_results( $wpdb->prepare( 'SELECT e.*, c.name FROM ' . bkb_crm_table( 'events' ) . ' e LEFT JOIN ' . bkb_crm_table( 'clients' ) . " c ON c.id = e.client_id WHERE e.type = 'task' AND e.done = 0 AND e.due IS NOT NULL AND e.due < %s ORDER BY e.due LIMIT 50", $end_today ), ARRAY_A ); // phpcs:ignore WordPress.DB
	$quiet     = $wpdb->get_results( $wpdb->prepare( 'SELECT id, name, stage, last_contact FROM ' . bkb_crm_table( 'clients' ) . " WHERE stage IN ('new','replied') AND last_contact < %s ORDER BY last_contact LIMIT 30", gmdate( 'Y-m-d H:i:s', $now - 3 * DAY_IN_SECONDS ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
	return array(
		'new'   => array_map( $sum, $new ),
		'wait'  => array_map( $sum, $wait ),
		'soon'  => array_map( $sum, $soon ),
		'tasks' => array_map(
			fn( $t ) => array(
				'client' => (int) $t['client_id'],
				'name'   => (string) $t['name'],
				'task'   => $t['body'],
				'due'    => bkb_crm_time( $t['due'], 'j.m' ),
				'late'   => strtotime( $t['due'] . ' UTC' ) < $today->getTimestamp(),
			),
			$tasks
		),
		'quiet' => array_map(
			fn( $c ) => array(
				'client' => (int) $c['id'],
				'name'   => $c['name'],
				'stage'  => bkb_crm_stage_label( $c['stage'] ),
				'since'  => bkb_crm_time( $c['last_contact'], 'j.m' ),
			),
			$quiet
		),
	);
}

function bkb_crm_client_url( $id ) {
	return admin_url( 'edit.php?post_type=bk_booking&page=bkb-clients&client=' . (int) $id );
}

function bkb_crm_digest_text( $d ) {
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
			array_map( fn( $t ) => '• ' . ( $t['late'] ? __( 'overdue', 'shootbook' ) . ', ' : '' ) . $t['due'] . ': ' . $t['task'] . ( $t['name'] ? ' (' . $t['name'] . ')' : '' ) . "\n  " . bkb_crm_client_url( $t['client'] ), $d['tasks'] )
		);
	}
	if ( $d['quiet'] ) {
		$out[] = __( 'No contact for a while, a good time to remind them about you:', 'shootbook' ) . "\n" . implode(
			"\n",
			array_map( fn( $c ) => '• ' . $c['name'] . ' — ' . $c['stage'] . ', ' . __( 'last contact', 'shootbook' ) . ' ' . $c['since'] . "\n  " . bkb_crm_client_url( $c['client'] ), $d['quiet'] )
		);
	}
	return implode( "\n\n", $out );
}

add_action(
	'bkb_crm_tick',
	function () {
		$cfg = (array) bkb_cfg( 'crm' );
		if ( empty( $cfg['digest'] ) ) {
			return;
		}
		$tz    = wp_timezone();
		$today = wp_date( 'Y-m-d', null, $tz );
		if ( get_option( 'bkb_digest_last' ) === $today || (int) wp_date( 'G', null, $tz ) < (int) $cfg['digest_hour'] ) {
			return;
		}
		update_option( 'bkb_digest_last', $today, false );
		$text = bkb_crm_digest_text( bkb_crm_digest_data() );
		if ( '' === $text ) {
			return; // Nothing to report: no e-mail.
		}
		bkb_send_mail(
			bkb_notify_emails(),
			/* translators: 1: date, 2: site name */
			sprintf( __( 'Summary %1$s: %2$s', 'shootbook' ), wp_date( 'j.m', null, $tz ), bkb_site_name() ),
			$text . "\n\n" . __( 'All clients:', 'shootbook' ) . ' ' . admin_url( 'edit.php?post_type=bk_booking&page=bkb-clients' ) . "\n"
		);
	}
);

add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'bkb_crm_tick' ) ) {
			wp_schedule_event( time() + 120, 'hourly', 'bkb_crm_tick' );
		}
	}
);

/* The same summary as JSON, for scripts and assistants (needs an admin login or an application password). */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'bk-booking/v1',
			'/crm/digest',
			array(
				'methods'             => 'GET',
				'permission_callback' => fn() => current_user_can( 'manage_options' ),
				'callback'            => fn() => rest_ensure_response( bkb_crm_digest_data() ),
			)
		);
	}
);
