<?php
/**
 * Cleaning of the settings.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Settings;

use Shootbook\Texts\FormTexts;

/**
 * Checks the settings from the editor or an imported file and keeps only what the plugin understands.
 */
final class SettingsCleaner {

	/**
	 * The settings as they are saved.
	 *
	 * @param mixed $c The settings as sent.
	 * @return array<string, mixed>
	 */
	public static function clean( mixed $c ): array {
		$c   = is_array( $c ) ? $c : array();
		$out = array(
			'site_name' => sanitize_text_field( (string) ( $c['site_name'] ?? '' ) ),
			'notify'    => implode( ', ', array_filter( array_map( 'sanitize_email', Clean::words( (string) ( $c['notify'] ?? '' ) ) ) ) ),
			'from'      => sanitize_email( (string) ( $c['from'] ?? '' ) ),
			'ics'       => implode( "\n", array_filter( array_map( 'esc_url_raw', array_map( 'trim', explode( "\n", (string) ( $c['ics'] ?? '' ) ) ) ) ) ),
			'contact'   => sanitize_text_field( (string) ( $c['contact'] ?? '' ) ),
			'signature' => sanitize_textarea_field( (string) ( $c['signature'] ?? '' ) ),
			'privacy'   => array_map( 'esc_url_raw', array_intersect_key( (array) ( $c['privacy'] ?? array() ), array_flip( FormTexts::languages() ) ) ),
			'languages' => array_values( array_intersect( (array) ( $c['languages'] ?? array( 'en' ) ), FormTexts::languages() ) ),
		);
		if ( ! $out['languages'] ) {
			$out['languages'] = array( 'en' );
		}
		$out['schedule']  = self::schedule( $c['schedule'] ?? array() );
		$out['services']  = self::services( $c['services'] ?? array() );
		$out['price']     = self::price( $c['price'] ?? array() );
		$out['locations'] = self::locations( $c['locations'] ?? array() );
		$out['packages']  = self::packages( $c['packages'] ?? array() );
		$out['options']   = self::options( $c['options'] ?? array() );

		$out['price_rules'] = self::price_rules( $c['price_rules'] ?? array() );
		$out['fields']      = FormCleaner::fields( $c['fields'] ?? array() );
		$out['texts']       = self::texts( $c['texts'] ?? array() );
		$out['style']       = FormCleaner::style( $c['style'] ?? array() );
		$out['forms']       = FormCleaner::forms( $c['forms'] ?? array() );
		$out['layout']      = FormCleaner::layout( $c['layout'] ?? '' );

		$out += FormCleaner::structure( $c );

		$out['retention_days'] = max( 30, min( 3650, (int) ( $c['retention_days'] ?? 365 ) ) );
		$out['reminder']       = ! empty( $c['reminder'] );
		$out['admin_lang']     = in_array( $c['admin_lang'] ?? '', array( 'en', 'ru' ), true ) ? $c['admin_lang'] : '';
		$out['review_url']     = esc_url_raw( (string) ( $c['review_url'] ?? '' ) );
		$out['book_url']       = esc_url_raw( (string) ( $c['book_url'] ?? '' ) );
		$out['replies']        = is_array( $c['replies'] ?? null ) ? self::replies( $c['replies'] ) : null;
		$out['crm']            = self::crm( $c['crm'] ?? array() );
		return $out;
	}

	/**
	 * Opening hours, the step and the limits.
	 *
	 * @param mixed $s The schedule as sent.
	 * @return array<string, mixed>
	 */
	private static function schedule( mixed $s ): array {
		$s    = (array) $s;
		$d    = DefaultSettings::all();
		$durs = array_values( array_filter( array_map( 'floatval', (array) ( $s['durations'] ?? array( 1 ) ) ), fn( $x ) => $x > 0 && $x <= 24 ) );
		return array(
			'days'             => Clean::days( $s['days'] ?? $d['schedule']['days'] ),
			'step'             => in_array( (int) ( $s['step'] ?? 60 ), array( 15, 20, 30, 45, 60, 90, 120 ), true ) ? (int) $s['step'] : 60,
			'lead_days'        => max( 0, min( 60, (int) ( $s['lead_days'] ?? 1 ) ) ),
			'horizon_days'     => max( 7, min( 730, (int) ( $s['horizon_days'] ?? 90 ) ) ),
			'prep'             => max( 0, min( 480, (int) ( $s['prep'] ?? 0 ) ) ),
			'durations'        => $durs ? $durs : array( 1 ),
			'default_duration' => (float) ( $s['default_duration'] ?? 1 ),
			'parallel'         => ! empty( $s['parallel'] ),
		);
	}

	/**
	 * The services.
	 *
	 * @param mixed $sent The list as sent.
	 * @return list<array<string, mixed>>
	 */
	private static function services( mixed $sent ): array {
		$out = array();
		foreach ( (array) $sent as $x ) {
			$id = Clean::id( $x['id'] ?? '' );
			if ( '' !== $id ) {
				$out[] = array(
					'id'    => $id,
					'label' => Clean::labels( $x['label'] ?? array() ),
					'price' => Clean::amount( $x['price'] ?? 0 ),
				) + FormCleaner::card( $x );
			}
		}
		return $out;
	}

	/**
	 * The currency.
	 *
	 * @param mixed $sent The setting as sent.
	 * @return array{currency: string, before: bool}
	 */
	private static function price( mixed $sent ): array {
		$sent = (array) $sent;
		return array(
			'currency' => mb_substr( sanitize_text_field( (string) ( $sent['currency'] ?? '' ) ), 0, 10 ),
			'before'   => ! empty( $sent['before'] ),
		);
	}

	/**
	 * The locations with their own opening hours and capacity.
	 *
	 * @param mixed $sent The list as sent.
	 * @return list<array<string, mixed>>
	 */
	private static function locations( mixed $sent ): array {
		$out = array();
		foreach ( (array) $sent as $x ) {
			$id = Clean::id( $x['id'] ?? '' );
			if ( '' !== $id ) {
				$out[] = array(
					'id'       => $id,
					'label'    => Clean::labels( $x['label'] ?? array() ),
					'address'  => sanitize_text_field( (string) ( $x['address'] ?? '' ) ),
					'days'     => Clean::days( $x['days'] ?? array() ),
					'capacity' => max( 1, min( 50, (int) ( $x['capacity'] ?? 1 ) ) ),
				) + FormCleaner::card( $x );
			}
		}
		return $out;
	}

	/**
	 * The packages.
	 *
	 * @param mixed $sent The list as sent.
	 * @return list<array<string, mixed>>
	 */
	private static function packages( mixed $sent ): array {
		$out = array();
		foreach ( (array) $sent as $x ) {
			$id = Clean::id( $x['id'] ?? '' );
			$h  = round( (float) str_replace( ',', '.', (string) ( $x['hours'] ?? 0 ) ), 2 );
			if ( '' !== $id && $h > 0 && $h <= 24 ) {
				$out[] = array(
					'id'        => $id,
					'label'     => Clean::labels( $x['label'] ?? array() ),
					'hours'     => $h,
					'price'     => Clean::amount( $x['price'] ?? 0 ),
					'locations' => array_values( array_filter( array_map( Clean::id( ... ), (array) ( $x['locations'] ?? array() ) ) ) ),
				);
			}
		}
		return $out;
	}

	/**
	 * The options: yes or no, or one of several choices.
	 *
	 * @param mixed $sent The list as sent.
	 * @return list<array<string, mixed>>
	 */
	private static function options( mixed $sent ): array {
		$out = array();
		foreach ( (array) $sent as $x ) {
			$id = Clean::id( $x['id'] ?? '' );
			if ( '' === $id ) {
				continue;
			}
			$o = array(
				'id'        => $id,
				'type'      => 'choice' === ( $x['type'] ?? '' ) ? 'choice' : 'yesno',
				'label'     => Clean::labels( $x['label'] ?? array() ),
				'note'      => Clean::labels( $x['note'] ?? array() ),
				'default'   => Clean::id( $x['default'] ?? '' ),
				'locations' => array_values( array_filter( array_map( Clean::id( ... ), (array) ( $x['locations'] ?? array() ) ) ) ),
				'price'     => Clean::amount( $x['price'] ?? 0 ),
				'per_hour'  => ! empty( $x['per_hour'] ),
				'choices'   => array(),
			);
			foreach ( (array) ( $x['choices'] ?? array() ) as $ch ) {
				$cid = Clean::id( $ch['id'] ?? '' );
				if ( '' !== $cid ) {
					$o['choices'][] = array(
						'id'    => $cid,
						'label' => Clean::labels( $ch['label'] ?? array() ),
						'price' => Clean::amount( $ch['price'] ?? 0 ),
					);
				}
			}
			$out[] = $o;
		}
		return $out;
	}

	/**
	 * The price rules (see Shootbook\Pricing\PriceCalculator).
	 *
	 * @param mixed $rules The rules as sent.
	 * @return list<array<string, mixed>>
	 */
	public static function price_rules( mixed $rules ): array {
		$out  = array();
		$ids  = fn( $v ) => array_values( array_unique( array_filter( array_map( Clean::id( ... ), (array) $v ) ) ) );
		$date = fn( $v ) => preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $v ) ? (string) $v : '';
		$hour = function ( $v ) {
			if ( null === $v || '' === $v || ! is_numeric( $v ) ) {
				return null;
			}
			return round( max( 0, min( 24, (float) $v ) ), 4 );
		};
		foreach ( (array) $rules as $r ) {
			if ( ! is_array( $r ) ) {
				continue;
			}
			$v     = is_string( $r['value'] ?? null ) ? str_replace( ',', '.', $r['value'] ) : ( $r['value'] ?? 0 );
			$mode  = in_array( $r['mode'] ?? '', array( 'set', 'percent', 'add' ), true ) ? $r['mode'] : 'percent';
			$v     = is_numeric( $v ) ? round( max( 'percent' === $mode ? -100 : -1000000, min( 1000000, (float) $v ) ), 2 ) : 0;
			$v     = 'set' === $mode ? max( 0, $v ) : $v;
			$out[] = array(
				'name'      => mb_substr( sanitize_text_field( (string) ( $r['name'] ?? '' ) ), 0, 100 ),
				'target'    => 'option' === ( $r['target'] ?? '' ) ? 'option' : 'service',
				'option'    => 'option' === ( $r['target'] ?? '' ) ? Clean::id( $r['option'] ?? '' ) : '',
				'choice'    => 'option' === ( $r['target'] ?? '' ) ? Clean::id( $r['choice'] ?? '' ) : '',
				'mode'      => $mode,
				'value'     => $v,
				'services'  => $ids( $r['services'] ?? array() ),
				'locations' => $ids( $r['locations'] ?? array() ),
				'days'      => array_values( array_unique( array_filter( array_map( 'intval', (array) ( $r['days'] ?? array() ) ), fn( $d ) => $d >= 1 && $d <= 7 ) ) ),
				'from'      => $hour( $r['from'] ?? null ),
				'to'        => $hour( $r['to'] ?? null ),
				'date_from' => $date( $r['date_from'] ?? '' ),
				'date_to'   => $date( $r['date_to'] ?? '' ),
				'min_hours' => round( max( 0, min( 24, (float) ( $r['min_hours'] ?? 0 ) ) ), 2 ),
			);
		}
		return $out;
	}

	/**
	 * Own texts of the form and the e-mails by language.
	 *
	 * @param mixed $sent The list as sent.
	 * @return array<string, array<string, string>>
	 */
	private static function texts( mixed $sent ): array {
		$out  = array();
		$keys = array_keys( FormTexts::defaults( 'en' ) );
		foreach ( (array) $sent as $lang => $tx ) {
			if ( ! in_array( $lang, FormTexts::languages(), true ) ) {
				continue;
			}
			foreach ( (array) $tx as $k => $v ) {
				if ( in_array( $k, $keys, true ) && ! is_array( $v ) && '' !== trim( (string) $v ) ) {
					$out[ $lang ][ $k ] = wp_kses(
						(string) $v,
						array(
							'a' => array(
								'href'   => true,
								'target' => true,
							),
						)
					);
				}
			}
		}
		return $out;
	}

	/**
	 * The ready-made replies.
	 *
	 * @param array<mixed> $sent The replies as sent.
	 * @return list<array<string, mixed>>
	 */
	private static function replies( array $sent ): array {
		$out = array();
		foreach ( $sent as $r ) {
			$title = sanitize_text_field( (string) ( $r['title'] ?? '' ) );
			$text  = array();
			foreach ( (array) ( $r['text'] ?? array() ) as $l => $v ) {
				if ( in_array( $l, FormTexts::languages(), true ) && '' !== trim( (string) $v ) ) {
					$text[ $l ] = mb_substr( sanitize_textarea_field( (string) $v ), 0, 3000 );
				}
			}
			if ( '' !== $title || $text ) {
				$out[] = array(
					'id'    => Clean::id( $r['id'] ?? '' ),
					'title' => '' !== $title ? $title : __( 'Reply', 'shootbook' ),
					'text'  => $text,
				);
			}
		}
		return $out;
	}

	/**
	 * Settings of the client list.
	 *
	 * @param mixed $sent The settings as sent.
	 * @return array<string, mixed>
	 */
	private static function crm( mixed $sent ): array {
		$crm = (array) $sent;
		return array(
			'source'      => ! empty( $crm['source'] ),
			'digest'      => ! empty( $crm['digest'] ),
			'digest_hour' => max( 0, min( 23, (int) ( $crm['digest_hour'] ?? 8 ) ) ),
			'sources'     => sanitize_textarea_field( (string) ( $crm['sources'] ?? '' ) ),
		);
	}
}
