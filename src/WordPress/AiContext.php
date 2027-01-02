<?php
/**
 * What the assistant is told about the studio, a request and a client.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use DateTimeImmutable;
use Shootbook\Catalog\Catalog;
use Shootbook\Core\Labels;
use Shootbook\Core\Settings;
use Shootbook\Crm\ClientRepository;
use Shootbook\Crm\StageLabels;
use Shootbook\Schedule\Slots;
use Shootbook\Texts\FormTexts;
use Shootbook\WordPress\Booking\BookingSummary;
use Shootbook\WordPress\Crm\Digest;

/**
 * Turns the settings, a request and a client's history into plain text for the model.
 * Labels are in the admin's language; the model writes to the client in the client's language.
 */
final class AiContext {

	/** How many history entries go to the model, newest first. */
	private const EVENTS = 30;

	/** How long one history entry may be. */
	private const EVENT_LENGTH = 1500;

	/**
	 * Sets up the service.
	 *
	 * @param SiteProfile      $site Name, languages and addresses of the site.
	 * @param Settings         $settings The settings.
	 * @param Slots            $slots Free times.
	 * @param SiteMoneyFormat  $money Prices as text.
	 * @param Catalog          $catalog Services, locations, packages and options.
	 * @param BookingSummary   $summary A request as text.
	 * @param StageLabels      $stages Names of the stages.
	 * @param ClientRepository $clients Clients and their history.
	 * @param Replies          $replies Ready replies.
	 */
	public function __construct(
		private readonly SiteProfile $site,
		private readonly Settings $settings,
		private readonly Slots $slots,
		private readonly SiteMoneyFormat $money,
		private readonly Catalog $catalog,
		private readonly BookingSummary $summary,
		private readonly StageLabels $stages,
		private readonly ClientRepository $clients,
		private readonly Replies $replies
	) {
	}

	/** The admin language code, like ru. */
	public function admin_lang(): string {
		return $this->site->admin_language();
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
	public function studio(): string {
		$cfg   = (array) $this->settings->all();
		$lang  = $this->admin_lang();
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
		$lines = array( 'Studio: ' . $this->site->name() );
		if ( '' !== (string) $cfg['contact'] ) {
			$lines[] = 'Contact: ' . $cfg['contact'];
		}
		$lines[] = 'Time zone: ' . wp_timezone_string();
		$lines[] = 'Languages of the site: ' . implode( ', ', $this->site->languages() );
		$open    = array();
		foreach ( $days as $n => $name ) {
			$h      = $sch['days'][ (string) $n ] ?? null;
			$open[] = $name . ' ' . ( is_array( $h ) ? self::hour( (float) $h[0] ) . '–' . self::hour( (float) $h[1] ) : 'closed' );
		}
		$lines[] = 'Opening hours: ' . implode( ', ', $open );
		$lines[] = 'Session lengths, hours: ' . implode( ', ', array_map( 'strval', $this->slots->schedule()->durations() ) );
		if ( (int) $sch['prep'] ) {
			$lines[] = 'Preparation time after each session, minutes: ' . (int) $sch['prep'];
		}
		$lines[] = 'Bookings from ' . (int) $sch['lead_days'] . ' to ' . (int) $sch['horizon_days'] . ' days ahead';
		foreach ( (array) $cfg['services'] as $s ) {
			$price   = (float) ( $s['price'] ?? 0 ) > 0 ? ', ' . $this->money->format( (float) $s['price'] ) . ' per hour' : '';
			$lines[] = 'Service id "' . $s['id'] . '": ' . $this->catalog->service_label( $s['id'], (string) $lang ) . $price;
		}
		foreach ( (array) $cfg['locations'] as $l ) {
			$extra   = '' !== (string) ( $l['address'] ?? '' ) ? ', address: ' . $l['address'] : '';
			$lines[] = 'Location id "' . $l['id'] . '": ' . $this->catalog->location_label( $l['id'], (string) $lang ) . $extra;
		}
		foreach ( (array) $cfg['packages'] as $p ) {
			$price   = (float) ( $p['price'] ?? 0 ) > 0 ? ', ' . $this->money->format( (float) $p['price'] ) : '';
			$lines[] = 'Package (form value "p:' . $p['id'] . '"): ' . $this->catalog->package_label( $p['id'], (string) $lang ) . ', ' . $p['hours'] . ' hours in a row' . $price;
		}
		foreach ( (array) $cfg['options'] as $o ) {
			$label = Labels::pick( $o['label'] ?? array(), (string) $lang, (string) $o['id'] );
			if ( 'choice' === ( $o['type'] ?? '' ) ) {
				$ch = array();
				foreach ( (array) ( $o['choices'] ?? array() ) as $c ) {
					$ch[] = Labels::pick( $c['label'] ?? array(), (string) $lang, (string) $c['id'] ) . ( (float) ( $c['price'] ?? 0 ) > 0 ? ' +' . $this->money->format( (float) $c['price'] ) : '' );
				}
				$lines[] = 'Option: ' . $label . ' (' . implode( '; ', $ch ) . ')';
			} else {
				$lines[] = 'Option: ' . $label . ( (float) ( $o['price'] ?? 0 ) > 0 ? ' +' . $this->money->format( (float) $o['price'] ) . ( ! empty( $o['per_hour'] ) ? ' per hour' : '' ) : '' );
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
	public function situation( ?array $b, ?array $client ): string {
		$lang = $this->admin_lang();
		$out  = array( 'Today: ' . self::today() );
		if ( $b ) {
			$status = array(
				'pending'   => 'waiting for the studio\'s answer',
				'confirmed' => 'confirmed',
				'declined'  => 'declined',
			);
			$out[]  = "Request:\n" . $this->summary->text( (array) $b, (string) ( in_array( $lang, FormTexts::languages(), true ) ? $lang : 'en' ), (bool) true )
				. "\nStatus: " . ( $status[ (string) $b['status'] ] ?? (string) $b['status'] )
				. ( '' !== (string) $b['msg'] ? "\nThe client's message:\n<<<\n" . $b['msg'] . "\n>>>" : '' );
		}
		if ( $client ) {
			$out[] = $this->client( $client );
		}
		$out[] = $this->free_times( $b );
		return implode( "\n\n", $out );
	}

	/**
	 * The client card and the history.
	 *
	 * @param array<string, mixed> $c A client row.
	 */
	public function client( array $c ): string {
		$lines = array(
			'Client: ' . $c['name'],
			'Stage: ' . $c['stage'] . ' (' . $this->stages->of( (string) $c['stage'] ) . ')',
		);
		foreach ( array( 'email', 'phone', 'instagram', 'lang', 'source', 'lost_reason' ) as $k ) {
			if ( '' !== (string) ( $c[ $k ] ?? '' ) ) {
				$lines[] = ucfirst( str_replace( '_', ' ', $k ) ) . ': ' . $c[ $k ];
			}
		}
		$lines[] = 'Client since: ' . Digest::time( $c['created'] ) . ', last contact: ' . Digest::time( $c['last_contact'] );
		if ( '' !== trim( (string) $c['notes'] ) ) {
			$lines[] = "Notes of the studio:\n" . $c['notes'];
		}
		$events = array_slice( (array) $this->clients->events( (int) $c['id'] ), 0, self::EVENTS );
		if ( $events ) {
			$lines[] = 'History, newest first:';
			foreach ( $events as $e ) {
				$head = '- ' . Digest::time( $e['created'] ) . ' ' . $e['type'];
				if ( 'task' === $e['type'] ) {
					$head .= ( $e['done'] ? ' (done)' : ' (open' . ( $e['due'] ? ', due ' . Digest::time( $e['due'], 'Y-m-d' ) : '' ) . ')' );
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
	public function free_times( ?array $b ): string {
		$tz    = wp_timezone();
		$hours = $b && (float) $b['hours'] > 0 ? (float) $b['hours'] : (float) ( $this->slots->schedule()->valid_duration( $this->settings->get( 'schedule' )['default_duration'] ) ?? $this->slots->schedule()->durations()[0] );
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
				$months[ $ym ] = (array) $this->slots->month( (string) $ym, (float) $hours, (string) $loc );
			}
			$times   = (array) ( $months[ $ym ][ $day->format( 'Y-m-d' ) ] ?? array() );
			$lines[] = $day->format( 'Y-m-d D' ) . ': ' . ( $times ? implode( ', ', $times ) : 'none' );
		}
		$where = '' !== $loc ? ' in location "' . $loc . '"' : '';
		return 'Free start times for ' . $hours . ' hours' . $where . " (with this booking's own time already taken if it is held):\n" . implode( "\n", $lines );
	}

	/** The studio's ready-made replies in the admin's language, as examples of the tone. */
	public function examples(): string {
		$lang = $this->admin_lang();
		$out  = array();
		foreach ( array_slice( (array) $this->replies->all(), 0, 4 ) as $r ) {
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
