<?php
/**
 * Bookings as Google events.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Google;

use Shootbook\Booking\BookingRepository;
use Shootbook\Calendar\Google\EventSource;
use Shootbook\Catalog\Catalog;
use Shootbook\Core\Hooks;
use Shootbook\WordPress\Booking\BookingSummary;
use Shootbook\WordPress\OptionGoogleAccount;

/**
 * What of a request goes to Google. The bkb_gcal_event filter can change it.
 */
final class BookingEvents implements EventSource {

	/**
	 * Sets up the service.
	 *
	 * @param OptionGoogleAccount $account  The Google account of the site.
	 * @param BookingSummary      $summary  Bookings as text.
	 * @param Catalog             $catalog  Services, locations, packages and options.
	 * @param BookingRepository   $bookings The requests.
	 * @param Hooks               $hooks    The public hooks.
	 */
	public function __construct(
		private readonly OptionGoogleAccount $account,
		private readonly BookingSummary $summary,
		private readonly Catalog $catalog,
		private readonly BookingRepository $bookings,
		private readonly Hooks $hooks
	) {
	}

	/**
	 * Whether a booking should be in Google now.
	 *
	 * @param int $id Booking ID.
	 */
	public function wants( int $id ): bool {
		$post = get_post( $id );
		if ( ! $post || 'bk_booking' !== $post->post_type || 'publish' !== $post->post_status ) {
			return false;
		}
		$s = (string) get_post_meta( $id, '_bkb_status', true );
		return 'confirmed' === $s || ( 'pending' === $s && $this->account->get( 'pending' ) );
	}

	/**
	 * The event of the booking.
	 *
	 * @param int $id Booking ID.
	 * @return array<string, mixed>
	 */
	public function body( int $id ): array {
		$b    = $this->bookings->get( (int) $id );
		$loc  = $this->catalog->location( (string) $b['location'] );
		$wait = 'confirmed' !== $b['status'];
		$tz   = wp_timezone_string();
		$when = function ( $ts ) use ( $tz ) {
			$d = array( 'dateTime' => wp_date( 'c', (int) $ts ) );
			if ( preg_match( '~^[A-Za-z]+/~', $tz ) ) {
				$d['timeZone'] = $tz;
			}
			return $d;
		};
		$body = array(
			'summary'            => ( $wait ? '? ' : '' ) . $this->summary->team_title( $b ),
			'description'        => ( $wait ? __( 'Waiting for an answer.', 'shootbook' ) . "\n\n" : '' ) . $this->summary->team_text( $b ),
			'location'           => (string) ( $loc['address'] ?? '' ),
			'start'              => $when( $b['start'] ),
			'end'                => $when( $b['end'] ),
			'status'             => $wait ? 'tentative' : 'confirmed',
			'transparency'       => 'opaque',
			'extendedProperties' => array(
				'private' => array(
					'shootbook' => (string) $id,
					'site'      => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
				),
			),
		);
		return (array) $this->hooks->filter( 'bkb_gcal_event', $body, $b );
	}
}
