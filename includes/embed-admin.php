<?php
/**
 * The admin page of the widget. The screen is Shootbook\WordPress\Admin\EmbedScreen,
 * its HTML is templates/admin/embed.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bkb_embed_page() {
	bkb_service_of( Shootbook\WordPress\Admin\EmbedScreen::class )->page();
}
