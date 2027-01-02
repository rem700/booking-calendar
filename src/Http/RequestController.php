<?php
/**
 * REST: sending a request.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Http;

use DateTime;
use Shootbook\Booking\RequestError;
use Shootbook\Booking\RequestReader;
use Shootbook\Booking\SubmitBooking;
use Shootbook\Booking\SubmitOutcome;
use Shootbook\Core\Api\ApiRequest;
use Shootbook\Core\Api\ApiResponse;
use Shootbook\Core\Api\Routes;
use Shootbook\Core\Clock;

/**
 * POST /bk-booking/v1/request: checks what the form sent and hands it to SubmitBooking.
 *
 * Errors the form knows: 400 bad or spam, 422 fields, 503 busy, 409 taken, 500 save.
 */
final class RequestController {

	/**
	 * Sets up the controller.
	 *
	 * @param RequestReader $reader Reads what the form sent.
	 * @param SubmitBooking $submit Saving a request.
	 * @param Clock         $clock  Time zone.
	 */
	public function __construct(
		private readonly RequestReader $reader,
		private readonly SubmitBooking $submit,
		private readonly Clock $clock
	) {
	}

	/**
	 * Adds the route.
	 *
	 * @param Routes $routes The API.
	 */
	public function register_routes( Routes $routes ): void {
		$routes->add( 'POST', '/request', array( $this, 'handle' ) );
	}

	/**
	 * Handles the form.
	 *
	 * @param ApiRequest $r The request.
	 */
	public function handle( ApiRequest $r ): ApiResponse {
		$p = $r->json();
		if ( ! is_array( $p ) ) {
			return ApiResponse::error( 'bad', 'bad', 400 );
		}
		$d = $this->reader->read( $p );
		if ( $d instanceof RequestError ) {
			return ApiResponse::error( $d->value, $d->value, $d->http_status() );
		}
		if ( ! DateTime::createFromFormat( 'Y-m-d H:i', $d['date'] . ' ' . ( empty( $d['flex'] ) ? $d['time'] : '00:00' ), $this->clock->timezone() ) ) {
			return ApiResponse::error( 'fields', 'fields', 422 );
		}
		[ $outcome ] = $this->submit->submit( $d, $p );
		if ( SubmitOutcome::Saved !== $outcome ) {
			return ApiResponse::error( $outcome->value, $outcome->value, $outcome->http_status() );
		}
		return ApiResponse::json( array( 'ok' => true ) );
	}
}
