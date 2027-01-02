<?php
/**
 * Texts of the client history on WordPress.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Crm\CrmTexts;
use Shootbook\Crm\Stage;
use Shootbook\WordPress\Booking\BookingSummary;

/**
 * The history's texts, translated in the admin language.
 */
final class WordPressCrmTexts implements CrmTexts {

	/**
	 * Sets up the service.
	 *
	 * @param BookingSummary $summary Bookings as text.
	 * @param SiteProfile    $site    Language of the team.
	 */
	public function __construct( private readonly BookingSummary $summary, private readonly SiteProfile $site ) {
	}

	/**
	 * Name of a stage.
	 *
	 * @param Stage $stage The stage.
	 */
	public function stage( Stage $stage ): string {
		return match ( $stage ) {
			Stage::New       => __( 'New request', 'shootbook' ),
			Stage::Replied   => __( 'Replied', 'shootbook' ),
			Stage::Confirmed => __( 'Confirmed', 'shootbook' ),
			Stage::Prepaid   => __( 'Prepaid', 'shootbook' ),
			Stage::Done      => __( 'Done', 'shootbook' ),
			Stage::Photos    => __( 'Photos delivered', 'shootbook' ),
			Stage::Review    => __( 'Review asked', 'shootbook' ),
			Stage::Lost      => __( 'Lost', 'shootbook' ),
		};
	}

	/**
	 * One of the fixed texts.
	 *
	 * @param string $key Text key.
	 */
	public function text( string $key ): string {
		return match ( $key ) {
			'direct_visit'    => __( 'Direct visit', 'shootbook' ),
			'declined'        => __( 'Declined', 'shootbook' ),
			'confirmed_event' => __( 'Request confirmed', 'shootbook' ),
			'declined_event'  => __( 'Request declined', 'shootbook' ),
			'client_mailed'   => __( ', the client got an e-mail', 'shootbook' ),
			default           => $key,
		};
	}

	/**
	 * A request written out for the history.
	 *
	 * @param array<string, mixed> $booking The request.
	 */
	public function request( array $booking ): string {
		return $this->summary->text( $booking, $this->site->admin_language(), true ) . ( $booking['msg'] ? "\n\n" . __( 'Message:', 'shootbook' ) . "\n" . $booking['msg'] : '' );
	}
}
