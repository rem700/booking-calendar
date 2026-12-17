<?php
/**
 * What the assistant is told about the studio, a request and a client.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use DateTimeImmutable;

/**
 * Turns the settings, a request and a client's history into plain text for the model.
 * Labels are in the admin's language; the model writes to the client in the client's language.
 */
final class AiContext {

	/** How many history entries go to the model, newest first. */
	private const EVENTS = 30;

	/** How long one history entry may be. */
	private const EVENT_LENGTH = 1500;

	/** The admin language code, like ru. */
	public static function admin_lang(): string {
		return bkb_admin_lang();
	}

	/**
	 * The English name of a language, for the model.
	 *
	 * @param string $code Like ru.
	 */
	public static function lang_name( string $code ): string {
		$names = array(
			'en' => 'English',
			'de' => 'German',
			'hu' => 'Hungarian',
			'ru' => 'Russian',
			'uk' => 'Ukrainian',
		);
		return $names[ $code ] ?? ( '' !== $code ? $code : 'English' );
	}

	/** Today in the site's time zone, like 2026-12-17 (Thursday). */
	public static function today(): string {
		$d = new DateTimeImmutable( 'today', wp_timezone() );
		return $d->format( 'Y-m-d (l)' );
	}

	/** The studio: name, contacts, hours, services, prices, halls, packages, options. */
	public static function studio(): string {
		$cfg   = (array) bkb_cfg();
		$lang  = self::admin_lang();
		$sch   = (array) $cfg['schedule'];
		$days  = array(
			1 => 'Mon',
			2 => 'Tue',
			3 => 'Wed',
			4 => 'Thu',
			5 => 'Fri',
			6 => 'Sat',
			7 => 'Sun',
		);
		$lines = array( 'Studio: ' . bkb_site_name() );
		if ( '' !== (string) $cfg['contact'] ) {
			$lines[] = 'Contact: ' . $cfg['contact'];
		}
		$lines[] = 'Time zone: ' . wp_timezone_string();
		$lines[] = 'Languages of the site: ' . implode( ', ', bkb_langs() );
		$open    = array();
		foreach ( $days as $n => $name ) {
			$h      = $sch['days'][ (string) $n ] ?? null;
			$open[] = $name . ' ' . ( is_array( $h ) ? self::hour( (float) $h[0] ) . '–' . self::hour( (float) $h[1] ) : 'closed' );
		}
		$lines[] = 'Opening hours: ' . implode( ', ', $open );
		$lines[] = 'Session lengths, hours: ' . implode( ', ', array_map( 'strval', bkb_durations() ) );
		if ( (int) $sch['prep'] ) {
			$lines[] = 'Preparation time after each session, minutes: ' . (int) $sch['prep'];
		}
		$lines[] = 'Bookings from ' . (int) $sch['lead_days'] . ' to ' . (int) $sch['horizon_days'] . ' days ahead';
		foreach ( (array) $cfg['services'] as $s ) {
			$price   = (float) ( $s['price'] ?? 0 ) > 0 ? ', ' . bkb_format_price( (float) $s['price'] ) . ' per hour' : '';
			$lines[] = 'Service id "' . $s['id'] . '": ' . bkb_service_label( $s['id'], $lang ) . $price;
		}
		foreach ( (array) $cfg['locations'] as $l ) {
			$extra   = '' !== (string) ( $l['address'] ?? '' ) ? ', address: ' . $l['address'] : '';
			$lines[] = 'Location id "' . $l['id'] . '": ' . bkb_location_label( $l['id'], $lang ) . $extra;
		}
		foreach ( (array) $cfg['packages'] as $p ) {
			$price   = (float) ( $p['price'] ?? 0 ) > 0 ? ', ' . bkb_format_price( (float) $p['price'] ) : '';
			$lines[] = 'Package (form value "p:' . $p['id'] . '"): ' . bkb_package_label( $p['id'], $lang ) . ', ' . $p['hours'] . ' hours in a row' . $price;
		}
		foreach ( (array) $cfg['options'] as $o ) {
			$label = bkb_l( $o['label'] ?? array(), $lang, (string) $o['id'] );
			if ( 'choice' === ( $o['type'] ?? '' ) ) {
				$ch = array();
				foreach ( (array) ( $o['choices'] ?? array() ) as $c ) {
					$ch[] = bkb_l( $c['label'] ?? array(), $lang, (string) $c['id'] ) . ( (float) ( $c['price'] ?? 0 ) > 0 ? ' +' . bkb_format_price( (float) $c['price'] ) : '' );
				}
				$lines[] = 'Option: ' . $label . ' (' . implode( '; ', $ch ) . ')';
			} else {
				$lines[] = 'Option: ' . $label . ( (float) ( $o['price'] ?? 0 ) > 0 ? ' +' . bkb_format_price( (float) $o['price'] ) . ( ! empty( $o['per_hour'] ) ? ' per hour' : '' ) : '' );
			}
		}
		if ( '' !== (string) $cfg['review_url'] ) {
			$lines[] = 'Review page: ' . $cfg['review_url'];
		}
		if ( '' !== (string) $cfg['book_url'] ) {
			$lines[] = 'Booking page: ' . $cfg['book_url'];
		}
		/** Filters what the AI assistant is told about the studio. */
		return (string) apply_filters( 'bkb_ai_studio', implode( "\n", $lines ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- a public hook of the plugin.
	}

	/**
	 * A request, the client card, the history and the free times around the requested day.
	 *
	 * @param array<string, mixed>|null $b      A request (bkb_get()), or null.
	 * @param array<string, mixed>|null $client A client row, or null.
	 */
	public static function situation( ?array $b, ?array $client ): string {
		$lang = self::admin_lang();
		$out  = array( 'Today: ' . self::today() );
		if ( $b ) {
			$status = array(
				'pending'   => 'waiting for the studio\'s answer',
				'confirmed' => 'confirmed',
				'declined'  => 'declined',
			);
			$out[]  = "Request:\n" . bkb_summary( $b, in_array( $lang, bkb_known_langs(), true ) ? $lang : 'en', true )
				. "\nStatus: " . ( $status[ (string) $b['status'] ] ?? (string) $b['status'] )
				. ( '' !== (string) $b['msg'] ? "\nThe client's message:\n<<<\n" . $b['msg'] . "\n>>>" : '' );
		}
		if ( $client ) {
			$out[] = self::client( $client );
		}
		$out[] = self::free_times( $b );
		return implode( "\n\n", $out );
	}

	/**
	 * The client card and the history.
	 *
	 * @param array<string, mixed> $c A client row.
	 */
	public static function client( array $c ): string {
		$lines = array(
			'Client: ' . $c['name'],
			'Stage: ' . $c['stage'] . ' (' . bkb_crm_stage_label( $c['stage'] ) . ')',
		);
		foreach ( array( 'email', 'phone', 'instagram', 'lang', 'source', 'lost_reason' ) as $k ) {
			if ( '' !== (string) ( $c[ $k ] ?? '' ) ) {
				$lines[] = ucfirst( str_replace( '_', ' ', $k ) ) . ': ' . $c[ $k ];
			}
		}
		$lines[] = 'Client since: ' . bkb_crm_time( $c['created'] ) . ', last contact: ' . bkb_crm_time( $c['last_contact'] );
		if ( '' !== trim( (string) $c['notes'] ) ) {
			$lines[] = "Notes of the studio:\n" . $c['notes'];
		}
		$events = array_slice( (array) bkb_crm_events( (int) $c['id'] ), 0, self::EVENTS );
		if ( $events ) {
			$lines[] = 'History, newest first:';
			foreach ( $events as $e ) {
				$head = '- ' . bkb_crm_time( $e['created'] ) . ' ' . $e['type'];
				if ( 'task' === $e['type'] ) {
					$head .= ( $e['done'] ? ' (done)' : ' (open' . ( $e['due'] ? ', due ' . bkb_crm_time( $e['due'], 'Y-m-d' ) : '' ) . ')' );
				}
				if ( '' !== (string) $e['source'] ) {
					$head .= ' via ' . $e['source'];
				}
				$body    = (string) $e['body'];
				$lines[] = $head . ': ' . ( mb_strlen( $body ) > self::EVENT_LENGTH ? mb_substr( $body, 0, self::EVENT_LENGTH ) . '…' : $body );
			}
		}
		return implode( "\n", $lines );
	}

	/**
	 * Free start times on the requested day and the next days, for the request's length and hall.
	 *
	 * @param array<string, mixed>|null $b A request, or null.
	 */
	public static function free_times( ?array $b ): string {
		$tz    = wp_timezone();
		$hours = $b && (float) $b['hours'] > 0 ? (float) $b['hours'] : (float) ( bkb_valid_duration( bkb_cfg( 'schedule' )['default_duration'] ) ?? bkb_durations()[0] );
		$loc   = $b ? (string) $b['location'] : '';
		$from  = new DateTimeImmutable( 'today', $tz );
		if ( $b && (int) $b['start'] > $from->getTimestamp() ) {
			$from = ( new DateTimeImmutable( '@' . (int) $b['start'] ) )->setTimezone( $tz )->setTime( 0, 0 );
		}
		$months = array();
		$lines  = array();
		for ( $i = 0; $i < 10; $i++ ) {
			$day = $from->modify( '+' . $i . ' days' );
			$ym  = $day->format( 'Y-m' );
			if ( ! isset( $months[ $ym ] ) ) {
				$months[ $ym ] = (array) bkb_month_slots( $ym, $hours, $loc );
			}
			$times   = (array) ( $months[ $ym ][ $day->format( 'Y-m-d' ) ] ?? array() );
			$lines[] = $day->format( 'Y-m-d D' ) . ': ' . ( $times ? implode( ', ', $times ) : 'none' );
		}
		$where = '' !== $loc ? ' in location "' . $loc . '"' : '';
		return 'Free start times for ' . $hours . ' hours' . $where . " (with this booking's own time already taken if it is held):\n" . implode( "\n", $lines );
	}

	/** The studio's ready-made replies in the admin's language, as examples of the tone. */
	public static function examples(): string {
		$lang = self::admin_lang();
		$out  = array();
		foreach ( array_slice( (array) bkb_replies(), 0, 4 ) as $r ) {
			$t = (string) ( $r['text'][ $lang ] ?? ( $r['text']['en'] ?? '' ) );
			if ( '' !== trim( $t ) ) {
				$out[] = '### ' . $r['title'] . "\n" . $t;
			}
		}
		return implode( "\n\n", $out );
	}

	/**
	 * 10 or 10:30 from a number of hours.
	 *
	 * @param float $h Hours since midnight.
	 */
	private static function hour( float $h ): string {
		$m = (int) round( ( $h - floor( $h ) ) * 60 );
		return (int) floor( $h ) . ( $m ? ':' . str_pad( (string) $m, 2, '0', STR_PAD_LEFT ) : ':00' );
	}
}
