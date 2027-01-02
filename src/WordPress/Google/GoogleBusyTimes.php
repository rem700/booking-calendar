<?php
/**
 * Google Calendar as busy time.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Google;

use Shootbook\Calendar\Google\GoogleBusy;
use Shootbook\WordPress\MetaEventLinks;
use Shootbook\WordPress\OptionGoogleAccount;

/**
 * The events of the chosen calendar are busy time on the site, read straight from Google. The
 * site's own events are left out, so they do not count twice.
 */
final class GoogleBusyTimes {

	/**
	 * Sets up the service.
	 *
	 * @param OptionGoogleAccount $account The Google account of the site.
	 * @param GoogleClient        $google  Calls to Google.
	 */
	public function __construct(
		private readonly OptionGoogleAccount $account,
		private readonly GoogleClient $google
	) {
	}

	/**
	 * Busy intervals from the chosen calendar between two moments, kept for 2 minutes.
	 * When Google cannot be reached, the last answer for the same window is used.
	 *
	 * @param int $from Start, Unix time.
	 * @param int $to   End, Unix time.
	 * @return array<int, array<int|string, mixed>>
	 */
	public function between( int $from, int $to ): array {
		$key    = 'bkb_gcal_busy_' . md5( $this->account->get( 'calendar' ) . '|' . $from . '|' . $to . '|' . get_option( 'bkb_gcal_busy_ver', 0 ) );
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$win   = md5( $this->account->get( 'calendar' ) . '|' . $from . '|' . $to );
		$stale = (array) get_option( 'bkb_gcal_stale', array() );
		// After a failed call the form does not wait for Google again for 5 minutes.
		if ( get_transient( 'bkb_gcal_down' ) ) {
			return (array) ( $stale[ $win ] ?? array() );
		}
		$items = array();
		$page  = '';
		do {
			$q = array(
				'timeMin'      => gmdate( 'Y-m-d\TH:i:s\Z', (int) $from ),
				'timeMax'      => gmdate( 'Y-m-d\TH:i:s\Z', (int) $to ),
				'singleEvents' => 'true',
				'maxResults'   => 2500,
				'fields'       => 'items(id,iCalUID,status,transparency,start,end,extendedProperties),nextPageToken',
			);
			if ( '' !== $page ) {
				$q['pageToken'] = $page;
			}
			$r = $this->google->request( 'GET', $this->account->events_path(), $q );
			if ( is_wp_error( $r ) ) {
				$this->account->set( array( 'last_error' => $r->get_error_message() ) );
				set_transient( 'bkb_gcal_down', 1, 5 * MINUTE_IN_SECONDS );
				return (array) ( $stale[ $win ] ?? array() );
			}
			$items = array_merge( $items, (array) ( $r['items'] ?? array() ) );
			$page  = (string) ( $r['nextPageToken'] ?? '' );
			$more  = '' !== $page && count( $items ) < 10000;
		} while ( $more );

		$busy = GoogleBusy::from_items( $items, wp_timezone() );
		set_transient( $key, $busy, 2 * MINUTE_IN_SECONDS );
		unset( $stale[ $win ] );
		$stale[ $win ] = $busy;
		update_option( 'bkb_gcal_stale', array_slice( $stale, -24, null, true ), false );
		return $busy;
	}

	/**
	 * Whether the busy times come from Google now.
	 */
	public function reading(): bool {
		return $this->account->connected() && $this->account->get( 'busy' );
	}

	/**
	 * Whether an iCal address is the one of the calendar that is read through the API: such an
	 * address shows changes hours late, so a removed request would still block its time.
	 *
	 * @param string $url Address.
	 */
	public function is_own_feed( string $url ): bool {
		$cal = (string) $this->account->get( 'calendar' );
		if ( '' === $cal || ! preg_match( '~^https?://(www\.)?(calendar\.)?google\.com/calendar/ical/([^/]+)/~i', $url, $m ) ) {
			return false;
		}
		return 0 === strcasecmp( rawurldecode( $m[3] ), $cal );
	}

	/**
	 * Events this site made in Google, when they come back through the calendar's iCal address.
	 *
	 * @param bool   $own What the plugin knows already.
	 * @param string $uid UID of the event.
	 */
	public function is_own_event( bool $own, string $uid ): bool {
		global $wpdb;
		if ( $own || ! preg_match( '/@google\.com$/', $uid ) ) {
			return $own;
		}
		static $uids = null;
		if ( null === $uids ) {
			$uids = array_flip( $wpdb->get_col( "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_bkb_gcal_uid'" ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		return isset( $uids[ $uid ] ) || MetaEventLinks::known( $uid );
	}
}
