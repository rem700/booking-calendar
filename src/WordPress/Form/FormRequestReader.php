<?php
/**
 * What the form on the page sent.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Form;

use Shootbook\Booking\RequestError;
use Shootbook\Booking\RequestReader;
use Shootbook\Catalog\Catalog;
use Shootbook\Core\Settings;
use Shootbook\Schedule\Slots;
use Shootbook\WordPress\Settings\Clean;
use Shootbook\WordPress\SiteProfile;

/**
 * Reads a request of the form: checks it against the settings and cleans the texts.
 */
final class FormRequestReader implements RequestReader {

	/**
	 * Sets up the service.
	 *
	 * @param Settings    $settings The settings.
	 * @param Catalog     $catalog  Services, locations, packages and options.
	 * @param Slots       $slots    Lengths of a booking.
	 * @param Forms       $forms    The forms.
	 * @param FormConfig  $config   Days a request may ask for.
	 * @param SiteProfile $site     Languages.
	 */
	public function __construct(
		private readonly Settings $settings,
		private readonly Catalog $catalog,
		private readonly Slots $slots,
		private readonly Forms $forms,
		private readonly FormConfig $config,
		private readonly SiteProfile $site
	) {
	}

	/**
	 * The request's fields from what the form sent, checked against the settings.
	 *
	 * @param array<mixed> $p Parameters of the form.
	 * @return array<string, mixed>|RequestError The fields, or what is wrong.
	 */
	public function read( array $p ): array|RequestError {
		// Spam traps: the hidden field must stay empty; the form must be open at least 4 seconds.
		if ( ! empty( $p['website'] ) || (int) ( $p['el'] ?? 0 ) < 4000 ) {
			return RequestError::Spam;
		}
		$lang   = in_array( $p['ui'] ?? '', $this->site->languages(), true ) ? $p['ui'] : $this->site->languages()[0];
		$form   = $this->forms->find( (string) ( $p['form'] ?? '' ) );
		$fields = (array) $form['fields'];
		$svc    = (string) ( $p['service'] ?? '' );
		$loc    = (string) ( $p['location'] ?? '' );
		$hours  = $this->slots->schedule()->valid_duration( $p['hours'] ?? 0 );
		$err    = false;
		$in     = static fn( string $kind, string $id ): bool => (bool) Forms::items( $form, $kind, array( array( 'id' => $id ) ) );
		if ( $this->settings->get( 'services' ) && ( ! $this->catalog->service( $svc ) || ! $in( 'services', $svc ) ) ) {
			$err = true;
		}
		if ( $this->settings->get( 'locations' ) && ( ! $this->catalog->location( $loc ) || ! $in( 'locations', $loc ) ) ) {
			$err = true;
		}
		if ( ! $this->settings->get( 'services' ) ) {
			$svc = '';
		}
		if ( ! $this->settings->get( 'locations' ) ) {
			$loc = '';
		}
		// A package sets the length itself.
		$pack = (string) ( $p['pack'] ?? '' );
		if ( '' !== $pack ) {
			$pk    = $in( 'packages', $pack ) ? $this->catalog->package_at( $pack, $loc ) : null;
			$hours = $pk ? (float) $pk['hours'] : null;
			$pack  = $pk ? (string) $pk['id'] : '';
		}
		$opts = array();
		foreach ( Forms::items( $form, 'options', $this->catalog->options_for( $loc ) ) as $o ) {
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
			'price'    => Clean::line( $p['price'] ?? '', 60 ),
			'name'     => Clean::line( $p['name'] ?? '', 100 ),
			'email'    => sanitize_email( (string) ( $p['email'] ?? '' ) ),
			'phone'    => ! empty( $fields['phone']['on'] ) ? Clean::line( $p['phone'] ?? '', 100 ) : '',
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
			[ $first, $last ] = $this->config->request_days();
			if ( $d['date'] < $first || $d['date'] > $last ) {
				$err = true;
			}
		}
		$extra        = AnswerCleaner::clean( $fields['custom'] ?? array(), $p['extra'] ?? array(), $svc, $loc );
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
			return RequestError::Fields;
		}
		return $d;
	}
}
