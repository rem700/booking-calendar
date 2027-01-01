<?php
/**
 * The form preview on the settings page: the form without the theme, inside a frame of the
 * settings page. Only for a user who may change the settings, and only on this site.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The address of the preview page. */
function bkb_preview_url(): string {
	return add_query_arg( 'bkb_form_preview', '1', home_url( '/' ) );
}

add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['bkb_form_preview'] ) || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		bkb_preview_settings();
		bkb_preview_render();
		exit;
	},
	0
);

/** The settings being edited, not yet saved, with the nonce of the settings page. */
function bkb_preview_settings(): void {
	// phpcs:disable WordPress.Security.ValidatedSanitizedInput -- the nonce is checked, the settings go through bkb_sanitize_config().
	if ( empty( $_POST['bkb_preview'] ) || ! wp_verify_nonce( (string) ( $_POST['_wpnonce'] ?? '' ), 'bkb_preview' ) ) {
		return;
	}
	$raw = wp_unslash( (string) $_POST['bkb_preview'] );
	$c   = json_decode( is_string( $raw ) ? $raw : '', true );
	// phpcs:enable
	if ( ! is_array( $c ) ) {
		return;
	}
	$clean = bkb_sanitize_config( $c );
	add_filter( 'pre_option_bkb_config', fn() => $clean );
	add_filter( 'bkb_front_config', fn( $f ) => $f + array( 'preview' => true ) );
	bkb_cfg_reset();
}

function bkb_preview_render(): void {
	// phpcs:disable WordPress.Security.NonceVerification
	$get  = fn( $k ) => sanitize_text_field( wp_unslash( (string) ( $_GET[ $k ] ?? '' ) ) );
	$lang = strtolower( substr( $get( 'lang' ), 0, 2 ) );
	$lang = in_array( $lang, bkb_langs(), true ) ? $lang : bkb_langs()[0];
	$form = bkb_form( $get( 'form' ) )['id'];
	// phpcs:enable

	header( 'Content-Type: text/html; charset=utf-8' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( "Content-Security-Policy: frame-ancestors 'self'" );
	header( 'X-Robots-Tag: noindex' );

	$html = bkb_shortcode(
		array(
			'lang' => $lang,
			'form' => $form,
		)
	);
	Shootbook\WordPress\Scripts::enqueue( 'bkb-form-preview', 'form-preview', array( 'bk-booking' ) );
	?>
<!doctype html>
<html lang="<?php echo esc_attr( $lang ); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title><?php echo esc_html( bkb_site_name() ); ?></title>
	<?php wp_dequeue_style( 'wp-emoji-styles' ); ?>
	<?php wp_print_styles(); ?>
<style>html,body{margin:0;padding:0;background:transparent;height:auto}body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;overflow:hidden}.bkb:not([data-scheme]){max-width:none;margin:0}body:has(.bkb[data-scheme]){padding:16px}.bkb-picking *{cursor:crosshair!important}.bkb-pick{position:absolute;z-index:9;pointer-events:none;box-sizing:border-box;border:2px solid #2271b1;background:rgb(34 113 177/.12);overflow:visible}.bkb-pick span{position:absolute;left:-2px;bottom:100%;padding:3px 6px;font:600 11px/1.2 Consolas,Monaco,monospace;color:#fff;background:#2271b1;white-space:nowrap}.bkb-pick.is-top span{bottom:auto;top:0}</style>
</head>
<body class="bkb-form-preview">
	<?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<?php wp_print_scripts(); ?>
</body>
</html>
	<?php
}
