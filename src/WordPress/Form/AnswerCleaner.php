<?php
/**
 * Answers to the own fields of a form.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Form;

use DateTime;
use Shootbook\Form\Layout;
use Shootbook\WordPress\Settings\Clean;

/**
 * Checks what the visitor wrote in the fields the owner added.
 */
final class AnswerCleaner {

	/**
	 * The answers by field code, without the empty ones; null when a required field is empty.
	 *
	 * @param mixed  $custom   The form's own fields.
	 * @param mixed  $sent     What the form sent under "extra".
	 * @param string $service  The chosen service: some fields are only for some services.
	 * @param string $location The chosen location.
	 * @return array<string, string>|null
	 */
	public static function clean( mixed $custom, mixed $sent, string $service = '', string $location = '' ): ?array {
		$sent = is_array( $sent ) ? $sent : array();
		$out  = array();
		foreach ( (array) $custom as $f ) {
			if ( 'note' === $f['type'] || ! Layout::shown( $f, $service, $location ) ) {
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
					$v = Clean::line( $v, 200 );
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
}
