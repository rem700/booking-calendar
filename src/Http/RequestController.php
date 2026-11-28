<?php
/**
 * REST: sending a request.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Http;

use DateTime;
use Shootbook\Booking\SubmitBooking;
use Shootbook\Booking\SubmitOutcome;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * POST /wp-json/bk-booking/v1/request: checks what the form sent and hands it to SubmitBooking.
 *
 * Errors the form knows: 400 bad or spam, 422 fields, 503 busy, 409 taken, 500 save.
 */
final class RequestController {

	/**
	 * Sets up the controller.
	 *
	 * @param SubmitBooking $submit Saving a request.
	 */
	public function __construct( private readonly SubmitBooking $submit ) {
	}

	/**
	 * Adds the route.
	 */
	public function register_routes(): void {
		register_rest_route(
			SlotsController::NAMESPACE,
			'/request',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => array( $this, 'handle' ),
			)
		);
	}

	/**
	 * Handles the form.
	 *
	 * @param WP_REST_Request $r The request.
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $r
	 * @return WP_REST_Response|WP_Error
	 */
	public function handle( WP_REST_Request $r ) {
		$p = $r->get_json_params();
		if ( ! is_array( $p ) ) {
			return new WP_Error( 'bad', 'bad', array( 'status' => 400 ) );
		}
		$d = $this->read( $p );
		if ( $d instanceof WP_Error ) {
			return $d;
		}
		if ( ! DateTime::createFromFormat( 'Y-m-d H:i', $d['date'] . ' ' . $d['time'], wp_timezone() ) ) {
			return new WP_Error( 'fields', 'fields', array( 'status' => 422 ) );
		}
		[ $outcome ] = $this->submit->submit( $d, $p );
		if ( SubmitOutcome::Saved !== $outcome ) {
			return new WP_Error( $outcome->value, $outcome->value, array( 'status' => $outcome->http_status() ) );
		}
		return rest_ensure_response( array( 'ok' => true ) );
	}

	/**
	 * The request's fields from what the form sent, checked against the settings.
	 *
	 * @param array<mixed> $p Parameters of the form.
	 * @return array<string, mixed>|WP_Error
	 */
	private function read( array $p ) {
		// Spam traps: the hidden field must stay empty; the form must be open at least 4 seconds.
		if ( ! empty( $p['website'] ) || (int) ( $p['el'] ?? 0 ) < 4000 ) {
			return new WP_Error( 'spam', 'spam', array( 'status' => 400 ) );
		}
		$lang   = in_array( $p['ui'] ?? '', bkb_langs(), true ) ? $p['ui'] : bkb_langs()[0];
		$fields = (array) bkb_cfg( 'fields' );
		$svc    = (string) ( $p['service'] ?? '' );
		$loc    = (string) ( $p['location'] ?? '' );
		$hours  = bkb_valid_duration( $p['hours'] ?? 0 );
		$err    = false;
		if ( bkb_cfg( 'services' ) && ! bkb_service( $svc ) ) {
			$err = true;
		}
		if ( bkb_cfg( 'locations' ) && ! bkb_location( $loc ) ) {
			$err = true;
		}
		if ( ! bkb_cfg( 'services' ) ) {
			$svc = '';
		}
		if ( ! bkb_cfg( 'locations' ) ) {
			$loc = '';
		}
		// A package sets the length itself.
		$pack = (string) ( $p['pack'] ?? '' );
		if ( '' !== $pack ) {
			$pk    = bkb_package_at( $pack, $loc );
			$hours = $pk ? (float) $pk['hours'] : null;
			$pack  = $pk ? (string) $pk['id'] : '';
		}
		$opts = array();
		foreach ( bkb_options_for( $loc ) as $o ) {
			$v = (string) ( $p['opts'][ $o['id'] ] ?? '' );
			if ( 'choice' === $o['type'] ) {
				$ids = array_column( (array) $o['choices'], 'id' );
				$v   = in_array( $v, $ids, true ) ? $v : ( in_array( $o['default'], $ids, true ) ? $o['default'] : ( $ids[0] ?? '' ) );
			} else {
				$v = '1' === $v ? '1' : '0';
			}
			$opts[ $o['id'] ] = $v;
		}
		$slangs       = array_column( (array) ( $fields['slang']['choices'] ?? array() ), 'id' );
		$d            = array(
			'date'     => (string) ( $p['date'] ?? '' ),
			'time'     => (string) ( $p['time'] ?? '' ),
			'service'  => $svc,
			'location' => $loc,
			'hours'    => $hours,
			'pack'     => $pack,
			'opts'     => $opts,
			'price'    => bkb_clean( $p['price'] ?? '', 60 ),
			'name'     => bkb_clean( $p['name'] ?? '', 100 ),
			'email'    => sanitize_email( (string) ( $p['email'] ?? '' ) ),
			'phone'    => ! empty( $fields['phone']['on'] ) ? bkb_clean( $p['phone'] ?? '', 100 ) : '',
			'details'  => ! empty( $fields['details']['on'] ) ? mb_substr( sanitize_textarea_field( (string) ( $p['details'] ?? '' ) ), 0, 1000 ) : '',
			'slang'    => ( ! empty( $fields['slang']['on'] ) && in_array( $p['slang'] ?? '', $slangs, true ) ) ? $p['slang'] : '',
			'msg'      => ! empty( $fields['message']['on'] ) ? mb_substr( sanitize_textarea_field( (string) ( $p['msg'] ?? '' ) ), 0, 1500 ) : '',
			'ui'       => $lang,
			'page'     => wp_validate_redirect( esc_url_raw( (string) ( $p['page'] ?? '' ) ), home_url( '/' ) ),
			'consent'  => ! empty( $p['consent'] ),
		);
		$need_details = ! empty( $fields['details']['on'] ) && ! empty( $fields['details']['required'] );
		if ( $err || null === $hours || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d['date'] ) || ! preg_match( '/^\d{2}:\d{2}$/', $d['time'] ) || '' === $d['name'] || ! is_email( $d['email'] ) || ( $need_details && '' === trim( $d['details'] ) ) || ! $d['consent'] ) {
			return new WP_Error( 'fields', 'fields', array( 'status' => 422 ) );
		}
		return $d;
	}
}
