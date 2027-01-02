<?php
/**
 * Settings: one option `bkb_config` holds everything the site owner can change.
 * Labels that differ by language are stored as array( 'en' => '…', 'ru' => '…' ).
 *
 * @package Shootbook
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * All the settings with their default values.
 *
 * @return array<string, mixed>
 */
function bkb_default_config() {
	return Shootbook\WordPress\Settings\DefaultSettings::all();
}

/**
 * The saved settings merged over the defaults (Shootbook\Core\Settings).
 *
 * @param mixed $key   A top-level key, or null for all the settings.
 * @param bool  $reset Read the option again.
 * @return mixed
 */
function bkb_cfg( $key = null, $reset = false ) {
	$settings = bkb_service_of( Shootbook\Core\Settings::class );
	if ( $reset ) {
		$settings->reset();
	}
	return null === $key ? $settings->all() : $settings->get( (string) $key );
}

/**
 * Read the settings again after they were changed in this request.
 *
 * @return void
 */
function bkb_cfg_reset() {
	bkb_service_of( Shootbook\Core\Settings::class )->reset();
}

/**
 * Puts the saved values over the default ones; lists and texts by language are taken whole.
 *
 * @param mixed $def The default values.
 * @param mixed $val The saved values.
 * @return array<mixed>
 */
function bkb_merge( $def, $val ) {
	return Shootbook\WordPress\Settings\DefaultSettings::merge( (array) $def, (array) $val );
}

/**
 * The name from the settings, otherwise the title of the site.
 *
 * @return string
 */
function bkb_site_name() {
	return bkb_service_of( Shootbook\WordPress\SiteProfile::class )->name();
}

/**
 * All addresses that get new requests (the setting may hold several, separated by commas).
 *
 * @return non-empty-list<string>
 */
function bkb_notify_emails() {
	return bkb_service_of( Shootbook\WordPress\SiteProfile::class )->notify_emails();
}

/**
 * The main address: the first one.
 *
 * @return string
 */
function bkb_notify_email() {
	return bkb_service_of( Shootbook\WordPress\SiteProfile::class )->notify_email();
}

/**
 * Where clients' answers go: the sender address if set, otherwise the first notification address.
 *
 * @return string
 */
function bkb_reply_to() {
	return bkb_service_of( Shootbook\WordPress\SiteProfile::class )->reply_to();
}

/**
 * Languages the form speaks on this site.
 *
 * @return non-empty-list<string>
 */
function bkb_langs() {
	return bkb_service_of( Shootbook\WordPress\SiteProfile::class )->languages();
}

/**
 * Text in the given language from array( lang => text ), falling back to English, then to anything.
 *
 * @param mixed $labels   Labels.
 * @param mixed $lang     Language code.
 * @param mixed $fallback What to give when there is no text.
 * @return string
 */
function bkb_l( $labels, $lang, $fallback = '' ) {
	return Shootbook\Core\Labels::pick( $labels, (string) $lang, (string) $fallback );
}

/**
 * Language for the team: the admin's own language in WP admin, otherwise the site language, if the form
 * knows it; English otherwise. Request details for the team (screens, e-mails, calendar links) use it.
 *
 * @return string
 */
function bkb_admin_lang() {
	return bkb_service_of( Shootbook\WordPress\SiteProfile::class )->admin_language();
}

/**
 * Language of the current page: shortcode attribute, Polylang, WPML or the site locale.
 *
 * @param mixed $forced A language given in the shortcode or the block.
 * @return string
 */
function bkb_page_lang( $forced = '' ) {
	return bkb_service_of( Shootbook\WordPress\SiteProfile::class )->page_language( (string) $forced );
}

/* ---------- lookups ---------- */

/**
 * The item of a list with this id, or null.
 *
 * @param mixed $list The items.
 * @param mixed $id   Its id.
 * @return array<string, mixed>|null
 */
function bkb_find( $list, $id ) {
	return Shootbook\Core\Labels::find( $list, $id );
}

/**
 * A service, or null.
 *
 * @param mixed $id Its id.
 * @return array<string, mixed>|null
 */
function bkb_service( $id ) {
	return bkb_service_of( Shootbook\Catalog\Catalog::class )->service( $id );
}

/**
 * A location, or null.
 *
 * @param mixed $id Its id.
 * @return array<string, mixed>|null
 */
function bkb_location( $id ) {
	return bkb_service_of( Shootbook\Catalog\Catalog::class )->location( $id );
}

/**
 * Name of a service in a language; the id when the service is gone.
 *
 * @param mixed $id   Its id.
 * @param mixed $lang Language code.
 * @return string
 */
function bkb_service_label( $id, $lang ) {
	return bkb_service_of( Shootbook\Catalog\Catalog::class )->service_label( $id, (string) $lang );
}

/**
 * Name of a location in a language; the id when the location is gone.
 *
 * @param mixed $id   Its id.
 * @param mixed $lang Language code.
 * @return string
 */
function bkb_location_label( $id, $lang ) {
	return bkb_service_of( Shootbook\Catalog\Catalog::class )->location_label( $id, (string) $lang );
}

/**
 * Durations offered, in hours.
 *
 * @return non-empty-list<float>
 */
function bkb_durations() {
	return bkb_schedule()->durations();
}

/**
 * See Shootbook\Schedule\Schedule::valid_duration().
 *
 * @param mixed $h H.
 * @return ?float
 */
function bkb_valid_duration( $h ) {
	return bkb_schedule()->valid_duration( $h );
}

/**
 * Total blocked time in seconds: chosen duration plus preparation.
 *
 * @param mixed $h H.
 * @return int
 */
function bkb_block_seconds( $h ) {
	return bkb_schedule()->block_seconds( (float) $h );
}

/**
 * Working hours for an ISO weekday (1 = Mon … 7 = Sun) and a location: array( open, close ) in hours, or null when closed.
 *
 * @param mixed $wd Wd.
 * @param mixed $loc Loc.
 * @return array{0: float, 1: float}|null
 */
function bkb_hours( $wd, $loc = '' ) {
	return bkb_schedule()->hours( (int) $wd, bkb_location_obj( (string) $loc ) );
}

/**
 * The schedule part of the settings.
 *
 * @return Shootbook\Schedule\Schedule
 */
function bkb_schedule(): Shootbook\Schedule\Schedule {
	return Shootbook\Schedule\Schedule::from_array( (array) bkb_cfg( 'schedule' ) );
}

/**
 * A location of the settings for the schedule classes, or null.
 *
 * @param string $id Location id.
 * @return Shootbook\Schedule\Location|null
 */
function bkb_location_obj( string $id ): ?Shootbook\Schedule\Location {
	$l = '' === $id ? null : bkb_location( $id );
	return $l ? Shootbook\Schedule\Location::from_array( $l ) : null;
}

/**
 * A package, or null.
 *
 * @param mixed $id Its id.
 * @return array<string, mixed>|null
 */
function bkb_package( $id ) {
	return bkb_service_of( Shootbook\Catalog\Catalog::class )->package( $id );
}

/**
 * A package with this id that can be booked at a location, or null.
 *
 * @param mixed $id  Its id.
 * @param mixed $loc Location id.
 * @return array<string, mixed>|null
 */
function bkb_package_at( $id, $loc ) {
	return bkb_service_of( Shootbook\Catalog\Catalog::class )->package_at( $id, $loc );
}

/**
 * Name of a package in a language; the id when the package is gone.
 *
 * @param mixed $id   Its id.
 * @param mixed $lang Language code.
 * @return string
 */
function bkb_package_label( $id, $lang ) {
	return bkb_service_of( Shootbook\Catalog\Catalog::class )->package_label( $id, (string) $lang );
}

/**
 * Options that apply at a location.
 *
 * @param mixed $loc Location id.
 * @return list<array<string, mixed>>
 */
function bkb_options_for( $loc ) {
	return bkb_service_of( Shootbook\Catalog\Catalog::class )->options_for( $loc );
}

/**
 * "1 h", "30 min", "1 h 30 min" in the page language.
 *
 * @param mixed $m Minutes.
 * @param mixed $t Texts of the form.
 * @return string
 */
function bkb_fmt_minutes( $m, $t ) {
	return Shootbook\Texts\FormTexts::minutes( $m, (array) $t );
}

/**
 * A length in hours as text, like bkb_fmt_minutes().
 *
 * @param mixed $h Hours.
 * @param mixed $t Texts of the form.
 * @return string
 */
function bkb_fmt_hours( $h, $t ) {
	return Shootbook\Texts\FormTexts::hours( $h, (array) $t );
}

/* ---------- import: keep only what the plugin understands ---------- */

/**
 * Texts by language; unknown languages are left out.
 *
 * @param mixed $v The value.
 * @return array<string, string>
 */
function bkb_clean_labels( $v ) {
	return Shootbook\WordPress\Settings\Clean::labels( $v );
}

/**
 * A code: letters, digits, spaces, "_", "." and "-", up to 60 characters.
 *
 * @param mixed $v The value.
 * @return string
 */
function bkb_clean_id( $v ) {
	return Shootbook\WordPress\Settings\Clean::id( $v );
}

/**
 * Opening hours by day of the week, 1 (Monday) to 7: array( open, close ), or null for a day off.
 *
 * @param mixed $v The value.
 * @return array<int|string, array{0: float, 1: float}|null>
 */
function bkb_clean_days( $v ) {
	return Shootbook\WordPress\Settings\Clean::days( $v );
}

/**
 * A price from the settings: a number from 0 up, with at most two decimals.
 *
 * @param mixed $v The value.
 * @return float|int
 */
function bkb_clean_amount( $v ) {
	return Shootbook\WordPress\Settings\Clean::amount( $v );
}

/**
 * The price rules from the settings (see Shootbook\Pricing\PriceCalculator).
 *
 * @param mixed $rules Rules as sent from the settings page.
 * @return list<array<string, mixed>>
 */
function bkb_clean_price_rules( $rules ): array {
	return Shootbook\WordPress\Settings\SettingsCleaner::price_rules( $rules );
}

/**
 * The settings as they are saved.
 *
 * @param mixed $c The settings as sent.
 * @return array<string, mixed>
 */
function bkb_sanitize_config( $c ) {
	return Shootbook\WordPress\Settings\SettingsCleaner::clean( $c );
}

/**
 * The fields of a form as the settings keep them.
 *
 * @param mixed $f The fields as sent.
 * @return array<string, mixed>
 */
function bkb_clean_fields( $f ): array {
	return Shootbook\WordPress\Settings\FormCleaner::fields( $f );
}

/**
 * What every field can have: its own label, placeholder, a line of help below and the width.
 *
 * @param mixed $x The field as sent.
 * @return array<string, mixed>
 */
function bkb_clean_field( $x ): array {
	return Shootbook\WordPress\Settings\FormCleaner::field( $x );
}

/**
 * What a service or a location shows on its card in the form: a description and a picture.
 *
 * @param mixed $x The service or location as sent.
 * @return array{desc: array<string, string>, image: string}
 */
function bkb_clean_card( $x ): array {
	return Shootbook\WordPress\Settings\FormCleaner::card( $x );
}

/**
 * A list of codes without empty and repeated ones.
 *
 * @param mixed $ids The codes as sent.
 * @return list<string>
 */
function bkb_clean_ids( $ids ): array {
	return Shootbook\WordPress\Settings\Clean::ids( $ids );
}

/**
 * Kinds of the fields a form can add: a line, a longer text, a list to choose from, buttons to
 * choose one, several ticks, a tick, a number, a phone, a link, a date, a time, and a text
 * between the fields, which asks for nothing.
 *
 * @return list<string>
 */
function bkb_field_types(): array {
	return Shootbook\Form\FieldTypes::all();
}

/**
 * Kinds of fields with a list of choices.
 *
 * @return list<string>
 */
function bkb_choice_types(): array {
	return Shootbook\Form\FieldTypes::with_choices();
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
	return Shootbook\WordPress\Form\AnswerCleaner::clean( $custom, $sent, $service, $location );
}

/**
 * The look of a form as the settings keep it.
 *
 * @param mixed $st The look as sent.
 * @return array<string, mixed>
 */
function bkb_clean_style( $st ): array {
	return Shootbook\WordPress\Settings\FormCleaner::style( $st );
}

/**
 * Own CSS of a form. It goes into a <style> element, so it may not hold "<" (no closing tag)
 * and is cut at 100 000 characters.
 *
 * @param mixed $css The CSS.
 */
function bkb_clean_css( $css ): string {
	return Shootbook\WordPress\Settings\FormCleaner::css( $css );
}

/**
 * The forms added next to the main one. The main form keeps its fields and look in the
 * top-level "fields" and "style", as before; each added form has its own copy.
 *
 * @param mixed $forms The forms as sent.
 * @return list<array<string, mixed>>
 */
function bkb_clean_forms( $forms ): array {
	return Shootbook\WordPress\Settings\FormCleaner::forms( $forms );
}

/**
 * The order of the steps and of the choices of a form, and its page after sending.
 *
 * @param array<string, mixed> $x The form, or the settings for the main form.
 * @return array{sections: list<string>, rows: list<string>, thanks: array<string, string>}
 */
function bkb_clean_structure( $x ): array {
	return Shootbook\WordPress\Settings\FormCleaner::structure( $x );
}

/**
 * The texts an added form changes, by language. The e-mails are the same for all forms.
 *
 * @param mixed $texts The texts as sent.
 * @return array<string, array<string, string>>
 */
function bkb_clean_form_texts( $texts ): array {
	return Shootbook\WordPress\Settings\FormCleaner::texts( $texts );
}

/**
 * Which services, locations, packages and options a form shows, by their codes. An empty list
 * means all of them.
 *
 * @param mixed $o The lists as sent.
 * @return array<string, list<string>>
 */
function bkb_clean_only( $o ): array {
	return Shootbook\WordPress\Settings\FormCleaner::only( $o );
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
	return Shootbook\WordPress\Form\Forms::items( (array) $form, (string) $kind, $list );
}

/**
 * A form by its code: id, name, fields and look. An unknown or empty code gives the main form,
 * so old pages and widgets keep working.
 *
 * @param mixed $id The code of the form.
 * @return array{id: string, name: string, fields: array<string, mixed>, style: array<string, mixed>, only: array<string, list<string>>, layout: string, sections: list<string>, rows: list<string>, thanks: array<string, string>, texts: array<string, array<string, string>>}
 */
function bkb_form( $id = '' ): array {
	return bkb_service_of( Shootbook\WordPress\Form\Forms::class )->find( $id );
}

/**
 * How a form is laid out: "all" shows every step at once, "steps" one step after another,
 * "request" asks for a day instead of a free time.
 *
 * @param mixed $v The saved value.
 */
function bkb_clean_layout( $v ): string {
	return Shootbook\WordPress\Settings\FormCleaner::layout( $v );
}
