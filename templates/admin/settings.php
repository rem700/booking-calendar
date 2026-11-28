<?php
/**
 * The settings page. The editor itself is drawn by assets/admin.js from window.BKB_ADMIN.
 *
 * @package Shootbook
 *
 * @var array{saved: string, post_url: string} $v
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap bkb-admin">
	<h1><?php esc_html_e( 'Booking settings', 'shootbook' ); ?></h1>
	<?php if ( 'ok' === $v['saved'] ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved.', 'shootbook' ); ?></p></div>
	<?php elseif ( 'bad' === $v['saved'] ) : ?>
		<div class="notice notice-error"><p><?php esc_html_e( 'Could not read the settings. Check the JSON.', 'shootbook' ); ?></p></div>
	<?php endif; ?>
	<p class="description">
	<?php
	/* translators: 1: [booking_calendar] shortcode, 2: [bk_booking] shortcode */
	printf( esc_html__( 'Add the booking form to a page with the shortcode %1$s (or %2$s). The form follows the page language (Polylang, WPML or the site language).', 'shootbook' ), '<code>[booking_calendar]</code>', '<code>[bk_booking]</code>' );
	?>
	</p>
	<form method="post" action="<?php echo esc_url( $v['post_url'] ); ?>" id="bkb-settings-form">
		<input type="hidden" name="action" value="bkb_save_config">
		<?php wp_nonce_field( 'bkb_save_config' ); ?>
		<input type="hidden" name="bkb_config_json" id="bkb-config-json" value="">
		<div id="bkb-editor"><p><?php esc_html_e( 'Loading…', 'shootbook' ); ?></p></div>
		<p class="submit"><button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Save settings', 'shootbook' ); ?></button></p>
	</form>
</div>
