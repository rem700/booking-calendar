<?php
/**
 * The "Check a day" page.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Admin;

use DateTimeImmutable;
use Shootbook\Admin\View;
use Shootbook\Booking\BookingStatus;
use Shootbook\Schedule\Slots;
use Shootbook\WordPress\Booking\BookingIcs;
use Shootbook\WordPress\Google\GoogleBusyTimes;
use Shootbook\WordPress\IcsFeeds;
use Shootbook\WordPress\OptionGoogleAccount;
use Shootbook\WordPress\PostBookingRepository;

/**
 * Shows for one day why its time is busy in the form: the working hours, the requests,
 * the events of each iCal address and of Google Calendar, and the free start times.
 */
final class DayCheckScreen implements Screen {

	public const SLUG = 'bkb-day';

	/**
	 * Sets up the service.
	 *
	 * @param View                $view Templates.
	 * @param Slots               $slots Free times with the site's settings.
	 * @param IcsFeeds            $feeds iCal feeds.
	 * @param OptionGoogleAccount $account The connected account.
	 * @param BookingIcs          $ics Requests in iCal format.
	 * @param GoogleBusyTimes     $google_busy Busy time in Google Calendar.
	 */
	public function __construct(
		private readonly View $view,
		private readonly Slots $slots,
		private readonly IcsFeeds $feeds,
		private readonly OptionGoogleAccount $account,
		private readonly BookingIcs $ics,
		private readonly GoogleBusyTimes $google_busy
	) {
	}

	/** Adds the menu item. */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ), 22 );
	}

	/** The menu item under Requests. */
	public function menu(): void {
		add_submenu_page( 'edit.php?post_type=bk_booking', __( 'Check a day', 'shootbook' ), __( 'Check a day', 'shootbook' ), 'manage_options', self::SLUG, array( $this, 'page' ) );
	}

	/** The page. */
	public function page(): void {
		$date = sanitize_text_field( wp_unslash( $_GET['date'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- only picks the day to show.
		$tz   = wp_timezone();
		$day  = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? DateTimeImmutable::createFromFormat( '!Y-m-d', $date, $tz ) : false;
		if ( ! $day ) {
			$day = ( new DateTimeImmutable( 'now', $tz ) )->setTime( 0, 0 );
		}
		$this->view->render( 'admin/day-check', $this->data( $day ) );
	}

	/**
	 * Everything the template prints for one day.
	 *
	 * @param DateTimeImmutable $day The day, at midnight in the site's time zone.
	 * @return array<string, mixed>
	 */
	public function data( DateTimeImmutable $day ): array {
		$from     = $day->getTimestamp();
		$to       = $day->modify( '+1 day' )->getTimestamp();
		$schedule = $this->slots->schedule();
		$hours    = $schedule->hours( (int) $day->format( 'N' ) );
		$today    = ( new DateTimeImmutable( 'now', wp_timezone() ) )->setTime( 0, 0 );
		$days     = (int) round( ( $day->getTimestamp() - $today->getTimestamp() ) / DAY_IN_SECONDS );

		$rows = array_merge( $this->requests( $from, $to ), $this->feeds( $from, $to ), $this->google( $from, $to ) );
		usort( $rows, static fn ( array $a, array $b ) => $a['start'] <=> $b['start'] );

		$free = array();
		foreach ( $schedule->durations() as $h ) {
			$month = $this->slots->month( $day->format( 'Y-m' ), $h, '' );
			/* translators: %s: length of a session in hours. */
			$free[ sprintf( __( '%s h', 'shootbook' ), number_format_i18n( $h, floor( $h ) === $h ? 0 : 1 ) ) ] = $month[ $day->format( 'Y-m-d' ) ] ?? array();
		}

		return array(
			'date'      => $day->format( 'Y-m-d' ),
			'hours'     => $hours ? sprintf( '%s–%s', $this->clock( $hours[0] ), $this->clock( $hours[1] ) ) : '',
			'too_soon'  => $days < $schedule->lead_days,
			'too_far'   => $days > $schedule->horizon_days,
			'lead_days' => $schedule->lead_days,
			'horizon'   => $schedule->horizon_days,
			'rows'      => array_map( fn ( array $r ) => $r + array( 'time' => $this->span( $r['start'], $r['end'], $from, $to ) ), $rows ),
			'free'      => $free,
			'addresses' => array_map(
				static fn ( string $url ) => array(
					'name'    => self::address( $url ),
					'skipped' => self::skipped( $url ),
				),
				array_values( $this->feeds->urls() )
			),
			'google'    => $this->account->connected() && $this->account->get( 'busy' ) ? (string) $this->account->get( 'calendar_name' ) : '',
		);
	}

	/**
	 * Requests that take time on the day, whatever the request's place in the list.
	 *
	 * @param int $from Start of the day.
	 * @param int $to   End of the day.
	 * @return list<array<string, mixed>>
	 */
	private function requests( int $from, int $to ): array {
		$ids  = get_posts(
			array(
				'post_type'      => PostBookingRepository::POST_TYPE,
				'post_status'    => 'any',
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'lang'           => '',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => '_bkb_status',
						'value'   => array( BookingStatus::Pending->value, BookingStatus::Confirmed->value ),
						'compare' => 'IN',
					),
					array(
						'key'     => '_bkb_start',
						'value'   => array( $from - DAY_IN_SECONDS, $to ),
						'compare' => 'BETWEEN',
						'type'    => 'NUMERIC',
					),
				),
			)
		);
		$rows = array();
		foreach ( $ids as $id ) {
			$id    = (int) $id;
			$start = (int) get_post_meta( $id, '_bkb_start', true );
			$end   = (int) get_post_meta( $id, '_bkb_end', true );
			if ( $end <= $from || $start >= $to ) {
				continue;
			}
			$rows[] = array(
				'start'  => $start,
				'end'    => $end,
				'what'   => get_the_title( $id ),
				'source' => BookingStatus::Confirmed->value === get_post_meta( $id, '_bkb_status', true ) ? __( 'Confirmed request', 'shootbook' ) : __( 'Request waiting for an answer', 'shootbook' ),
				'link'   => (string) get_edit_post_link( $id, 'raw' ),
				'counts' => true,
			);
		}
		return $rows;
	}

	/**
	 * Events of the iCal addresses in the settings.
	 *
	 * @param int $from Start of the day.
	 * @param int $to   End of the day.
	 * @return list<array<string, mixed>>
	 */
	private function feeds( int $from, int $to ): array {
		$rows = array();
		foreach ( $this->feeds->urls() as $url ) {
			if ( self::skipped( $url ) ) {
				continue;
			}
			foreach ( IcsFeeds::busy( (string) $this->feeds->fetch( (string) $url ), (int) $from, (int) $to ) as $b ) {
				$own    = $this->ics->is_own( (string) ( $b['uid'] ?? '' ) );
				$rows[] = array(
					'start'  => (int) $b[0],
					'end'    => (int) $b[1],
					'what'   => $own ? __( 'A request of this site', 'shootbook' ) : __( 'Event', 'shootbook' ),
					/* translators: %s: the start of an iCal address. */
					'source' => sprintf( __( 'iCal address %s', 'shootbook' ), self::address( $url ) ),
					'link'   => '',
					'counts' => ! $own,
				);
			}
		}
		return $rows;
	}

	/**
	 * Events of the Google calendar, when it gives busy time.
	 *
	 * @param int $from Start of the day.
	 * @param int $to   End of the day.
	 * @return list<array<string, mixed>>
	 */
	private function google( int $from, int $to ): array {
		if ( ! $this->account->connected() || ! $this->account->get( 'busy' ) ) {
			return array();
		}
		$rows = array();
		foreach ( $this->google_busy->between( (int) $from, (int) $to ) as $b ) {
			$rows[] = array(
				'start'  => (int) $b[0],
				'end'    => (int) $b[1],
				'what'   => __( 'Event', 'shootbook' ),
				/* translators: %s: calendar name. */
				'source' => sprintf( __( 'Google Calendar “%s”', 'shootbook' ), (string) $this->account->get( 'calendar_name' ) ),
				'link'   => '',
				'counts' => true,
			);
		}
		return $rows;
	}

	/**
	 * Whether an iCal address is left out of busy time, like in bkb_busy().
	 *
	 * @param string $url The address.
	 */
	private static function skipped( string $url ): bool {
		return (bool) apply_filters( 'bkb_skip_ics', false, $url ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- a public hook of the plugin.
	}

	/**
	 * The start of an iCal address without its secret part, like calendar.google.com/calendar/ical/name%40gmail.com/…
	 *
	 * @param string $url The address.
	 */
	public static function address( string $url ): string {
		$host = (string) wp_parse_url( $url, PHP_URL_HOST );
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		if ( preg_match( '~^(/calendar/ical/[^/]+/)~', $path, $m ) ) {
			return $host . $m[1] . '…';
		}
		return $host . '/…';
	}

	/**
	 * 10.5 as 10:30.
	 *
	 * @param float $h Hours since midnight.
	 */
	private function clock( float $h ): string {
		$m = (int) round( $h * 60 );
		return sprintf( '%02d:%02d', intdiv( $m, 60 ), $m % 60 );
	}

	/**
	 * The time of an interval on the day; the parts outside the day are shown with their dates.
	 *
	 * @param int $start Start.
	 * @param int $end   End.
	 * @param int $from  Start of the day.
	 * @param int $to    End of the day.
	 */
	private function span( int $start, int $end, int $from, int $to ): string {
		$f = static fn ( int $t, bool $other ) => wp_date( $other ? 'd.m H:i' : 'H:i', $t );
		return $f( $start, $start < $from ) . '–' . $f( $end, $end > $to );
	}
}
