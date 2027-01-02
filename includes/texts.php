<?php
/**
 * Default texts of the form and the emails in every supported language.
 * Any string can be replaced per language in Settings → Texts.
 * Email placeholders: {name} {summary} {where} {calendar} {book_url} {site} {signature} {address} {url}.
 *
 * @package Shootbook
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Codes of the languages the form speaks.
 *
 * @return list<string>
 */
function bkb_known_langs() {
	return Shootbook\Texts\FormTexts::languages();
}

/**
 * Names of the languages by code.
 *
 * @return array<string, string>
 */
function bkb_lang_names() {
	return Shootbook\Texts\FormTexts::language_names();
}

/**
 * The default texts in a language; English for an unknown one.
 *
 * @param mixed $lang Language code.
 * @return array<string, string>
 */
function bkb_default_texts( $lang ) {
	return Shootbook\Texts\FormTexts::defaults( (string) $lang );
}

/**
 * Names of the months and of the days of the week.
 *
 * @param mixed $lang Language code.
 * @return array{0: list<string>, 1: list<string>}
 */
function bkb_calendar_words( $lang ) {
	return Shootbook\Texts\FormTexts::calendar_words( (string) $lang );
}

/**
 * Texts for a language: defaults with the site owner's changes on top.
 *
 * @param mixed $lang Language code.
 * @return array<string, mixed>
 */
function bkb_t( $lang ) {
	return bkb_service_of( Shootbook\Texts\FormTexts::class )->in( (string) $lang );
}

/**
 * Replace {placeholders}.
 *
 * @param mixed $tpl  The template.
 * @param mixed $vars Values by name.
 * @return string
 */
function bkb_fill( $tpl, $vars ) {
	return Shootbook\Texts\FormTexts::fill( $tpl, (array) $vars );
}
