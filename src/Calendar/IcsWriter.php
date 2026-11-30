<?php
/**
 * Writer of iCal calendars.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Calendar;

/**
 * Text values, folded lines and whole calendars in the iCal format (RFC 5545).
 */
final class IcsWriter {

	/**
	 * A text value with backslashes, semicolons, commas and line breaks escaped.
	 *
	 * @param string $s Text.
	 */
	public static function escape( string $s ): string {
		return str_replace( array( '\\', ';', ',', "\r\n", "\n" ), array( '\\\\', '\\;', '\\,', '\\n', '\\n' ), $s );
	}

	/**
	 * Folds a line longer than 75 bytes without splitting a UTF-8 character.
	 *
	 * @param string $line One content line.
	 */
	public static function fold( string $line ): string {
		$out = '';
		$len = strlen( $line );
		while ( $len > 75 ) {
			$cut = 75;
			while ( $cut > 1 && ( ord( $line[ $cut ] ) & 0xC0 ) === 0x80 ) {
				--$cut; // Do not split a UTF-8 character.
			}
			$out .= substr( $line, 0, $cut ) . "\r\n ";
			$line = substr( $line, $cut );
			$len -= $cut;
		}
		return $out . $line;
	}

	/**
	 * A calendar with the given events.
	 *
	 * @param array<array<string>> $events  Lines of each VEVENT.
	 * @param string               $method  PUBLISH, REQUEST or CANCEL.
	 * @param string               $name    Name of a feed, or '' for a file.
	 * @param string               $version Plugin version for PRODID.
	 */
	public static function calendar( array $events, string $method = 'PUBLISH', string $name = '', string $version = '' ): string {
		$l = array( 'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Shootbook//' . $version . '//EN', 'CALSCALE:GREGORIAN', 'METHOD:' . $method );
		if ( '' !== $name ) {
			$l[] = 'X-WR-CALNAME:' . self::escape( $name );
			$l[] = 'X-PUBLISHED-TTL:PT15M';
			$l[] = 'REFRESH-INTERVAL;VALUE=DURATION:PT15M';
		}
		foreach ( $events as $e ) {
			$l = array_merge( $l, $e );
		}
		$l[] = 'END:VCALENDAR';
		return implode( "\r\n", array_map( array( self::class, 'fold' ), $l ) ) . "\r\n";
	}
}
