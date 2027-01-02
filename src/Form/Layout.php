<?php
/**
 * The order of the parts of a form.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Form;

/**
 * In what order a form shows its steps, the rows of the first step and its fields.
 */
final class Layout {

	/** The steps of the form. */
	public const SECTIONS = array( 'session', 'slot', 'details' );

	/** What is chosen on the "session" step. */
	public const ROWS = array( 'service', 'location', 'hours', 'options' );

	/** The fields every form knows. The owner's own fields are "x-" and their code. */
	public const FIELDS = array( 'name', 'email', 'phone', 'slang', 'details', 'message' );

	/** The fields that take half of the width unless the owner sets otherwise. */
	public const HALF = array( 'name', 'email', 'phone', 'slang' );

	/** The fields the owner can make required; name and e-mail always are. */
	public const MAY_REQUIRE = array( 'phone', 'message' );

	/**
	 * All the known names, first the saved ones in their order, then the rest.
	 *
	 * @param mixed        $saved The saved order.
	 * @param list<string> $known All the names.
	 * @return list<string>
	 */
	public static function order( $saved, array $known ): array {
		$saved = array_filter( is_array( $saved ) ? $saved : array(), 'is_string' );
		return array_values( array_unique( array_merge( array_intersect( $saved, $known ), $known ) ) );
	}

	/**
	 * The names of all the fields of a form in the order they are shown.
	 *
	 * @param array<string, mixed> $fields The fields from the settings.
	 * @return list<string>
	 */
	public static function fields( array $fields ): array {
		$own = array_map( static fn ( $f ): string => 'x-' . ( is_array( $f ) ? (string) ( $f['id'] ?? '' ) : '' ), array_values( (array) ( $fields['custom'] ?? array() ) ) );
		return self::order( $fields['order'] ?? array(), array_merge( self::FIELDS, $own ) );
	}

	/**
	 * The width of a field: "half" or "full".
	 *
	 * @param mixed  $v    The saved width.
	 * @param string $name The field.
	 */
	public static function width( $v, string $name ): string {
		if ( 'half' === $v || 'full' === $v ) {
			return $v;
		}
		return in_array( $name, self::HALF, true ) ? 'half' : 'full';
	}

	/**
	 * Whether an own field is shown for what the visitor chose. A field without conditions always is.
	 *
	 * @param array<string, mixed> $field    The own field, with "services" and "locations".
	 * @param string               $service  The chosen service.
	 * @param string               $location The chosen location.
	 */
	public static function shown( array $field, string $service, string $location ): bool {
		$services  = (array) ( $field['services'] ?? array() );
		$locations = (array) ( $field['locations'] ?? array() );
		return ( ! $services || in_array( $service, $services, true ) ) && ( ! $locations || in_array( $location, $locations, true ) );
	}
}
