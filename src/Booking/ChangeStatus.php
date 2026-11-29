<?php
/**
 * Confirming or declining a request.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Booking;

use Shootbook\Core\Hooks;

/**
 * Sets the answer to a request and writes to the client.
 */
final class ChangeStatus {

	/**
	 * Sets up the use case.
	 *
	 * @param BookingRepository $bookings Storage of requests.
	 * @param Notifier          $notifier E-mails.
	 * @param Hooks             $hooks    bkb_status_changed.
	 */
	public function __construct(
		private readonly BookingRepository $bookings,
		private readonly Notifier $notifier,
		private readonly Hooks $hooks
	) {
	}

	/**
	 * Confirms or declines.
	 *
	 * @param int           $id     Request id.
	 * @param BookingStatus $status Confirmed or declined.
	 * @return bool|null Whether the client's e-mail went out, or null when the client has no e-mail address.
	 */
	public function change( int $id, BookingStatus $status ): ?bool {
		$this->bookings->set_status( $id, $status );
		$sent = $this->notifier->status_changed( $id, $status );
		$this->hooks->action( 'bkb_status_changed', $id, $status->value );
		return $sent;
	}
}
