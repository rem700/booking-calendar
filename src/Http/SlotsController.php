<?php
/**
 * REST: free start times.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Http;

use Shootbook\Schedule\Slots;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * GET /wp-json/bk-booking/v1/slots?month=2026-12&h=2&loc=studio[&pack=id]
 */
final class SlotsController {

	public const NAMESPACE = 'bk-booking/v1';

	/**
	 * Sets up the controller.
	 *
	 * @param Slots $slots Free times.
	 */
	public function __construct( private readonly Slots $slots ) {
	}

	/**
	 * Adds the route.
	 */
	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/slots',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => array( $this, 'handle' ),
			)
		);
	}

	/**
	 * Free start times of a month.
	 *
	 * @param WP_REST_Request $r The request.
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $r
	 * @return WP_REST_Response|WP_Error
	 */
	public function handle( WP_REST_Request $r ) {
		$ym = (string) $r->get_param( 'month' );
		if ( ! preg_match( '/^\d{4}-\d{2}$/', $ym ) ) {
			return new WP_Error( 'bad', 'month', array( 'status' => 400 ) );
		}
		$loc = (string) $r->get_param( 'loc' );
		$loc = bkb_location( $loc ) ? $loc : '';
		$pk  = bkb_package_at( (string) $r->get_param( 'pack' ), $loc );
		$h   = $pk ? (float) $pk['hours'] : $this->slots->schedule()->valid_duration( $r->get_param( 'h' ) );
		$h   = null === $h ? $this->slots->schedule()->durations()[0] : $h;
		$res = rest_ensure_response( array( 'slots' => (object) $this->slots->month( $ym, $h, $loc ) ) );
		$res->header( 'Cache-Control', 'no-store' );
		return $res;
	}
}
