<?php
/**
 * The form preview on the settings page: the form without the theme, inside a frame of the
 * settings page. Only for a user who may change the settings, and only on this site.
 *
 * @package Shootbook
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The address of the preview page.
 *
 * @return string
 */
function bkb_preview_url(): string {
	return Shootbook\WordPress\Form\FormPreview::url();
}

/**
 * The settings being edited, not yet saved, with the nonce of the settings page.
 *
 * @return void
 */
function bkb_preview_settings(): void {
	bkb_service_of( Shootbook\WordPress\Form\FormPreview::class )->use_unsaved_settings();
}

/**
 * The page with the form.
 *
 * @return void
 */
function bkb_preview_render(): void {
	bkb_service_of( Shootbook\WordPress\Form\FormPreview::class )->render();
}
