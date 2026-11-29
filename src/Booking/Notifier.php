<?php
/**
 * E-mails about requests.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Booking;

/**
 * Tells the team and the client what happened to a request.
 */
interface Notifier {

	/**
	 * A new request: a notice to the team and a receipt to the client.
	 *
	 * @param int $id Request id.
	 */
	public function new_request( int $id ): void;

	/**
	 * Writes to the client about a new status.
	 *
	 * @param int           $id     Request id.
	 * @param BookingStatus $status New status.
	 * @return bool|null Whether the e-mail went out, or null when the client has no e-mail address.
	 */
	public function status_changed( int $id, BookingStatus $status ): ?bool;
}
