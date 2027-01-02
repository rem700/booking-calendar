<?php
/**
 * Kinds of fields.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Form;

/**
 * What fields a form can add.
 */
final class FieldTypes {

	/**
	 * All the kinds: a line, a longer text, a list to choose from, buttons to choose one, several ticks,
	 * a tick, a number, a phone, a link, a date, a time, and a text between the fields, which asks for nothing.
	 *
	 * @return list<string>
	 */
	public static function all(): array {
		return array( 'text', 'textarea', 'choice', 'radio', 'multi', 'check', 'number', 'tel', 'url', 'date', 'time', 'note' );
	}

	/**
	 * Kinds of fields with a list of choices.
	 *
	 * @return list<string>
	 */
	public static function with_choices(): array {
		return array( 'choice', 'radio', 'multi' );
	}
}
