<?php
/**
 * Preview of the form in the settings.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Form;

use Shootbook\Core\Settings;
use Shootbook\WordPress\Scripts;
use Shootbook\WordPress\Settings\SettingsCleaner;
use Shootbook\WordPress\SiteProfile;

/**
 * The form without the theme, inside a frame of the settings page. Only for a user who may change
 * the settings, and only on this site.
 */
final class FormPreview {

	/**
	 * Sets up the service.
	 *
	 * @param Settings    $settings The settings.
	 * @param Forms       $forms    The forms.
	 * @param SiteProfile $site     Name, addresses and languages of the site.
	 * @param FormView    $view     The form.
	 */
	public function __construct(
		private readonly Settings $settings,
		private readonly Forms $forms,
		private readonly SiteProfile $site,
		private readonly FormView $view
	) {
	}

	/**
	 * The address of the preview page.
	 */
	public static function url(): string {
		return add_query_arg( 'bkb_form_preview', '1', home_url( '/' ) );
	}

	/**
	 * Shows the preview when its address is asked for.
	 */
	public function maybe_show(): void {
		if ( empty( $_GET['bkb_form_preview'] ) || ! current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$this->use_unsaved_settings();
		$this->render();
		exit;
	}

	/**
	 * Takes the settings being edited, not yet saved, when they come with the nonce of the settings page.
	 */
	public function use_unsaved_settings(): void {
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput -- the nonce is checked, the settings go through SettingsCleaner::clean().
		if ( empty( $_POST['bkb_preview'] ) || ! wp_verify_nonce( (string) ( $_POST['_wpnonce'] ?? '' ), 'bkb_preview' ) ) {
			return;
		}
		$raw = wp_unslash( (string) $_POST['bkb_preview'] );
		$c   = json_decode( is_string( $raw ) ? $raw : '', true );
		// phpcs:enable
		if ( ! is_array( $c ) ) {
			return;
		}
		$clean = SettingsCleaner::clean( $c );
		add_filter( 'pre_option_bkb_config', fn() => $clean );
		add_filter( 'bkb_front_config', fn( $f ) => $f + array( 'preview' => true ) );
		$this->settings->reset();
	}

	/**
	 * The page with the form.
	 */
	public function render(): void {
		// phpcs:disable WordPress.Security.NonceVerification
		$get  = fn( $k ) => sanitize_text_field( wp_unslash( (string) ( $_GET[ $k ] ?? '' ) ) );
		$lang = strtolower( substr( $get( 'lang' ), 0, 2 ) );
		$lang = in_array( $lang, $this->site->languages(), true ) ? $lang : $this->site->languages()[0];
		$form = $this->forms->find( $get( 'form' ) )['id'];
		// phpcs:enable

		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( "Content-Security-Policy: frame-ancestors 'self'" );
		header( 'X-Robots-Tag: noindex' );

		$html = $this->view->render(
			array(
				'lang' => $lang,
				'form' => $form,
			)
		);
		Scripts::enqueue( 'bkb-form-preview', 'form-preview', array( 'bk-booking' ) );
		?>
	<!doctype html>
	<html lang="<?php echo esc_attr( $lang ); ?>">
	<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<meta name="robots" content="noindex">
	<title><?php echo esc_html( $this->site->name() ); ?></title>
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
}
