<?php
/**
 * Cleaning of the settings of a form.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Settings;

use Shootbook\Form\FieldTypes;
use Shootbook\Form\Layout;
use Shootbook\Form\Look;
use Shootbook\Texts\FormTexts;

/**
 * Keeps only what the plugin understands: fields, look, own CSS, order of the parts, texts.
 */
final class FormCleaner {

	/**
	 * The fields of a form as the settings keep them.
	 *
	 * @param mixed $f The fields as sent.
	 * @return array<string, mixed>
	 */
	public static function fields( mixed $f ): array {
		$f   = (array) $f;
		$out = array(
			'name'    => self::field( $f['name'] ?? array() ),
			'email'   => self::field( $f['email'] ?? array() ),
			'phone'   => array(
				'on'       => ! empty( $f['phone']['on'] ),
				'required' => ! empty( $f['phone']['required'] ),
			) + self::field( $f['phone'] ?? array() ),
			'details' => array(
				'on'       => ! empty( $f['details']['on'] ),
				'required' => ! empty( $f['details']['required'] ),
				'label'    => Clean::labels( $f['details']['label'] ?? array() ),
			) + self::field( $f['details'] ?? array() ),
			'message' => array(
				'on'       => ! empty( $f['message']['on'] ),
				'required' => ! empty( $f['message']['required'] ),
			) + self::field( $f['message'] ?? array() ),
			'slang'   => array(
				'on'      => ! empty( $f['slang']['on'] ),
				'choices' => array(),
			) + self::field( $f['slang'] ?? array() ),
			'custom'  => array(),
		);
		foreach ( (array) ( $f['slang']['choices'] ?? array() ) as $ch ) {
			$cid = Clean::id( $ch['id'] ?? '' );
			if ( '' !== $cid ) {
				$out['slang']['choices'][] = array(
					'id'    => $cid,
					'label' => Clean::labels( $ch['label'] ?? array() ),
					'hide'  => array_values( array_intersect( (array) ( $ch['hide'] ?? array() ), FormTexts::languages() ) ),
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
			$type        = in_array( $x['type'] ?? '', FieldTypes::all(), true ) ? $x['type'] : 'text';
			$c           = array(
				'id'        => $id,
				'type'      => $type,
				'required'  => 'note' !== $type && ! empty( $x['required'] ),
				'choices'   => array(),
				'services'  => Clean::ids( $x['services'] ?? array() ),
				'locations' => Clean::ids( $x['locations'] ?? array() ),
			) + self::field( $x );
			if ( in_array( $type, FieldTypes::with_choices(), true ) ) {
				foreach ( (array) ( $x['choices'] ?? array() ) as $ch ) {
					$cid = Clean::id( $ch['id'] ?? '' );
					if ( '' !== $cid ) {
						$c['choices'][] = array(
							'id'    => $cid,
							'label' => Clean::labels( $ch['label'] ?? array() ),
						);
					}
				}
			}
			$out['custom'][] = $c;
		}
		// The order is kept only when it differs from the usual one.
		$order        = Layout::fields( array( 'order' => $f['order'] ?? array() ) + $out );
		$out['order'] = Layout::fields( $out ) === $order ? array() : $order;
		return $out;
	}

	/**
	 * What every field can have: its own label, placeholder, a line of help below and the width.
	 *
	 * @param mixed $x The item as sent.
	 * @return array<string, mixed>
	 */
	public static function field( mixed $x ): array {
		$x = (array) $x;
		return array(
			'label'       => Clean::labels( $x['label'] ?? array() ),
			'placeholder' => Clean::labels( $x['placeholder'] ?? array() ),
			'help'        => Clean::labels( $x['help'] ?? array() ),
			'width'       => in_array( $x['width'] ?? '', array( 'half', 'full' ), true ) ? $x['width'] : '',
		);
	}

	/**
	 * What a service or a location shows on its card in the form: a description and a picture.
	 *
	 * @param mixed $x The item as sent.
	 * @return array{desc: array<string, string>, image: string}
	 */
	public static function card( mixed $x ): array {
		$x = (array) $x;
		return array(
			'desc'  => Clean::labels( $x['desc'] ?? array() ),
			'image' => esc_url_raw( (string) ( $x['image'] ?? '' ), array( 'http', 'https' ) ),
		);
	}

	/**
	 * The look of a form as the settings keep it.
	 *
	 * @param mixed $st The look as sent.
	 * @return array<string, mixed>
	 */
	public static function style( mixed $st ): array {
		$st    = (array) $st;
		$d     = DefaultSettings::all()['style'];
		$color = fn( $v, $def ) => preg_match( '/^#[0-9a-f]{3,8}$/i', (string) $v ) ? (string) $v : $def;
		$font  = fn( $v ) => preg_replace( '/[^\w\s,\'"\-]/u', '', (string) $v );
		return Look::clean( $st ) + array(
			'paper'        => $color( $st['paper'] ?? '', $d['paper'] ),
			'ink'          => $color( $st['ink'] ?? '', $d['ink'] ),
			'accent'       => $color( $st['accent'] ?? '', $d['accent'] ),
			'heading_font' => $font( $st['heading_font'] ?? '' ),
			'body_font'    => $font( $st['body_font'] ?? '' ),
			'radius'       => is_numeric( $st['radius'] ?? '' ) ? max( 0, min( 30, (int) $st['radius'] ) ) : '',
			'numbers'      => ! array_key_exists( 'numbers', $st ) || ! empty( $st['numbers'] ),
			'onecol'       => ! empty( $st['onecol'] ),
			'submit'       => Clean::labels( $st['submit'] ?? array() ),
			'css'          => self::css( $st['css'] ?? '' ),
		);
	}

	/**
	 * Own CSS of a form. It goes into a <style> element, so it may not hold "<" (no closing tag)
	 * and is cut at 100 000 characters.
	 *
	 * @param mixed $css The CSS.
	 */
	public static function css( mixed $css ): string {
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
	public static function forms( mixed $forms ): array {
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
				'fields' => self::fields( $x['fields'] ?? array() ),
				'style'  => self::style( $x['style'] ?? array() ),
				'only'   => self::only( $x['only'] ?? array() ),
				'layout' => self::layout( $x['layout'] ?? '' ),
				'texts'  => self::texts( $x['texts'] ?? array() ),
			) + self::structure( $x );
		}
		return $out;
	}

	/**
	 * The order of the steps and of the choices of a form, and its page after sending.
	 *
	 * @param mixed $x The form, or the settings for the main form.
	 * @return array{sections: list<string>, rows: list<string>, thanks: array<string, string>}
	 */
	public static function structure( mixed $x ): array {
		return array(
			'sections' => Layout::order( $x['sections'] ?? array(), Layout::SECTIONS ),
			'rows'     => Layout::order( $x['rows'] ?? array(), Layout::ROWS ),
			'thanks'   => array_filter( array_map( 'esc_url_raw', array_intersect_key( (array) ( $x['thanks'] ?? array() ), array_flip( FormTexts::languages() ) ) ), fn( $url ) => '' !== $url ),
		);
	}

	/**
	 * The texts an added form changes, by language. The e-mails are the same for all forms.
	 *
	 * @param mixed $texts The texts as sent.
	 * @return array<string, array<string, string>>
	 */
	public static function texts( mixed $texts ): array {
		$out  = array();
		$keys = array_filter( array_keys( FormTexts::defaults( 'en' ) ), fn( $k ) => 0 !== strpos( (string) $k, 'm_' ) );
		foreach ( array_intersect_key( (array) $texts, array_flip( FormTexts::languages() ) ) as $lang => $tx ) {
			foreach ( array_intersect_key( (array) $tx, array_flip( $keys ) ) as $k => $v ) {
				if ( is_scalar( $v ) && '' !== trim( (string) $v ) ) {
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
	 * Which services, locations, packages and options a form shows, by their codes. An empty list
	 * means all of them.
	 *
	 * @param mixed $o The lists as sent.
	 * @return array<string, list<string>>
	 */
	public static function only( mixed $o ): array {
		$o   = (array) $o;
		$out = array();
		foreach ( array( 'services', 'locations', 'packages', 'options' ) as $k ) {
			$out[ $k ] = array_values( array_unique( array_filter( array_map( Clean::id( ... ), (array) ( $o[ $k ] ?? array() ) ) ) ) );
		}
		return $out;
	}

	/**
	 * How a form is laid out: "all" shows every step at once, "steps" one step after another,
	 * "request" asks for a day instead of a free time.
	 *
	 * @param mixed $v The value.
	 */
	public static function layout( mixed $v ): string {
		return in_array( $v, array( 'all', 'steps', 'request' ), true ) ? $v : 'all';
	}
}
