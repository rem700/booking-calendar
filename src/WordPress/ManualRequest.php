<?php
/**
 * A request added by hand.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Crm\ClientRepository;

/**
 * A request that did not come through the site: from Instagram, by phone, in person.
 * The client is the one it was added from, the one with the same Instagram or e-mail, or a new one.
 * With a date it also goes to the list of requests and can hold the time in the calendar.
 * No e-mails are sent to the client.
 */
final class ManualRequest {

	/**
	 * Sets up the form handler.
	 *
	 * @param ClientRepository $clients Clients and their history.
	 */
	public function __construct( private readonly ClientRepository $clients ) {
	}

	/**
	 * Saves the request from the posted form.
	 *
	 * @param array<string, mixed> $p The form, unslashed.
	 * @return array{0: int, 1: string} The client, and '' or what to fix: contact or date.
	 */
	public function add( array $p ): array {
		$cid   = (int) ( $p['client'] ?? 0 );
		$name  = sanitize_text_field( (string) ( $p['name'] ?? '' ) );
		$ig    = bkb_crm_ig_handle( $p['instagram'] ?? '' );
		$email = strtolower( sanitize_email( (string) ( $p['email'] ?? '' ) ) );
		$phone = sanitize_text_field( (string) ( $p['phone'] ?? '' ) );
		$src   = in_array( $p['source'] ?? '', bkb_crm_manual_sources(), true ) ? $p['source'] : __( 'Other', 'shootbook' );
		$lang  = sanitize_key( (string) ( $p['lang'] ?? '' ) );
		$stage = isset( bkb_crm_stages()[ $p['stage'] ?? '' ] ) ? $p['stage'] : 'new';
		if ( '' === $name || ( '' === $ig && '' === $email && '' === $phone ) ) {
			return array( $cid, 'contact' );
		}
		$svc   = bkb_service( (string) ( $p['service'] ?? '' ) ) ? (string) $p['service'] : '';
		$loc   = bkb_location( (string) ( $p['location'] ?? '' ) ) ? (string) $p['location'] : '';
		$hours = bkb_valid_duration( $p['hours'] ?? 0 ) ?? bkb_durations()[0];
		$pk    = 0 === strpos( (string) ( $p['hours'] ?? '' ), 'p:' ) ? bkb_package( substr( (string) $p['hours'], 2 ) ) : null;
		if ( $pk ) {
			$hours = (float) $pk['hours'];
		}
		$date  = (string) ( $p['date'] ?? '' );
		$time  = (string) ( $p['time'] ?? '' );
		$start = null;
		if ( '' !== $date || '' !== $time ) {
			$start = \DateTime::createFromFormat( 'Y-m-d H:i', $date . ' ' . ( '' !== $time ? substr( $time, 0, 5 ) : '10:00' ), wp_timezone() );
			if ( ! $start || '' === $date ) {
				return array( $cid, 'date' );
			}
		}

		// The client: the one we came from, or the same Instagram / e-mail, or a new one.
		$c = $cid ? bkb_crm_client( $cid ) : null;
		if ( ! $c && $ig ) {
			$c = bkb_crm_client_by_instagram( $ig );
		}
		if ( ! $c && $email ) {
			$c = bkb_crm_client_by_email( $email );
		}
		$now = bkb_crm_now();
		if ( $c ) {
			$cid  = (int) $c['id'];
			$data = array(
				'name'         => $name,
				'last_contact' => $now,
			);
			foreach ( array(
				'instagram' => $ig,
				'email'     => $email,
				'phone'     => $phone,
				'lang'      => $lang,
			) as $k => $val ) {
				if ( '' !== $val ) {
					$data[ $k ] = $val;
				}
			}
			if ( '' === $c['source'] ) {
				$data['source'] = $src;
			}
			bkb_crm_update_client( $cid, $data );
		} else {
			$cid = $this->clients->insert(
				array(
					'email'        => $email,
					'instagram'    => $ig,
					'name'         => $name,
					'phone'        => $phone,
					'lang'         => $lang,
					'source'       => $src,
					'stage'        => 'new',
					'lost_reason'  => '',
					'notes'        => '',
					'created'      => $now,
					'last_contact' => $now,
				)
			);
		}

		// A request with a date also goes to the requests list and can hold the time in the calendar.
		$bid = 0;
		$msg = sanitize_textarea_field( (string) ( $p['msg'] ?? '' ) );
		if ( $start && ! empty( $p['block'] ) ) {
			$status = in_array( $stage, array( 'confirmed', 'prepaid', 'done', 'photos', 'review' ), true ) ? 'confirmed' : ( 'lost' === $stage ? 'declined' : 'pending' );
			$bid    = wp_insert_post(
				array(
					'post_type'   => 'bk_booking',
					'post_status' => 'publish',
					'post_title'  => trim( sprintf( '%s — %s — %s (%s)', $start->format( 'Y-m-d H:i' ), $svc ? bkb_service_label( $svc, 'en' ) : bkb_site_name(), $name, $src ) ),
				)
			);
			if ( $bid && ! is_wp_error( $bid ) ) {
				$meta = array(
					'date'     => $start->format( 'Y-m-d' ),
					'time'     => $start->format( 'H:i' ),
					'service'  => $svc,
					'location' => $loc,
					'hours'    => $hours,
					'pack'     => $pk ? (string) $pk['id'] : '',
					'opts'     => array(),
					'price'    => sanitize_text_field( (string) ( $p['price'] ?? '' ) ),
					'name'     => $name,
					'email'    => $email,
					'phone'    => trim( ( $ig ? '@' . $ig . ' ' : '' ) . $phone ),
					'details'  => '',
					'slang'    => $lang,
					'msg'      => $msg,
					'ui'       => in_array( $lang, bkb_langs(), true ) ? $lang : bkb_langs()[0],
					'page'     => '',
					'start'    => $start->getTimestamp(),
					'end'      => $start->getTimestamp() + bkb_block_seconds( $hours ),
					'status'   => $status,
					'manual'   => $src,
					'client'   => $cid,
				);
				foreach ( $meta as $k => $val ) {
					update_post_meta( $bid, '_bkb_' . $k, $val );
				}
			} else {
				$bid = 0;
			}
		}
		if ( $bid ) {
			$body = bkb_summary( bkb_get( $bid ), bkb_admin_lang(), false );
		} else {
			$lines = array();
			if ( $start ) {
				/* translators: %s: date and time */
				$lines[] = sprintf( __( 'Date: %s (the time is not held in the calendar)', 'shootbook' ), $start->format( 'd.m.Y H:i' ) );
			}
			if ( $svc ) {
				$lines[] = __( 'Service:', 'shootbook' ) . ' ' . bkb_service_label( $svc, bkb_admin_lang() );
			}
			if ( $loc && ( $start || $svc ) ) {
				$lines[] = __( 'Location:', 'shootbook' ) . ' ' . bkb_location_label( $loc, bkb_admin_lang() );
			}
			if ( $pk ) {
				$lines[] = __( 'Package:', 'shootbook' ) . ' ' . bkb_package_label( $pk['id'], bkb_admin_lang() );
			}
			if ( $start || $svc ) {
				/* translators: %s: number of hours */
				$lines[] = sprintf( __( 'Duration: %s h', 'shootbook' ), $hours );
			}
			if ( '' !== (string) ( $p['price'] ?? '' ) ) {
				$lines[] = __( 'Price:', 'shootbook' ) . ' ' . sanitize_text_field( (string) $p['price'] );
			}
			$body = implode( "\n", $lines );
		}
		$body = trim( $body . ( $msg ? "\n\n" . $msg : '' ) );
		$body = '' === $body ? __( 'Request without details', 'shootbook' ) : $body;
		bkb_crm_add_event(
			$cid,
			'request',
			$body,
			array(
				'booking_id' => (int) $bid,
				'source'     => $src,
			)
		);
		bkb_crm_set_stage( $cid, $stage );
		$task = sanitize_text_field( (string) ( $p['task'] ?? '' ) );
		if ( '' !== $task ) {
			$extra = array();
			$due   = (string) ( $p['task_due'] ?? '' );
			$day   = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $due ) ? \DateTime::createFromFormat( '!Y-m-d', $due, wp_timezone() ) : false;
			if ( $day ) {
				$extra['due'] = gmdate( 'Y-m-d H:i:s', $day->setTime( 9, 0 )->getTimestamp() );
			}
			bkb_crm_add_event( $cid, 'task', $task, $extra );
		}
		return array( $cid, '' );
	}
}
