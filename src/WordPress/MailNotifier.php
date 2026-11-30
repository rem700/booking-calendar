<?php
/**
 * E-mails about requests.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Booking\BookingStatus;
use Shootbook\Booking\Notifier;

/**
 * Sends the e-mails about requests (bkb_mail_team(), bkb_mail_client(), which go through the Mailer).
 */
final class MailNotifier implements Notifier {

	/**
	 * A notice to the team and a receipt to the client.
	 *
	 * @param int $id Request id.
	 */
	public function new_request( int $id ): void {
		bkb_mail_team( $id );
		bkb_mail_client( $id, 'ack' );
	}

	/**
	 * Writes to the client about a new status.
	 *
	 * @param int           $id     Request id.
	 * @param BookingStatus $status New status.
	 */
	public function status_changed( int $id, BookingStatus $status ): ?bool {
		if ( ! is_email( (string) get_post_meta( $id, '_bkb_email', true ) ) ) {
			return null;
		}
		return (bool) bkb_mail_client( $id, $status->value );
	}
}
