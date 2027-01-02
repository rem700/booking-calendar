<?php
/**
 * Calendar feeds (iCal) with busy time.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Calendar\IcsReader;
use Shootbook\Core\Http\HttpRequest;
use Shootbook\Core\Settings;

/**
 * Downloads the calendars from the settings and keeps them for 5 minutes. Reading is in Shootbook\Calendar\IcsReader.
 */
final class IcsFeeds {

	/**
	 * Sets up the service.
	 *
	 * @param Settings    $settings The settings.
	 * @param RemoteCalls $remote   Calls to other servers.
	 */
	public function __construct(
		private readonly Settings $settings,
		private readonly RemoteCalls $remote
	) {
	}

	/**
	 * Addresses of the calendars.
	 *
	 * @return array<int, string>
	 */
	public function urls(): array {
		return array_filter( array_map( 'trim', explode( "\n", (string) $this->settings->get( 'ics' ) ) ) );
	}

	/**
	 * The calendar as text; the last good copy when it cannot be downloaded.
	 *
	 * @param string $url Address.
	 */
	public function fetch( string $url ): string {
		if ( ! $url ) {
			return '';
		}
		$key    = 'bkb_ics_' . md5( $url );
		$cached = get_transient( $key );
		if ( false !== $cached ) {
			return (string) $cached;
		}
		$res = $this->remote->send( new HttpRequest( 'GET', $url, array(), null, 15, true ) );
		if ( is_wp_error( $res ) || 200 !== $res->status ) {
			return (string) get_option( $key . '_stale', '' );
		}
		$body = $res->body;
		set_transient( $key, $body, 5 * MINUTE_IN_SECONDS );
		update_option( $key . '_stale', $body, false );
		return $body;
	}

	/**
	 * Busy intervals of a calendar within a window: array( start, end, 'uid' => UID ).
	 *
	 * @param string $ics  The calendar.
	 * @param int    $from Start, Unix time.
	 * @param int    $to   End, Unix time.
	 * @return list<array<int|string, mixed>>
	 */
	public static function busy( string $ics, int $from, int $to ): array {
		return ( new IcsReader( wp_timezone() ) )->busy( (string) $ics, (int) $from, (int) $to );
	}
}
