<?php
/**
 * The look of a form: themes, colours and sizes.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Form;

/**
 * The themes of the form and the CSS variables made from its settings.
 *
 * "classic" is the look from before 2.12: three colours in the style attribute. "neutral" is the
 * standard look, light or dark. "bare" has the same variables but no styling, for forms made
 * entirely with the owner's own CSS.
 */
final class Look {

	public const THEMES = array( 'classic', 'neutral', 'bare' );

	public const SCHEMES = array( 'light', 'dark', 'auto' );

	/** The colours by scheme. The keys are the names of the CSS variables after "--bkb-". */
	public const PALETTES = array(
		'light' => array(
			'bg'         => '#ffffff',
			'surface'    => '#f4f4f6',
			'text'       => '#1b1c1f',
			'muted'      => '#5c6068',
			'line'       => '#dddfe3',
			'control'    => '#858a93',
			'primary'    => '#1b1c1f',
			'on-primary' => '#ffffff',
			'error'      => '#b3261e',
		),
		'dark'  => array(
			'bg'         => '#17181b',
			'surface'    => '#222428',
			'text'       => '#f2f2f3',
			'muted'      => '#a9adb5',
			'line'       => '#35383d',
			'control'    => '#7a7f88',
			'primary'    => '#f2f2f3',
			'on-primary' => '#17181b',
			'error'      => '#ff8a80',
		),
	);

	/** The choices of the look with a fixed list of values; the first one is the default. */
	public const CHOICES = array(
		'scheme'  => self::SCHEMES,
		'density' => array( 'normal', 'compact', 'roomy' ),
		'frame'   => array( 'line', 'none', 'shadow' ),
		'inputs'  => array( 'box', 'fill', 'line' ),
		'summary' => array( 'bottom', 'side', 'off' ),
		'choices' => array( 'buttons', 'cards', 'list' ),
	);

	/** Sizes in pixels: the least and the most. Empty means the default of the theme. */
	public const SIZES = array(
		'size'  => array( 13, 20 ),
		'width' => array( 320, 1600 ),
	);

	/**
	 * The settings of the look added in 2.12, as the settings keep them. A look without a theme
	 * was saved by an older version, so it stays classic.
	 *
	 * @param array<mixed> $st The look as sent.
	 * @return array<string, mixed>
	 */
	public static function clean( array $st ): array {
		$out = array( 'theme' => self::one_of( $st['theme'] ?? '', self::THEMES ) );
		foreach ( self::CHOICES as $k => $values ) {
			$out[ $k ] = self::one_of( $st[ $k ] ?? '', $values );
		}
		foreach ( self::SIZES as $k => [ $min, $max ] ) {
			$v         = $st[ $k ] ?? '';
			$out[ $k ] = is_numeric( $v ) ? max( $min, min( $max, (int) $v ) ) : '';
		}
		$out['price']  = ! array_key_exists( 'price', $st ) || ! empty( $st['price'] );
		$out['colors'] = array();
		$sent          = is_array( $st['colors'] ?? null ) ? $st['colors'] : array();
		foreach ( self::PALETTES as $scheme => $palette ) {
			$out['colors'][ $scheme ] = array();
			foreach ( $palette as $k => $default ) {
				$v = is_array( $sent[ $scheme ] ?? null ) ? ( $sent[ $scheme ][ $k ] ?? '' ) : '';
				$v = is_string( $v ) ? strtolower( $v ) : '';
				// A colour that is the same as the default is not kept: it follows the theme.
				if ( $v !== $default && preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6})$/', $v ) ) {
					$out['colors'][ $scheme ][ $k ] = $v;
				}
			}
		}
		return $out;
	}

	/**
	 * The classes of the form's box besides "bkb".
	 *
	 * @param array<string, mixed> $st The look from the settings.
	 * @return list<string>
	 */
	public static function classes( array $st ): array {
		$out = array();
		if ( isset( $st['numbers'] ) && ! $st['numbers'] ) {
			$out[] = 'bkb-nonum';
		}
		if ( ! empty( $st['onecol'] ) ) {
			$out[] = 'bkb-onecol';
		}
		$theme = self::one_of( $st['theme'] ?? '', self::THEMES );
		if ( 'classic' === $theme ) {
			return $out;
		}
		$c = self::clean( $st );
		array_push( $out, 'bkb-theme-' . $theme, 'bkb-density-' . $c['density'], 'bkb-frame-' . $c['frame'], 'bkb-inputs-' . $c['inputs'], 'bkb-summary-' . $c['summary'] );
		return $out;
	}

	/**
	 * The CSS variables of a form with the "neutral" or "bare" theme. The selectors weigh as much
	 * as one class, so a plain ".bkb { --bkb-primary: … }" in the owner's CSS, which comes later, wins.
	 *
	 * @param array<string, mixed> $st   The look from the settings.
	 * @param string               $form The code of the form: letters, digits, "-" and "_".
	 */
	public static function css( array $st, string $form ): string {
		$c    = self::clean( $st );
		$box  = '.bkb:where([data-form="' . $form . '"]';
		$vars = '';
		if ( '' !== $c['size'] ) {
			$vars .= '--bkb-size:' . $c['size'] . 'px;';
		}
		if ( '' !== $c['width'] ) {
			$vars .= '--bkb-width:' . $c['width'] . 'px;';
		}
		if ( is_numeric( $st['radius'] ?? '' ) ) {
			$vars .= '--bkb-radius:' . (int) $st['radius'] . 'px;';
		}
		foreach ( array(
			'body_font'    => '--bkb-font',
			'heading_font' => '--bkb-font-head',
		) as $k => $name ) {
			$font = self::css_value( $st[ $k ] ?? '' );
			if ( '' !== $font ) {
				$vars .= $name . ':' . $font . ';';
			}
		}
		$light = self::palette( 'light', $c['colors'] );
		$dark  = self::palette( 'dark', $c['colors'] );
		return $box . '){' . $vars . $light . '}'
			. $box . '[data-scheme="dark"]){' . $dark . '}'
			. '@media (prefers-color-scheme:dark){' . $box . '[data-scheme="auto"]){' . $dark . '}}';
	}

	/**
	 * The colours of a scheme as CSS declarations.
	 *
	 * @param 'light'|'dark'                       $scheme The scheme.
	 * @param array<string, array<string, string>> $own    The owner's colours by scheme.
	 */
	private static function palette( string $scheme, array $own ): string {
		$css = 'color-scheme:' . $scheme . ';';
		foreach ( array_merge( self::PALETTES[ $scheme ], $own[ $scheme ] ?? array() ) as $k => $v ) {
			$css .= '--bkb-' . $k . ':' . $v . ';';
		}
		return $css;
	}

	/**
	 * A font list without the characters that could end the declaration or the style element.
	 *
	 * @param mixed $v The value.
	 */
	private static function css_value( $v ): string {
		return is_string( $v ) ? trim( (string) preg_replace( '/[^\w\s,\'"\-]/u', '', $v ) ) : '';
	}

	/**
	 * The value when it is in the list, otherwise the first of the list.
	 *
	 * @param mixed                  $v    The value.
	 * @param non-empty-list<string> $values The allowed values.
	 */
	private static function one_of( $v, array $values ): string {
		return is_string( $v ) && in_array( $v, $values, true ) ? $v : $values[0];
	}
}
