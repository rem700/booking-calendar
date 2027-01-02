<?php
/**
 * Instagram in the admin: the connection page, the Direct box in the client card
 * and the "Send to Direct" button under ready-made replies.
 *
 * @package Shootbook
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * The connection page is Shootbook\WordPress\Admin\InstagramScreen, its HTML is
 * templates/admin/instagram.php; the Direct box of the client card is templates/admin/instagram/direct-box.php.
 * The functions below stay for add-ons.
 */

/**
 * See Shootbook\WordPress\Admin\InstagramScreen::page().
 *
 * @return void
 */
function bkb_ig_page() {
	bkb_service_of( Shootbook\WordPress\Admin\InstagramScreen::class )->page();
}

/**
 * See Shootbook\WordPress\Admin\InstagramScreen::back().
 *
 * @param mixed $args Args.
 * @return void
 */
function bkb_ig_back( $args ) {
	Shootbook\WordPress\Admin\InstagramScreen::back( (array) $args );
}

/**
 * See Shootbook\WordPress\Admin\InstagramScreen::enqueue().
 *
 * @return void
 */
function bkb_ig_enqueue() {
	Shootbook\WordPress\Admin\InstagramScreen::enqueue();
}
