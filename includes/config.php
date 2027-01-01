<?php
/**
 * Settings: one option `bkb_config` holds everything the site owner can change.
 * Labels that differ by language are stored as array( 'en' => '…', 'ru' => '…' ).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bkb_default_config() {
	return array(
		'site_name' => '',
		'notify'    => '',
		'from'      => '',
		'ics'       => '',
		'contact'   => '',
		'signature' => '',
		'privacy'   => array(),
		'languages' => array( 'en' ),
		'schedule'  => array(
			'days'             => array(
				'1' => array( 10, 18 ),
				'2' => array( 10, 18 ),
				'3' => array( 10, 18 ),
				'4' => array( 10, 18 ),
				'5' => array( 10, 18 ),
				'6' => null,
				'7' => null,
			),
			'step'             => 60,
			'lead_days'        => 1,
			'horizon_days'     => 90,
			'prep'             => 0,
			'durations'        => array( 1 ),
			'default_duration' => 1,
			'parallel'         => false,
		),
		'services'  => array(),
		'price'     => array(
			'currency' => '',
			'before'   => false,
		),
		'locations' => array(),
		'packages'  => array(),
		'options'   => array(),
		'fields'    => array(
			'phone'   => array( 'on' => true ),
			'details' => array( 'on' => false, 'required' => false, 'label' => array(), 'placeholder' => array() ),
			'message' => array( 'on' => true ),
			'slang'   => array( 'on' => false, 'choices' => array() ),
			'custom'  => array(),
			'order'   => array(),
			'name'    => array(),
			'email'   => array(),
		),
		'texts'     => array(),
		'style'     => array(
			// New sites start with the neutral look; a look saved before 2.12 has no theme and stays classic.
			'theme'        => 'neutral',
			'paper'        => '#F4F1EA',
			'ink'          => '#151517',
			'accent'       => '#C9A24B',
			'heading_font' => '',
			'body_font'    => '',
			'radius'       => '',
			'numbers'      => true,
			'onecol'       => false,
			'submit'       => array(),
			'css'          => '',
		),
		'price_rules'    => array(),
		'forms'          => array(),
		'layout'         => 'all',
		'sections'       => array(),
		'rows'           => array(),
		'thanks'         => array(),
		'retention_days' => 365,
		'reminder'       => true,
		'admin_lang'     => '',
		'replies'        => null,
		'review_url'     => '',
		'book_url'       => '',
		'crm'            => array(
			'source'      => true,
			'digest'      => false,
			'digest_hour' => 8,
			'sources'     => '',
		),
	);
}

/** The saved settings merged over the defaults. */
function bkb_cfg( $key = null, $reset = false ) {
	static $cfg = null;
	if ( null === $cfg || $reset ) {
		$saved = get_option( 'bkb_config', array() );
		$saved = is_array( $saved ) ? $saved : array();
		if ( $saved && empty( $saved['style']['theme'] ) ) {
			$saved['style']          = (array) ( $saved['style'] ?? array() );
			$saved['style']['theme'] = 'classic';
		}
		$cfg = bkb_merge( bkb_default_config(), $saved );
	}
	return null === $key ? $cfg : ( $cfg[ $key ] ?? null );
}

/** Read the settings again after they were changed in this request. */
function bkb_cfg_reset() {
	bkb_cfg( null, true );
}

function bkb_merge( $def, $val ) {
	foreach ( $val as $k => $v ) {
		if ( is_array( $v ) && isset( $def[ $k ] ) && is_array( $def[ $k ] ) && ! wp_is_numeric_array( $def[ $k ] ) && ! wp_is_numeric_array( $v ) && ! in_array( $k, array( 'days', 'texts', 'privacy', 'label', 'placeholder', 'help', 'desc' ), true ) ) {
			$def[ $k ] = bkb_merge( $def[ $k ], $v );
		} else {
			$def[ $k ] = $v;
		}
	}
	return $def;
}

function bkb_site_name() {
	$n = (string) bkb_cfg( 'site_name' );
	return '' !== $n ? $n : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
}

/** All addresses that get new requests (the setting may hold several, separated by commas). */
function bkb_notify_emails() {
	$list = array_values( array_filter( array_map( 'trim', preg_split( '/[\s,;]+/', (string) bkb_cfg( 'notify' ) ) ), 'is_email' ) );
	return $list ? $list : array( get_option( 'admin_email' ) );
}

/** The main address: the first one. */
function bkb_notify_email() {
	return bkb_notify_emails()[0];
}

/** Where clients' answers go: the sender address if set, otherwise the first notification address. */
function bkb_reply_to() {
	$f = (string) bkb_cfg( 'from' );
	return is_email( $f ) ? $f : bkb_notify_email();
}

/** Languages the form speaks on this site. */
function bkb_langs() {
	$l = array_values( array_intersect( (array) bkb_cfg( 'languages' ), bkb_known_langs() ) );
	return $l ? $l : array( 'en' );
}

/** Text in the given language from array( lang => text ), falling back to English, then to anything. */
function bkb_l( $labels, $lang, $fallback = '' ) {
	if ( ! is_array( $labels ) ) {
		return '' !== (string) $labels ? (string) $labels : $fallback;
	}
	foreach ( array( $lang, 'en' ) as $l ) {
		if ( isset( $labels[ $l ] ) && '' !== trim( (string) $labels[ $l ] ) ) {
			return (string) $labels[ $l ];
		}
	}
	foreach ( $labels as $v ) {
		if ( '' !== trim( (string) $v ) ) {
			return (string) $v;
		}
	}
	return $fallback;
}

/**
 * Language for the team: the admin's own language in WP admin, otherwise the site language, if the form
 * knows it; English otherwise. Request details for the team (screens, e-mails, calendar links) use it.
 */
function bkb_admin_lang() {
	$l = (string) bkb_cfg( 'admin_lang' );
	if ( '' !== $l ) {
		return (string) apply_filters( 'bkb_admin_lang', $l );
	}
	$l = strtolower( substr( is_admin() ? get_user_locale() : get_locale(), 0, 2 ) );
	$l = 'ua' === $l ? 'uk' : $l;
	return (string) apply_filters( 'bkb_admin_lang', in_array( $l, bkb_known_langs(), true ) ? $l : 'en' );
}

/** Language of the current page: shortcode attribute, Polylang, WPML or the site locale. */
function bkb_page_lang( $forced = '' ) {
	$cands = array();
	if ( $forced ) {
		$cands[] = $forced;
	}
	if ( function_exists( 'pll_current_language' ) ) {
		$cands[] = substr( (string) pll_current_language( 'locale' ), 0, 2 );
		$cands[] = (string) pll_current_language( 'slug' );
	}
	if ( defined( 'ICL_LANGUAGE_CODE' ) ) {
		$cands[] = ICL_LANGUAGE_CODE;
	}
	$cands[] = substr( determine_locale(), 0, 2 );
	foreach ( $cands as $c ) {
		$c = strtolower( $c );
		if ( 'ua' === $c ) {
			$c = 'uk';
		}
		if ( in_array( $c, bkb_langs(), true ) ) {
			return $c;
		}
	}
	return bkb_langs()[0];
}

/* ---------- lookups ---------- */

function bkb_find( $list, $id ) {
	foreach ( (array) $list as $item ) {
		if ( isset( $item['id'] ) && (string) $item['id'] === (string) $id ) {
			return $item;
		}
	}
	return null;
}

function bkb_service( $id ) {
	return bkb_find( bkb_cfg( 'services' ), $id );
}

function bkb_location( $id ) {
	return bkb_find( bkb_cfg( 'locations' ), $id );
}

function bkb_service_label( $id, $lang ) {
	$s = bkb_service( $id );
	return $s ? bkb_l( $s['label'] ?? array(), $lang, (string) $s['id'] ) : (string) $id;
}

function bkb_location_label( $id, $lang ) {
	$s = bkb_location( $id );
	return $s ? bkb_l( $s['label'] ?? array(), $lang, (string) $s['id'] ) : (string) $id;
}

/** Durations offered, in hours. */
function bkb_durations() {
	return bkb_schedule()->durations();
}

function bkb_valid_duration( $h ) {
	return bkb_schedule()->valid_duration( $h );
}

/** Total blocked time in seconds: chosen duration plus preparation. */
function bkb_block_seconds( $h ) {
	return bkb_schedule()->block_seconds( (float) $h );
}

/** Working hours for an ISO weekday (1 = Mon … 7 = Sun) and a location: array( open, close ) in hours, or null when closed. */
function bkb_hours( $wd, $loc = '' ) {
	return bkb_schedule()->hours( (int) $wd, bkb_location_obj( (string) $loc ) );
}

/** The schedule part of the settings. */
function bkb_schedule(): Shootbook\Schedule\Schedule {
	return Shootbook\Schedule\Schedule::from_array( (array) bkb_cfg( 'schedule' ) );
}

/** A location of the settings for the schedule classes, or null. */
function bkb_location_obj( string $id ): ?Shootbook\Schedule\Location {
	$l = '' === $id ? null : bkb_location( $id );
	return $l ? Shootbook\Schedule\Location::from_array( $l ) : null;
}

function bkb_package( $id ) {
	return '' === (string) $id ? null : bkb_find( bkb_cfg( 'packages' ), $id );
}

/** A package with this id that can be booked at a location, or null. */
function bkb_package_at( $id, $loc ) {
	$p    = bkb_package( $id );
	$only = $p ? array_filter( (array) ( $p['locations'] ?? array() ) ) : array();
	return ( $p && ( ! $only || in_array( (string) $loc, $only, true ) ) ) ? $p : null;
}

function bkb_package_label( $id, $lang ) {
	$p = bkb_package( $id );
	return $p ? bkb_l( $p['label'] ?? array(), $lang, (string) $p['id'] ) : (string) $id;
}

/** Options that apply at a location. */
function bkb_options_for( $loc ) {
	$out = array();
	foreach ( (array) bkb_cfg( 'options' ) as $o ) {
		$only = array_filter( (array) ( $o['locations'] ?? array() ) );
		if ( ! $only || in_array( $loc, $only, true ) ) {
			$out[] = $o;
		}
	}
	return $out;
}

/** "1 h", "30 min", "1 h 30 min" in the page language. */
function bkb_fmt_minutes( $m, $t ) {
	$m = (int) $m;
	$h = intdiv( $m, 60 );
	$r = $m % 60;
	$s = array();
	if ( $h ) {
		$s[] = $h . ' ' . $t['h_unit'];
	}
	if ( $r ) {
		$s[] = $r . ' ' . $t['min_unit'];
	}
	return implode( ' ', $s );
}

function bkb_fmt_hours( $h, $t ) {
	return bkb_fmt_minutes( (int) round( (float) $h * 60 ), $t );
}

/* ---------- import: keep only what the plugin understands ---------- */

function bkb_clean_labels( $v ) {
	$out = array();
	foreach ( (array) $v as $k => $s ) {
		if ( in_array( $k, bkb_known_langs(), true ) ) {
			$out[ $k ] = sanitize_textarea_field( (string) $s );
		}
	}
	return $out;
}

function bkb_clean_id( $v ) {
	return mb_substr( trim( preg_replace( '/[^\p{L}\p{N} _.\-]/u', '', (string) $v ) ), 0, 60 );
}

function bkb_clean_days( $v ) {
	$out = array();
	foreach ( (array) $v as $d => $h ) {
		$d = (string) (int) $d;
		if ( (int) $d < 1 || (int) $d > 7 ) {
			continue;
		}
		$out[ $d ] = ( is_array( $h ) && count( $h ) >= 2 ) ? array( max( 0, min( 24, (float) $h[0] ) ), max( 0, min( 24, (float) $h[1] ) ) ) : null;
	}
	return $out;
}

/** A price from the settings: a number from 0 up, with at most two decimals. */
function bkb_clean_amount( $v ) {
	$v = is_string( $v ) ? str_replace( ',', '.', $v ) : $v;
	return is_numeric( $v ) ? round( max( 0, min( 1000000, (float) $v ) ), 2 ) : 0;
}

/**
 * The price rules from the settings (see Shootbook\Pricing\PriceCalculator).
 *
 * @param mixed $rules Rules as sent from the settings page.
 * @return list<array<string, mixed>>
 */
function bkb_clean_price_rules( $rules ): array {
	$out  = array();
	$ids  = fn( $v ) => array_values( array_unique( array_filter( array_map( 'bkb_clean_id', (array) $v ) ) ) );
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
			'option'    => 'option' === ( $r['target'] ?? '' ) ? bkb_clean_id( $r['option'] ?? '' ) : '',
			'choice'    => 'option' === ( $r['target'] ?? '' ) ? bkb_clean_id( $r['choice'] ?? '' ) : '',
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

function bkb_sanitize_config( $c ) {
	$d   = bkb_default_config();
	$c   = is_array( $c ) ? $c : array();
	$out = array(
		'site_name' => sanitize_text_field( (string) ( $c['site_name'] ?? '' ) ),
		'notify'    => implode( ', ', array_values( array_filter( array_map( 'sanitize_email', preg_split( '/[\s,;]+/', (string) ( $c['notify'] ?? '' ) ) ) ) ) ),
		'from'      => sanitize_email( (string) ( $c['from'] ?? '' ) ),
		'ics'       => implode( "\n", array_filter( array_map( 'esc_url_raw', array_map( 'trim', explode( "\n", (string) ( $c['ics'] ?? '' ) ) ) ) ) ),
		'contact'   => sanitize_text_field( (string) ( $c['contact'] ?? '' ) ),
		'signature' => sanitize_textarea_field( (string) ( $c['signature'] ?? '' ) ),
		'privacy'   => array_map( 'esc_url_raw', array_intersect_key( (array) ( $c['privacy'] ?? array() ), array_flip( bkb_known_langs() ) ) ),
		'languages' => array_values( array_intersect( (array) ( $c['languages'] ?? array( 'en' ) ), bkb_known_langs() ) ),
	);
	if ( ! $out['languages'] ) {
		$out['languages'] = array( 'en' );
	}
	$s               = (array) ( $c['schedule'] ?? array() );
	$durs            = array_values( array_filter( array_map( 'floatval', (array) ( $s['durations'] ?? array( 1 ) ) ), fn( $x ) => $x > 0 && $x <= 24 ) );
	$out['schedule'] = array(
		'days'             => bkb_clean_days( $s['days'] ?? $d['schedule']['days'] ),
		'step'             => in_array( (int) ( $s['step'] ?? 60 ), array( 15, 20, 30, 45, 60, 90, 120 ), true ) ? (int) $s['step'] : 60,
		'lead_days'        => max( 0, min( 60, (int) ( $s['lead_days'] ?? 1 ) ) ),
		'horizon_days'     => max( 7, min( 730, (int) ( $s['horizon_days'] ?? 90 ) ) ),
		'prep'             => max( 0, min( 480, (int) ( $s['prep'] ?? 0 ) ) ),
		'durations'        => $durs ? $durs : array( 1 ),
		'default_duration' => (float) ( $s['default_duration'] ?? 1 ),
		'parallel'         => ! empty( $s['parallel'] ),
	);
	$out['services'] = array();
	foreach ( (array) ( $c['services'] ?? array() ) as $x ) {
		$id = bkb_clean_id( $x['id'] ?? '' );
		if ( '' !== $id ) {
			$out['services'][] = array(
				'id'    => $id,
				'label' => bkb_clean_labels( $x['label'] ?? array() ),
				'price' => bkb_clean_amount( $x['price'] ?? 0 ),
			) + bkb_clean_card( $x );
		}
	}
	$pr           = (array) ( $c['price'] ?? array() );
	$out['price'] = array(
		'currency' => mb_substr( sanitize_text_field( (string) ( $pr['currency'] ?? '' ) ), 0, 10 ),
		'before'   => ! empty( $pr['before'] ),
	);
	$out['locations'] = array();
	foreach ( (array) ( $c['locations'] ?? array() ) as $x ) {
		$id = bkb_clean_id( $x['id'] ?? '' );
		if ( '' !== $id ) {
			$out['locations'][] = array(
				'id'       => $id,
				'label'    => bkb_clean_labels( $x['label'] ?? array() ),
				'address'  => sanitize_text_field( (string) ( $x['address'] ?? '' ) ),
				'days'     => bkb_clean_days( $x['days'] ?? array() ),
				'capacity' => max( 1, min( 50, (int) ( $x['capacity'] ?? 1 ) ) ),
			) + bkb_clean_card( $x );
		}
	}
	$out['packages'] = array();
	foreach ( (array) ( $c['packages'] ?? array() ) as $x ) {
		$id = bkb_clean_id( $x['id'] ?? '' );
		$h  = round( (float) str_replace( ',', '.', (string) ( $x['hours'] ?? 0 ) ), 2 );
		if ( '' !== $id && $h > 0 && $h <= 24 ) {
			$out['packages'][] = array(
				'id'        => $id,
				'label'     => bkb_clean_labels( $x['label'] ?? array() ),
				'hours'     => $h,
				'price'     => bkb_clean_amount( $x['price'] ?? 0 ),
				'locations' => array_values( array_filter( array_map( 'bkb_clean_id', (array) ( $x['locations'] ?? array() ) ) ) ),
			);
		}
	}
	$out['options'] = array();
	foreach ( (array) ( $c['options'] ?? array() ) as $x ) {
		$id = bkb_clean_id( $x['id'] ?? '' );
		if ( '' === $id ) {
			continue;
		}
		$o = array(
			'id'        => $id,
			'type'      => 'choice' === ( $x['type'] ?? '' ) ? 'choice' : 'yesno',
			'label'     => bkb_clean_labels( $x['label'] ?? array() ),
			'note'      => bkb_clean_labels( $x['note'] ?? array() ),
			'default'   => bkb_clean_id( $x['default'] ?? '' ),
			'locations' => array_values( array_filter( array_map( 'bkb_clean_id', (array) ( $x['locations'] ?? array() ) ) ) ),
			'price'     => bkb_clean_amount( $x['price'] ?? 0 ),
			'per_hour'  => ! empty( $x['per_hour'] ),
			'choices'   => array(),
		);
		foreach ( (array) ( $x['choices'] ?? array() ) as $ch ) {
			$cid = bkb_clean_id( $ch['id'] ?? '' );
			if ( '' !== $cid ) {
				$o['choices'][] = array(
					'id'    => $cid,
					'label' => bkb_clean_labels( $ch['label'] ?? array() ),
					'price' => bkb_clean_amount( $ch['price'] ?? 0 ),
				);
			}
		}
		$out['options'][] = $o;
	}
	$out['price_rules'] = bkb_clean_price_rules( $c['price_rules'] ?? array() );
	$out['fields']      = bkb_clean_fields( $c['fields'] ?? array() );
	$out['texts'] = array();
	$keys         = array_keys( bkb_default_texts( 'en' ) );
	foreach ( (array) ( $c['texts'] ?? array() ) as $lang => $tx ) {
		if ( ! in_array( $lang, bkb_known_langs(), true ) ) {
			continue;
		}
		foreach ( (array) $tx as $k => $v ) {
			if ( in_array( $k, $keys, true ) && ! is_array( $v ) && '' !== trim( (string) $v ) ) {
				$out['texts'][ $lang ][ $k ] = wp_kses( (string) $v, array( 'a' => array( 'href' => true, 'target' => true ) ) );
			}
		}
	}
	$out['style'] = bkb_clean_style( $c['style'] ?? array() );
	$out['forms']  = bkb_clean_forms( $c['forms'] ?? array() );
	$out['layout'] = bkb_clean_layout( $c['layout'] ?? '' );
	$out          += bkb_clean_structure( $c );
	$out['retention_days'] = max( 30, min( 3650, (int) ( $c['retention_days'] ?? 365 ) ) );
	$out['reminder']       = ! empty( $c['reminder'] );
	$out['admin_lang']     = in_array( $c['admin_lang'] ?? '', array( 'en', 'ru' ), true ) ? $c['admin_lang'] : '';
	$out['review_url']     = esc_url_raw( (string) ( $c['review_url'] ?? '' ) );
	$out['book_url']       = esc_url_raw( (string) ( $c['book_url'] ?? '' ) );
	$out['replies']        = null;
	if ( isset( $c['replies'] ) && is_array( $c['replies'] ) ) {
		$out['replies'] = array();
		foreach ( $c['replies'] as $r ) {
			$title = sanitize_text_field( (string) ( $r['title'] ?? '' ) );
			$text  = array();
			foreach ( (array) ( $r['text'] ?? array() ) as $l => $v ) {
				if ( in_array( $l, bkb_known_langs(), true ) && '' !== trim( (string) $v ) ) {
					$text[ $l ] = mb_substr( sanitize_textarea_field( (string) $v ), 0, 3000 );
				}
			}
			if ( '' !== $title || $text ) {
				$out['replies'][] = array(
					'id'    => bkb_clean_id( $r['id'] ?? '' ),
					'title' => '' !== $title ? $title : __( 'Reply', 'shootbook' ),
					'text'  => $text,
				);
			}
		}
	}
	$crm                   = (array) ( $c['crm'] ?? array() );
	$out['crm']            = array(
		'source'      => ! empty( $crm['source'] ),
		'digest'      => ! empty( $crm['digest'] ),
		'digest_hour' => max( 0, min( 23, (int) ( $crm['digest_hour'] ?? 8 ) ) ),
		'sources'     => sanitize_textarea_field( (string) ( $crm['sources'] ?? '' ) ),
	);
	return $out;
}

/**
 * The fields of a form as the settings keep them.
 *
 * @param mixed $f The fields as sent.
 * @return array<string, mixed>
 */
function bkb_clean_fields( $f ): array {
	$f   = (array) $f;
	$out = array(
		'name'    => bkb_clean_field( $f['name'] ?? array() ),
		'email'   => bkb_clean_field( $f['email'] ?? array() ),
		'phone'   => array( 'on' => ! empty( $f['phone']['on'] ), 'required' => ! empty( $f['phone']['required'] ) ) + bkb_clean_field( $f['phone'] ?? array() ),
		'details' => array(
			'on'          => ! empty( $f['details']['on'] ),
			'required'    => ! empty( $f['details']['required'] ),
			'label'       => bkb_clean_labels( $f['details']['label'] ?? array() ),
		) + bkb_clean_field( $f['details'] ?? array() ),
		'message' => array( 'on' => ! empty( $f['message']['on'] ), 'required' => ! empty( $f['message']['required'] ) ) + bkb_clean_field( $f['message'] ?? array() ),
		'slang'   => array( 'on' => ! empty( $f['slang']['on'] ), 'choices' => array() ) + bkb_clean_field( $f['slang'] ?? array() ),
		'custom'  => array(),
	);
	foreach ( (array) ( $f['slang']['choices'] ?? array() ) as $ch ) {
		$cid = bkb_clean_id( $ch['id'] ?? '' );
		if ( '' !== $cid ) {
			$out['slang']['choices'][] = array(
				'id'    => $cid,
				'label' => bkb_clean_labels( $ch['label'] ?? array() ),
				'hide'  => array_values( array_intersect( (array) ( $ch['hide'] ?? array() ), bkb_known_langs() ) ),
			);
		}
	}
	$seen = array();
	foreach ( (array) ( $f['custom'] ?? array() ) as $x ) {
		$id = substr( strtolower( (string) preg_replace( '/[^a-z0-9_\-]/i', '', (string) ( $x['id'] ?? '' ) ) ), 0, 40 );
		// A field without a code, or with the code of another one, gets the next free "fieldN".
		for ( $n = count( $seen ) + 1; '' === $id || isset( $seen[ $id ] ); $n++ ) {
			$id = 'field' . $n;
		}
		$seen[ $id ] = true;
		$type        = in_array( $x['type'] ?? '', bkb_field_types(), true ) ? $x['type'] : 'text';
		$c           = array(
			'id'          => $id,
			'type'        => $type,
			'required'    => 'note' !== $type && ! empty( $x['required'] ),
			'choices'     => array(),
			'services'    => bkb_clean_ids( $x['services'] ?? array() ),
			'locations'   => bkb_clean_ids( $x['locations'] ?? array() ),
		) + bkb_clean_field( $x );
		if ( in_array( $type, bkb_choice_types(), true ) ) {
			foreach ( (array) ( $x['choices'] ?? array() ) as $ch ) {
				$cid = bkb_clean_id( $ch['id'] ?? '' );
				if ( '' !== $cid ) {
					$c['choices'][] = array(
						'id'    => $cid,
						'label' => bkb_clean_labels( $ch['label'] ?? array() ),
					);
				}
			}
		}
		$out['custom'][] = $c;
	}
	// The order is kept only when it differs from the usual one.
	$order        = Shootbook\Form\Layout::fields( array( 'order' => $f['order'] ?? array() ) + $out );
	$out['order'] = Shootbook\Form\Layout::fields( $out ) === $order ? array() : $order;
	return $out;
}

/**
 * What every field can have: its own label, placeholder, a line of help below and the width.
 *
 * @param mixed $x The field as sent.
 * @return array<string, mixed>
 */
function bkb_clean_field( $x ): array {
	$x = (array) $x;
	return array(
		'label'       => bkb_clean_labels( $x['label'] ?? array() ),
		'placeholder' => bkb_clean_labels( $x['placeholder'] ?? array() ),
		'help'        => bkb_clean_labels( $x['help'] ?? array() ),
		'width'       => in_array( $x['width'] ?? '', array( 'half', 'full' ), true ) ? $x['width'] : '',
	);
}

/**
 * What a service or a location shows on its card in the form: a description and a picture.
 *
 * @param mixed $x The service or location as sent.
 * @return array{desc: array<string, string>, image: string}
 */
function bkb_clean_card( $x ): array {
	$x = (array) $x;
	return array(
		'desc'  => bkb_clean_labels( $x['desc'] ?? array() ),
		'image' => esc_url_raw( (string) ( $x['image'] ?? '' ), array( 'http', 'https' ) ),
	);
}

/**
 * A list of codes without empty and repeated ones.
 *
 * @param mixed $ids The codes as sent.
 * @return list<string>
 */
function bkb_clean_ids( $ids ): array {
	return array_values( array_unique( array_filter( array_map( 'bkb_clean_id', (array) $ids ), fn( $id ) => '' !== $id ) ) );
}

/**
 * Kinds of the fields a form can add: a line, a longer text, a list to choose from, buttons to
 * choose one, several ticks, a tick, a number, a phone, a link, a date, a time, and a text
 * between the fields, which asks for nothing.
 *
 * @return list<string>
 */
function bkb_field_types(): array {
	return array( 'text', 'textarea', 'choice', 'radio', 'multi', 'check', 'number', 'tel', 'url', 'date', 'time', 'note' );
}

/**
 * Kinds of fields with a list of choices.
 *
 * @return list<string>
 */
function bkb_choice_types(): array {
	return array( 'choice', 'radio', 'multi' );
}

/**
 * The answers to a form's own fields from what the form sent, by field code. Empty answers are left out.
 * Returns null when a required field is empty.
 *
 * @param array<int, array<string, mixed>> $custom   The form's own fields.
 * @param mixed                            $sent     What the form sent under "extra".
 * @param string                           $service  The chosen service: some fields are only for some services.
 * @param string                           $location The chosen location.
 * @return array<string, string>|null
 */
function bkb_clean_extra( $custom, $sent, string $service = '', string $location = '' ): ?array {
	$sent = is_array( $sent ) ? $sent : array();
	$out  = array();
	foreach ( (array) $custom as $f ) {
		if ( 'note' === $f['type'] || ! Shootbook\Form\Layout::shown( $f, $service, $location ) ) {
			continue;
		}
		$v = $sent[ $f['id'] ] ?? '';
		$v = is_scalar( $v ) ? (string) $v : '';
		switch ( $f['type'] ) {
			case 'textarea':
				$v = mb_substr( trim( sanitize_textarea_field( $v ) ), 0, 2000 );
				break;
			case 'number':
				$v = str_replace( ',', '.', trim( $v ) );
				$v = is_numeric( $v ) ? $v : '';
				break;
			case 'check':
				$v = in_array( $v, array( '1', 'true', 'on' ), true ) ? '1' : '';
				break;
			case 'multi': // Codes with commas between them; a code has no comma.
				$v = implode( ',', array_intersect( array_column( (array) $f['choices'], 'id' ), explode( ',', $v ) ) );
				break;
			case 'date':
				$day = DateTime::createFromFormat( '!Y-m-d', $v );
				$v   = $day && $day->format( 'Y-m-d' ) === $v ? $v : '';
				break;
			case 'time':
				$v = preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $v ) ? $v : '';
				break;
			case 'url':
				$v = trim( $v );
				$v = mb_substr( '' === $v ? '' : esc_url_raw( preg_match( '~^https?://~i', $v ) ? $v : 'https://' . $v, array( 'http', 'https' ) ), 0, 500 );
				break;
			case 'radio':
			case 'choice':
				$v = in_array( $v, array_column( (array) $f['choices'], 'id' ), true ) ? $v : '';
				break;
			default:
				$v = bkb_clean( $v, 200 );
		}
		if ( '' === $v ) {
			if ( ! empty( $f['required'] ) ) {
				return null;
			}
			continue;
		}
		$out[ $f['id'] ] = $v;
	}
	return $out;
}

/**
 * The look of a form as the settings keep it.
 *
 * @param mixed $st The look as sent.
 * @return array<string, mixed>
 */
function bkb_clean_style( $st ): array {
	$st    = (array) $st;
	$d     = bkb_default_config()['style'];
	$color = fn( $v, $def ) => preg_match( '/^#[0-9a-f]{3,8}$/i', (string) $v ) ? (string) $v : $def;
	$font  = fn( $v ) => preg_replace( '/[^\w\s,\'"\-]/u', '', (string) $v );
	return Shootbook\Form\Look::clean( $st ) + array(
		'paper'        => $color( $st['paper'] ?? '', $d['paper'] ),
		'ink'          => $color( $st['ink'] ?? '', $d['ink'] ),
		'accent'       => $color( $st['accent'] ?? '', $d['accent'] ),
		'heading_font' => $font( $st['heading_font'] ?? '' ),
		'body_font'    => $font( $st['body_font'] ?? '' ),
		'radius'       => is_numeric( $st['radius'] ?? '' ) ? max( 0, min( 30, (int) $st['radius'] ) ) : '',
		'numbers'      => ! array_key_exists( 'numbers', $st ) || ! empty( $st['numbers'] ),
		'onecol'       => ! empty( $st['onecol'] ),
		'submit'       => bkb_clean_labels( $st['submit'] ?? array() ),
		'css'          => bkb_clean_css( $st['css'] ?? '' ),
	);
}

/**
 * Own CSS of a form. It goes into a <style> element, so it may not hold "<" (no closing tag)
 * and is cut at 100 000 characters.
 *
 * @param mixed $css The CSS.
 */
function bkb_clean_css( $css ): string {
	$css = str_replace( array( '<', "\0" ), '', (string) $css );
	return mb_substr( trim( $css ), 0, 100000 );
}

/**
 * The forms added next to the main one. The main form keeps its fields and look in the
 * top-level "fields" and "style", as before; each added form has its own copy.
 *
 * @param mixed $forms The forms as sent.
 * @return list<array<string, mixed>>
 */
function bkb_clean_forms( $forms ): array {
	$out  = array();
	$seen = array( 'main' => true );
	foreach ( (array) $forms as $x ) {
		$id = strtolower( (string) preg_replace( '/[^a-z0-9_\-]/i', '', (string) ( $x['id'] ?? '' ) ) );
		$id = substr( $id, 0, 40 );
		if ( '' === $id || isset( $seen[ $id ] ) ) {
			continue;
		}
		$seen[ $id ] = true;
		$name        = sanitize_text_field( (string) ( $x['name'] ?? '' ) );
		$out[]       = array(
			'id'     => $id,
			'name'   => '' !== $name ? $name : $id,
			'fields' => bkb_clean_fields( $x['fields'] ?? array() ),
			'style'  => bkb_clean_style( $x['style'] ?? array() ),
			'only'   => bkb_clean_only( $x['only'] ?? array() ),
			'layout' => bkb_clean_layout( $x['layout'] ?? '' ),
			'texts'  => bkb_clean_form_texts( $x['texts'] ?? array() ),
		) + bkb_clean_structure( $x );
	}
	return $out;
}

/**
 * The order of the steps and of the choices of a form, and its page after sending.
 *
 * @param array<string, mixed> $x The form, or the settings for the main form.
 * @return array{sections: list<string>, rows: list<string>, thanks: array<string, string>}
 */
function bkb_clean_structure( $x ): array {
	return array(
		'sections' => Shootbook\Form\Layout::order( $x['sections'] ?? array(), Shootbook\Form\Layout::SECTIONS ),
		'rows'     => Shootbook\Form\Layout::order( $x['rows'] ?? array(), Shootbook\Form\Layout::ROWS ),
		'thanks'   => array_filter( array_map( 'esc_url_raw', array_intersect_key( (array) ( $x['thanks'] ?? array() ), array_flip( bkb_known_langs() ) ) ), fn( $url ) => '' !== $url ),
	);
}

/**
 * The texts an added form changes, by language. The e-mails are the same for all forms.
 *
 * @param mixed $texts The texts as sent.
 * @return array<string, array<string, string>>
 */
function bkb_clean_form_texts( $texts ): array {
	$out  = array();
	$keys = array_filter( array_keys( bkb_default_texts( 'en' ) ), fn( $k ) => 0 !== strpos( (string) $k, 'm_' ) );
	foreach ( array_intersect_key( (array) $texts, array_flip( bkb_known_langs() ) ) as $lang => $tx ) {
		foreach ( array_intersect_key( (array) $tx, array_flip( $keys ) ) as $k => $v ) {
			if ( is_scalar( $v ) && '' !== trim( (string) $v ) ) {
				$out[ $lang ][ $k ] = wp_kses( (string) $v, array( 'a' => array( 'href' => true, 'target' => true ) ) );
			}
		}
	}
	return $out;
}

/**
 * Which services, locations, packages and options a form shows, by their codes. An empty list
 * means all of them.
 *
 * @param mixed $o The lists as sent.
 * @return array<string, list<string>>
 */
function bkb_clean_only( $o ): array {
	$o   = (array) $o;
	$out = array();
	foreach ( array( 'services', 'locations', 'packages', 'options' ) as $k ) {
		$out[ $k ] = array_values( array_unique( array_filter( array_map( 'bkb_clean_id', (array) ( $o[ $k ] ?? array() ) ) ) ) );
	}
	return $out;
}

/**
 * The items of a list ("services", "locations", "packages", "options") that a form shows.
 *
 * @param array<string, mixed>             $form A form from bkb_form().
 * @param string                           $kind The list.
 * @param array<int, array<string, mixed>> $list The items, each with an "id".
 * @return list<array<string, mixed>>
 */
function bkb_form_items( $form, $kind, $list ): array {
	$only = (array) ( $form['only'][ $kind ] ?? array() );
	if ( ! $only ) {
		return array_values( (array) $list );
	}
	return array_values( array_filter( (array) $list, fn( $x ) => in_array( (string) ( $x['id'] ?? '' ), $only, true ) ) );
}

/**
 * A form by its code: id, name, fields and look. An unknown or empty code gives the main form,
 * so old pages and widgets keep working.
 *
 * @param mixed $id The code of the form.
 * @return array{id: string, name: string, fields: array<string, mixed>, style: array<string, mixed>, only: array<string, list<string>>, layout: string, sections: list<string>, rows: list<string>, thanks: array<string, string>, texts: array<string, array<string, string>>}
 */
function bkb_form( $id = '' ): array {
	$id = (string) $id;
	if ( '' !== $id && 'main' !== $id ) {
		$f = bkb_find( bkb_cfg( 'forms' ), $id );
		if ( $f ) {
			$def = bkb_default_config();
			// An added form saved before 2.12 keeps the classic look.
			$def['style']['theme'] = 'classic';
			return array(
				'id'     => (string) $f['id'],
				'name'   => (string) $f['name'],
				'fields' => bkb_merge( $def['fields'], (array) ( $f['fields'] ?? array() ) ),
				'style'  => bkb_merge( $def['style'], (array) ( $f['style'] ?? array() ) ),
				'only'   => bkb_clean_only( $f['only'] ?? array() ),
				'layout' => bkb_clean_layout( $f['layout'] ?? '' ),
				'texts'  => (array) ( $f['texts'] ?? array() ),
			) + bkb_clean_structure( $f );
		}
	}
	return array(
		'id'     => 'main',
		'name'   => __( 'Main', 'shootbook' ),
		'fields' => (array) bkb_cfg( 'fields' ),
		'style'  => (array) bkb_cfg( 'style' ),
		'only'   => bkb_clean_only( array() ),
		'layout' => bkb_clean_layout( bkb_cfg( 'layout' ) ),
		'texts'  => array(),
	) + bkb_clean_structure( (array) bkb_cfg() );
}

/**
 * How a form is laid out: "all" shows every step at once, "steps" one step after another,
 * "request" asks for a day instead of a free time.
 *
 * @param mixed $v The saved value.
 */
function bkb_clean_layout( $v ): string {
	return in_array( $v, array( 'all', 'steps', 'request' ), true ) ? $v : 'all';
}
