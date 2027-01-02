<?php
/**
 * Bookings as iCal.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Booking;

use Shootbook\Booking\BookingRepository;
use Shootbook\Calendar\IcsWriter;
use Shootbook\Catalog\Catalog;
use Shootbook\Core\Hooks;
use Shootbook\Core\Settings;
use Shootbook\WordPress\SiteProfile;

/**
 * Events for the calendar feed and the .ics file attached to the client's e-mail.
 */
final class BookingIcs {

	/**
	 * Sets up the service.
	 *
	 * @param Settings          $settings The settings.
	 * @param BookingSummary    $summary  Bookings as text.
	 * @param Catalog           $catalog  Services, locations, packages and options.
	 * @param SiteProfile       $site     Name, addresses and languages of the site.
	 * @param BookingRepository $bookings The requests.
	 * @param Hooks             $hooks    The public hooks.
	 */
	public function __construct(
		private readonly Settings $settings,
		private readonly BookingSummary $summary,
		private readonly Catalog $catalog,
		private readonly SiteProfile $site,
		private readonly BookingRepository $bookings,
		private readonly Hooks $hooks
	) {
	}

	/**
	 * The same UID in the feed and in the client's file, so a calendar app sees one event.
	 *
	 * @param int $id Booking id.
	 */
	public static function uid( int $id ): string {
		return 'shootbook-' . (int) $id . '@' . wp_parse_url( home_url(), PHP_URL_HOST );
	}

	/**
	 * Whether a UID belongs to a booking of this site (such events are not busy time from outside).
	 *
	 * @param string $uid UID of the event.
	 */
	public static function is_own_uid( string $uid ): bool {
		return 1 === preg_match( '/^shootbook-\d+@' . preg_quote( (string) wp_parse_url( home_url(), PHP_URL_HOST ), '/' ) . '$/', (string) $uid );
	}

	/**
	 * Whether an event of a calendar feed is one of this site's bookings, sent there by the feed or by Google sync.
	 *
	 * @param string $uid UID of the event.
	 */
	public function is_own( string $uid ): bool {
		return '' !== (string) $uid && (bool) $this->hooks->filter( 'bkb_is_own_event', self::is_own_uid( $uid ), (string) $uid );
	}

	/**
	 * One VEVENT.
	 *
	 * @param array<string, mixed> $b      The booking.
	 * @param string               $title  SUMMARY.
	 * @param string               $text   DESCRIPTION.
	 * @param bool                 $cancel Write it as cancelled.
	 * @return list<string>
	 */
	public function event( array $b, string $title, string $text, bool $cancel = false ): array {
		$fmt  = fn( $ts ) => gmdate( 'Ymd\THis\Z', (int) $ts );
		$loc  = $this->catalog->location( (string) $b['location'] );
		$post = get_post( (int) $b['id'] );
		$mod  = $post ? strtotime( $post->post_modified_gmt . ' UTC' ) : time();
		$l    = array(
			'BEGIN:VEVENT',
			'UID:' . self::uid( (int) $b['id'] ),
			'DTSTAMP:' . $fmt( time() ),
			'LAST-MODIFIED:' . $fmt( max( $mod, (int) get_post_meta( (int) $b['id'], '_bkb_moved', true ) ) ),
			// A later file must win over an earlier one: the sequence grows with every change of time or status.
			'SEQUENCE:' . (int) get_post_meta( (int) $b['id'], '_bkb_seq', true ),
			'DTSTART:' . $fmt( $b['start'] ),
			'DTEND:' . $fmt( $b['end'] ),
			'SUMMARY:' . IcsWriter::escape( $title ),
			'DESCRIPTION:' . IcsWriter::escape( $text ),
		);
		if ( ! empty( $loc['address'] ) ) {
			$l[] = 'LOCATION:' . IcsWriter::escape( (string) $loc['address'] );
		}
		$l[] = 'STATUS:' . ( $cancel ? 'CANCELLED' : ( 'confirmed' === $b['status'] ? 'CONFIRMED' : 'TENTATIVE' ) );
		$l[] = 'END:VEVENT';
		return $l;
	}

	/**
	 * A calendar with the events.
	 *
	 * @param array<list<string>> $events The events.
	 * @param string              $method PUBLISH or CANCEL.
	 * @param string              $name   Name of the calendar.
	 */
	public static function calendar( array $events, string $method = 'PUBLISH', string $name = '' ): string {
		return IcsWriter::calendar( (array) $events, (string) $method, (string) $name, BKB_VER );
	}

	/**
	 * A file for the client's e-mail: the booking when it is confirmed, a cancellation when a
	 * booking that was confirmed is declined. Returns a path to attach, or ''.
	 *
	 * @param int    $id   Booking id.
	 * @param string $type Kind of the e-mail.
	 * @param string $lang Language code.
	 */
	public function client_file( int $id, string $type, string $lang ): string {
		$b = $this->bookings->get( (int) $id );
		if ( 'confirmed' === $type ) {
			$cancel = false;
		} elseif ( 'declined' === $type && get_post_meta( $id, '_bkb_ics_sent', true ) ) {
			$cancel = true;
		} else {
			return '';
		}
		if ( ! $this->hooks->filter( 'bkb_client_ics', true, $b, $type ) ) {
			return '';
		}
		$svc  = $b['service'] ? ' — ' . $this->catalog->service_label( $b['service'], $lang ) : '';
		$text = $this->summary->text( $b, $lang ) . "\n\n" . trim( $this->settings->get( 'contact' ) . "\n" . $this->site->reply_to() );
		$ics  = self::calendar( array( $this->event( $b, $this->site->name() . $svc, $text, $cancel ) ), $cancel ? 'CANCEL' : 'PUBLISH' );
		$dir  = trailingslashit( get_temp_dir() ) . 'bkb-' . wp_generate_password( 12, false );
		if ( ! wp_mkdir_p( $dir ) ) {
			return '';
		}
		$file = $dir . '/booking.ics';
		if ( false === file_put_contents( $file, $ics ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			return '';
		}
		if ( $cancel ) {
			delete_post_meta( $id, '_bkb_ics_sent' );
		} else {
			update_post_meta( $id, '_bkb_ics_sent', 1 );
		}
		return $file;
	}

	/**
	 * Removes the file after the e-mail is sent.
	 *
	 * @param string $file Full path of the file, or an empty string.
	 */
	public static function remove_file( string $file ): void {
		if ( $file && file_exists( $file ) ) {
			wp_delete_file( $file );
			@rmdir( dirname( $file ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
		}
	}
}
