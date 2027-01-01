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
use Shootbook\Core\Api\ApiRequest;
use Shootbook\Core\Api\ApiResponse;
use Shootbook\Core\Api\Routes;

/**
 * POST /bk-booking/v1/request: checks what the form sent and hands it to SubmitBooking.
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
		$d = $this->read( $p );
		if ( $d instanceof ApiResponse ) {
			return $d;
		}
		if ( ! DateTime::createFromFormat( 'Y-m-d H:i', $d['date'] . ' ' . ( empty( $d['flex'] ) ? $d['time'] : '00:00' ), wp_timezone() ) ) {
			return ApiResponse::error( 'fields', 'fields', 422 );
		}
		[ $outcome ] = $this->submit->submit( $d, $p );
		if ( SubmitOutcome::Saved !== $outcome ) {
			return ApiResponse::error( $outcome->value, $outcome->value, $outcome->http_status() );
		}
		return ApiResponse::json( array( 'ok' => true ) );
	}

	/**
	 * The request's fields from what the form sent, checked against the settings.
	 *
	 * @param array<mixed> $p Parameters of the form.
	 * @return array<string, mixed>|ApiResponse The fields, or the error.
	 */
	private function read( array $p ) {
		// Spam traps: the hidden field must stay empty; the form must be open at least 4 seconds.
		if ( ! empty( $p['website'] ) || (int) ( $p['el'] ?? 0 ) < 4000 ) {
			return ApiResponse::error( 'spam', 'spam', 400 );
		}
		$lang   = in_array( $p['ui'] ?? '', bkb_langs(), true ) ? $p['ui'] : bkb_langs()[0];
		$form   = bkb_form( (string) ( $p['form'] ?? '' ) );
		$fields = (array) $form['fields'];
		$svc    = (string) ( $p['service'] ?? '' );
		$loc    = (string) ( $p['location'] ?? '' );
		$hours  = bkb_valid_duration( $p['hours'] ?? 0 );
		$err    = false;
		$in     = static fn( string $kind, string $id ): bool => (bool) bkb_form_items( $form, $kind, array( array( 'id' => $id ) ) );
		if ( bkb_cfg( 'services' ) && ( ! bkb_service( $svc ) || ! $in( 'services', $svc ) ) ) {
			$err = true;
		}
		if ( bkb_cfg( 'locations' ) && ( ! bkb_location( $loc ) || ! $in( 'locations', $loc ) ) ) {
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
			$pk    = $in( 'packages', $pack ) ? bkb_package_at( $pack, $loc ) : null;
			$hours = $pk ? (float) $pk['hours'] : null;
			$pack  = $pk ? (string) $pk['id'] : '';
		}
		$opts = array();
		foreach ( bkb_form_items( $form, 'options', bkb_options_for( $loc ) ) as $o ) {
			$v = (string) ( $p['opts'][ $o['id'] ] ?? '' );
			if ( 'choice' === $o['type'] ) {
				$ids = array_column( (array) $o['choices'], 'id' );
				$v   = in_array( $v, $ids, true ) ? $v : ( in_array( $o['default'], $ids, true ) ? $o['default'] : ( $ids[0] ?? '' ) );
			} else {
				$v = '1' === $v ? '1' : '0';
			}
			$opts[ $o['id'] ] = $v;
		}
		$slangs = array_column( (array) ( $fields['slang']['choices'] ?? array() ), 'id' );
		$d      = array(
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
			'form'     => $form['id'],
			'page'     => wp_validate_redirect( esc_url_raw( (string) ( $p['page'] ?? '' ) ), home_url( '/' ) ),
			'consent'  => ! empty( $p['consent'] ),
		);
		// Layout "request": a day without a time, inside the days the form takes requests for.
		$flex = 'request' === $form['layout'];
		if ( $flex ) {
			$d['time']        = '';
			$d['flex']        = '1';
			[ $first, $last ] = bkb_request_days();
			if ( $d['date'] < $first || $d['date'] > $last ) {
				$err = true;
			}
		}
		$extra        = bkb_clean_extra( $fields['custom'] ?? array(), $p['extra'] ?? array(), $svc, $loc );
		$d['extra']   = (array) $extra;
		$need_details = ! empty( $fields['details']['on'] ) && ! empty( $fields['details']['required'] );
		foreach ( array(
			'phone'   => 'phone',
			'message' => 'msg',
		) as $field => $key ) {
			if ( ! empty( $fields[ $field ]['on'] ) && ! empty( $fields[ $field ]['required'] ) && '' === trim( $d[ $key ] ) ) {
				$err = true;
			}
		}
		if ( $err || null === $hours || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d['date'] ) || ( ! $flex && ! preg_match( '/^\d{2}:\d{2}$/', $d['time'] ) ) || '' === $d['name'] || ! is_email( $d['email'] ) || ( $need_details && '' === trim( $d['details'] ) ) || ! $d['consent'] || null === $extra ) {
			return ApiResponse::error( 'fields', 'fields', 422 );
		}
		return $d;
	}
}
