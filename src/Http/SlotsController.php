<?php
/**
 * REST: free start times.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Http;

use Shootbook\Catalog\Catalog;
use Shootbook\Core\Api\ApiRequest;
use Shootbook\Core\Api\ApiResponse;
use Shootbook\Core\Api\Routes;
use Shootbook\Schedule\Slots;

/**
 * GET /bk-booking/v1/slots?month=2026-12&h=2&loc=studio[&pack=id]
 */
final class SlotsController {

	/**
	 * Sets up the controller.
	 *
	 * @param Slots   $slots   Free times.
	 * @param Catalog $catalog Locations and packages.
	 */
	public function __construct(
		private readonly Slots $slots,
		private readonly Catalog $catalog
	) {
	}

	/**
	 * Adds the route.
	 *
	 * @param Routes $routes The API.
	 */
	public function register_routes( Routes $routes ): void {
		$routes->add( 'GET', '/slots', array( $this, 'handle' ) );
	}

	/**
	 * Free start times of a month.
	 *
	 * @param ApiRequest $r The request.
	 */
	public function handle( ApiRequest $r ): ApiResponse {
		$ym = (string) $r->param( 'month' );
		if ( ! preg_match( '/^\d{4}-\d{2}$/', $ym ) ) {
			return ApiResponse::error( 'bad', 'month', 400 );
		}
		$loc = (string) $r->param( 'loc' );
		$loc = $this->catalog->location( $loc ) ? $loc : '';
		$pk  = $this->catalog->package_at( (string) $r->param( 'pack' ), $loc );
		$h   = $pk ? (float) $pk['hours'] : $this->slots->schedule()->valid_duration( $r->param( 'h' ) );
		$h   = null === $h ? $this->slots->schedule()->durations()[0] : $h;
		return ApiResponse::json( array( 'slots' => (object) $this->slots->month( $ym, $h, $loc ) ), 200, array( 'Cache-Control' => 'no-store' ) );
	}
}
