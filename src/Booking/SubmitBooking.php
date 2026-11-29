<?php
/**
 * Sending a request from the form.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Booking;

use DateTimeImmutable;
use Shootbook\Core\Clock;
use Shootbook\Core\Hooks;
use Shootbook\Pricing\MoneyFormat;
use Shootbook\Pricing\Prices;
use Shootbook\Schedule\Slots;

/**
 * Saves a checked request if its time is still free, then tells the team and the client.
 */
final class SubmitBooking {

	/**
	 * Sets up the use case.
	 *
	 * @param BookingRepository $bookings Storage of requests.
	 * @param Slots             $slots    Free times.
	 * @param Prices            $prices   Prices from the settings.
	 * @param MoneyFormat       $money    Price as text.
	 * @param Lock              $lock     One request at a time.
	 * @param Notifier          $notifier E-mails.
	 * @param Hooks             $hooks    bkb_request_data and bkb_request_saved.
	 * @param Clock             $clock    Time zone.
	 */
	public function __construct(
		private readonly BookingRepository $bookings,
		private readonly Slots $slots,
		private readonly Prices $prices,
		private readonly MoneyFormat $money,
		private readonly Lock $lock,
		private readonly Notifier $notifier,
		private readonly Hooks $hooks,
		private readonly Clock $clock
	) {
	}

	/**
	 * Saves the request.
	 *
	 * @param array<string, mixed> $data   Checked fields: date, time, service, location, hours, pack, opts, price, name, email and the rest.
	 * @param array<mixed>         $params What the form sent, for the bkb_request_data filter.
	 * @return array{0: SubmitOutcome, 1: int|null} The outcome and the new request's id.
	 */
	public function submit( array $data, array $params ): array {
		$start = DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $data['date'] . ' ' . $data['time'], $this->clock->timezone() );
		if ( ! $start ) {
			return array( SubmitOutcome::Taken, null );
		}
		$hours = (float) $data['hours'];
		if ( ! $this->lock->acquire() ) {
			return array( SubmitOutcome::Busy, null );
		}
		try {
			// The chosen time must still be offered.
			$month = $this->slots->month( $start->format( 'Y-m' ), $hours, (string) $data['location'] );
			if ( empty( $month[ $data['date'] ] ) || ! in_array( $data['time'], $month[ $data['date'] ], true ) ) {
				return array( SubmitOutcome::Taken, null );
			}
			// A price from the settings is worked out here, not taken from the browser.
			$amount = $this->prices->amount( (string) $data['service'], $hours, (array) $data['opts'], (string) $data['pack'] );
			if ( null !== $amount ) {
				$data['price'] = $this->money->format( $amount );
			}
			$service = (string) $data['service'];
			$data    = (array) $this->hooks->filter( 'bkb_request_data', $data, $params );
			$s       = $start->getTimestamp();
			$id      = $this->bookings->create( $data, $s, $s + $this->slots->schedule()->block_seconds( $hours ), $service );
		} finally {
			$this->lock->release();
		}
		if ( null === $id ) {
			return array( SubmitOutcome::NotSaved, null );
		}
		$this->notifier->new_request( $id );
		$this->hooks->action( 'bkb_request_saved', $id, $this->bookings->get( $id ) );
		return array( SubmitOutcome::Saved, $id );
	}
}
