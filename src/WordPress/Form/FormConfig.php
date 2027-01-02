<?php
/**
 * What the script of the form gets.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Form;

use DateTimeImmutable;
use Shootbook\Core\Labels;
use Shootbook\Core\Settings;
use Shootbook\Form\Layout;
use Shootbook\Form\Look;
use Shootbook\Schedule\Slots;
use Shootbook\Texts\FormTexts;
use Shootbook\WordPress\SiteProfile;

/**
 * Everything the form needs, in the language of the page (window.BKB).
 */
final class FormConfig {

	/**
	 * Sets up the service.
	 *
	 * @param Settings    $settings The settings.
	 * @param Forms       $forms    The forms.
	 * @param FormTexts   $texts    Texts of the form and the e-mails.
	 * @param SiteProfile $site     Name, addresses and languages of the site.
	 * @param Slots       $slots    Free times.
	 */
	public function __construct(
		private readonly Settings $settings,
		private readonly Forms $forms,
		private readonly FormTexts $texts,
		private readonly SiteProfile $site,
		private readonly Slots $slots
	) {
	}

	/**
	 * Everything the form needs, in the page language.
	 *
	 * @param string $lang Language code.
	 * @param mixed  $form Code of the form, '' for the main one.
	 * @return array<string, mixed>
	 */
	public function for_page( string $lang, mixed $form = '' ): array {
		$t  = $this->texts->in( $lang );
		$c  = $this->settings->all();
		$fm = $this->forms->find( $form );
		// The texts only this form has.
		$t = array_merge( $t, array_filter( (array) ( $fm['texts'][ $lang ] ?? array() ), 'is_string' ) );
		// The form's own button text, if it has one in this language.
		$own_submit = trim( (string) ( $fm['style']['submit'][ $lang ] ?? '' ) );
		if ( '' !== $own_submit ) {
			$t['submit'] = $own_submit;
		}
		$lab = fn( $x ) => array(
			'id'     => (string) $x['id'],
			'label'  => Labels::pick( $x['label'] ?? array(), $lang, (string) $x['id'] ),
			'labels' => (array) ( $x['label'] ?? array() ),
		);
		// A service or a location with what its card shows.
		$card = fn( $x ) => $lab( $x ) + array(
			'desc'  => Labels::pick( $x['desc'] ?? array(), $lang ),
			'image' => (string) ( $x['image'] ?? '' ),
		);
		$look = Look::clean( (array) $fm['style'] );
		$opts = array();
		foreach ( Forms::items( $fm, 'options', $c['options'] ) as $o ) {
			$opts[] = array_merge(
				$lab( $o ),
				array(
					'type'      => $o['type'],
					'note'      => Labels::pick( $o['note'] ?? array(), $lang ),
					'default'   => (string) $o['default'],
					'locations' => array_values( (array) $o['locations'] ),
					'choices'   => array_map(
						fn( $ch ) => $lab( $ch ) + array( 'price' => (float) ( $ch['price'] ?? 0 ) ),
						(array) $o['choices']
					),
					'price'     => (float) ( $o['price'] ?? 0 ),
					'per_hour'  => ! empty( $o['per_hour'] ),
				)
			);
		}
		$f      = (array) $fm['fields'];
		$slangs = array();
		foreach ( (array) ( $f['slang']['choices'] ?? array() ) as $ch ) {
			if ( ! in_array( $lang, (array) ( $ch['hide'] ?? array() ), true ) ) {
				$slangs[] = $lab( $ch );
			}
		}
		$ids = array_column( $slangs, 'id' );
		return array(
			'lang'      => $lang,
			'form'      => $fm['id'],
			'layout'    => $fm['layout'],
			'theme'     => $look['theme'],
			'sections'  => $fm['sections'],
			'rows'      => $fm['rows'],
			'choices'   => $look['choices'],
			'showPrice' => $look['price'],
			'thanks'    => (string) ( $fm['thanks'][ $lang ] ?? '' ),
			'days'      => 'request' === $fm['layout'] ? $this->request_days() : null,
			'api'       => esc_url_raw( rest_url( 'bk-booking/v1/' ) ),
			't'         => $t,
			'privacy'   => $this->site->privacy_url( $lang ),
			'services'  => array_map( fn( $s ) => $card( $s ) + array( 'price' => (float) ( $s['price'] ?? 0 ) ), Forms::items( $fm, 'services', $c['services'] ) ),
			'money'     => array(
				'currency' => (string) ( $c['price']['currency'] ?? '' ),
				'before'   => ! empty( $c['price']['before'] ),
				'dec'      => $GLOBALS['wp_locale']->number_format['decimal_point'] ?? '.',
				'thou'     => $GLOBALS['wp_locale']->number_format['thousands_sep'] ?? ' ',
			),
			'locations' => array_map( $card, Forms::items( $fm, 'locations', $c['locations'] ) ),
			'packages'  => array_map(
				fn( $x ) => $lab( $x ) + array(
					'hours'     => (float) $x['hours'],
					'price'     => (float) ( $x['price'] ?? 0 ),
					'locations' => array_values( (array) ( $x['locations'] ?? array() ) ),
				),
				Forms::items( $fm, 'packages', $c['packages'] )
			),
			'options'   => $opts,
			'rules'     => array_map( fn( $r ) => array_diff_key( $r, array( 'name' => 1 ) ), (array) ( $c['price_rules'] ?? array() ) ),
			'durations' => $this->slots->schedule()->durations(),
			'duration'  => $this->slots->schedule()->valid_duration( $c['schedule']['default_duration'] ) ?? $this->slots->schedule()->durations()[0],
			'prep'      => (int) $c['schedule']['prep'],
			'fields'    => array(
				'phone'   => ! empty( $f['phone']['on'] ),
				'details' => array(
					'on'          => ! empty( $f['details']['on'] ),
					'required'    => ! empty( $f['details']['required'] ),
					'label'       => Labels::pick( $f['details']['label'] ?? array(), $lang, (string) $t['details'] ),
					'placeholder' => Labels::pick( $f['details']['placeholder'] ?? array(), $lang ),
				),
				'message' => ! empty( $f['message']['on'] ),
				'slang'   => ! empty( $f['slang']['on'] ) && $slangs ? $slangs : array(),
				'custom'  => array_map(
					fn( $x ) => array(
						'id'          => (string) $x['id'],
						'type'        => (string) $x['type'],
						'label'       => Labels::pick( $x['label'], $lang, (string) $x['id'] ),
						'placeholder' => Labels::pick( $x['placeholder'], $lang ),
						'required'    => ! empty( $x['required'] ),
						'choices'     => array_map( $lab, (array) $x['choices'] ),
						'services'    => (array) ( $x['services'] ?? array() ),
						'locations'   => (array) ( $x['locations'] ?? array() ),
					),
					(array) ( $f['custom'] ?? array() )
				),
				'list'    => self::fields( $f, $t, $lang ),
			),
			'slang'     => in_array( $lang, $ids, true ) ? $lang : ( in_array( 'en', $ids, true ) ? 'en' : ( $ids[0] ?? '' ) ),
		);
	}

	/**
	 * The fields of a form in their order, as its script draws them.
	 *
	 * @param array<string, mixed> $f    The fields of the form.
	 * @param array<string, mixed> $t    Texts of the form.
	 * @param string               $lang Language code.
	 * @return list<array<string, mixed>>
	 */
	public static function fields( array $f, array $t, string $lang ): array {
		$usual = array(
			'name'    => $t['name'],
			'email'   => $t['email'],
			'phone'   => $t['phone'],
			'slang'   => $t['session_lang'],
			'details' => $t['details'],
			'message' => $t['msg'],
		);
		$own   = array();
		foreach ( (array) ( $f['custom'] ?? array() ) as $x ) {
			$own[ 'x-' . $x['id'] ] = $x;
		}
		$out = array();
		foreach ( Layout::fields( $f ) as $name ) {
			$x     = (array) ( $own[ $name ] ?? $f[ $name ] ?? array() );
			$out[] = array(
				'name'        => $name,
				'label'       => isset( $own[ $name ] ) ? Labels::pick( $x['label'], $lang, 'note' === $x['type'] ? '' : (string) $x['id'] ) : self::label( $f, $name, $lang, (string) $usual[ $name ] ),
				'placeholder' => Labels::pick( $x['placeholder'] ?? array(), $lang ),
				'help'        => Labels::pick( $x['help'] ?? array(), $lang ),
				'width'       => Layout::width( $x['width'] ?? '', $name ),
				'required'    => in_array( $name, array( 'name', 'email' ), true ) || ! empty( $x['required'] ),
			);
		}
		return $out;
	}

	/**
	 * The name of a field in a language: the form's own one, or the usual text.
	 *
	 * @param array<string, mixed> $fields The fields of the form.
	 * @param string               $name   Name of the field: phone, slang, details.
	 * @param string               $lang   Language code.
	 * @param string               $usual  The usual text.
	 */
	public static function label( array $fields, string $name, string $lang, string $usual ): string {
		$own = Labels::pick( $fields[ $name ]['label'] ?? array(), $lang );
		if ( '' !== $own ) {
			return $own;
		}
		// "Phone (optional)" without the brackets when the form requires it.
		return empty( $fields[ $name ]['required'] ) || 'details' === $name ? $usual : (string) preg_replace( '/\s*\([^)]*\)\s*$/u', '', $usual );
	}

	/**
	 * The first and the last day a request may ask for, YYYY-MM-DD, by the lead and horizon days.
	 *
	 * @return array{0: string, 1: string}
	 */
	public function request_days(): array {
		$sch   = (array) $this->settings->get( 'schedule' );
		$today = new DateTimeImmutable( 'today', wp_timezone() );
		return array(
			$today->modify( '+' . (int) $sch['lead_days'] . ' days' )->format( 'Y-m-d' ),
			$today->modify( '+' . (int) $sch['horizon_days'] . ' days' )->format( 'Y-m-d' ),
		);
	}
}
