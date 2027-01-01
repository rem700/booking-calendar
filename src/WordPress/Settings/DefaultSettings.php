<?php
/**
 * Default settings.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Settings;

/**
 * What a new site starts with. Labels that differ by language are stored as array( 'en' => '…', 'ru' => '…' ).
 */
final class DefaultSettings {

	/**
	 * All the settings with their default values.
	 *
	 * @return array<string, mixed>
	 */
	public static function all(): array {
		return array(
			'site_name'      => '',
			'notify'         => '',
			'from'           => '',
			'ics'            => '',
			'contact'        => '',
			'signature'      => '',
			'privacy'        => array(),
			'languages'      => array( 'en' ),
			'schedule'       => array(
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
			'services'       => array(),
			'price'          => array(
				'currency' => '',
				'before'   => false,
			),
			'locations'      => array(),
			'packages'       => array(),
			'options'        => array(),
			'fields'         => array(
				'phone'   => array( 'on' => true ),
				'details' => array(
					'on'          => false,
					'required'    => false,
					'label'       => array(),
					'placeholder' => array(),
				),
				'message' => array( 'on' => true ),
				'slang'   => array(
					'on'      => false,
					'choices' => array(),
				),
				'custom'  => array(),
				'order'   => array(),
				'name'    => array(),
				'email'   => array(),
			),
			'texts'          => array(),
			'style'          => array(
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

	/**
	 * Puts the saved values over the default ones; lists and texts by language are taken whole.
	 *
	 * @param array<mixed> $def The default values.
	 * @param array<mixed> $val The saved values.
	 * @return array<mixed>
	 */
	public static function merge( array $def, array $val ): array {
		foreach ( $val as $k => $v ) {
			if ( is_array( $v ) && isset( $def[ $k ] ) && is_array( $def[ $k ] ) && ! wp_is_numeric_array( $def[ $k ] ) && ! wp_is_numeric_array( $v ) && ! in_array( $k, array( 'days', 'texts', 'privacy', 'label', 'placeholder', 'help', 'desc' ), true ) ) {
				$def[ $k ] = self::merge( $def[ $k ], $v );
			} else {
				$def[ $k ] = $v;
			}
		}
		return $def;
	}
}
