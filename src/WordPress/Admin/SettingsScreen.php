<?php
/**
 * The settings page.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Admin;

use Shootbook\Admin\View;
use Shootbook\Core\Settings;
use Shootbook\Form\Look;
use Shootbook\Form\Recipes;
use Shootbook\Texts\FormTexts;
use Shootbook\WordPress\Form\FormPreview;
use Shootbook\WordPress\IcsFeeds;
use Shootbook\WordPress\Replies;
use Shootbook\WordPress\Scripts;
use Shootbook\WordPress\Settings\SettingsCleaner;

/**
 * Booking settings: the editor, saving, the export, and the link from the list of plugins.
 */
final class SettingsScreen implements Screen {

	public const SLUG = 'bkb-settings';

	/**
	 * Sets up the service.
	 *
	 * @param View        $view Templates.
	 * @param FormActions $forms Form handlers.
	 * @param IcsFeeds    $feeds iCal feeds.
	 * @param Settings    $settings The settings.
	 */
	public function __construct(
		private readonly View $view,
		private readonly FormActions $forms,
		private readonly IcsFeeds $feeds,
		private readonly Settings $settings
	) {
	}

	/** Adds the menu item, the scripts, the forms and the plugin link. */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'scripts' ) );
		$this->forms->admin( 'bkb_save_config', $this->save( ... ) );
		$this->forms->admin( 'bkb_export', $this->export( ... ) );
		add_filter( 'plugin_action_links_' . plugin_basename( BKB_DIR . 'bk-booking.php' ), array( $this, 'plugin_link' ) );
	}

	/** The menu item under Bookings. */
	public function menu(): void {
		add_submenu_page( 'edit.php?post_type=bk_booking', __( 'Booking settings', 'shootbook' ), __( 'Settings', 'shootbook' ), 'manage_options', self::SLUG, array( $this, 'page' ) );
	}

	/**
	 * The editor script with the settings, the default texts and whether the calendar addresses answer.
	 *
	 * @param string $hook The admin page.
	 */
	public function scripts( string $hook ): void {
		if ( 'bk_booking_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'bkb-admin', BKB_URL . 'assets/admin.css', array(), BKB_VER );
		Scripts::enqueue( 'bkb-admin', 'admin' );
		wp_enqueue_media(); // Pictures of services and locations.
		$editor = wp_enqueue_code_editor(
			array(
				'type'       => 'text/css',
				'codemirror' => array( 'lint' => false ), // Its checker is older than :is() and @container and calls them errors.
			)
		); // False when the user has the highlighting off.
		wp_set_script_translations( 'bkb-admin', 'shootbook', BKB_DIR . 'languages' );
		$texts = array();
		foreach ( FormTexts::languages() as $l ) {
			$texts[ $l ] = FormTexts::defaults( (string) $l );
		}
		$status = array();
		foreach ( $this->feeds->urls() as $url ) {
			$ics      = $this->feeds->fetch( (string) $url );
			$status[] = str_contains( $ics, 'BEGIN:VCALENDAR' ) ? substr_count( $ics, 'BEGIN:VEVENT' ) : -1;
		}
		wp_add_inline_script(
			'bkb-admin',
			'window.BKB_ADMIN=' . wp_json_encode(
				array(
					'config'    => $this->settings->all(),
					'langs'     => FormTexts::language_names(),
					'texts'     => $texts,
					'icsStatus' => $status,
					'replies'   => Replies::defaults(),
					'palettes'  => Look::PALETTES,
					'recipes'   => array_values( Recipes::all() ),
					'editor'    => $editor ? $editor : null,
					'guideUrl'  => GuideScreen::url(),
					'preview'   => array(
						'url'   => FormPreview::url(),
						'nonce' => wp_create_nonce( 'bkb_preview' ),
					),
					// The script escapes the address itself, so it gets "&", not the "&amp;" of wp_nonce_url().
					'exportUrl' => add_query_arg(
						array(
							'action'   => 'bkb_export',
							'_wpnonce' => wp_create_nonce( 'bkb_export' ),
						),
						admin_url( 'admin-post.php' )
					),
				)
			) . ';',
			'before'
		);
	}

	/** The page. */
	public function page(): void {
		$this->view->render(
			'admin/settings',
			array(
				'saved'    => isset( $_GET['bkb_saved'] ) ? sanitize_key( $_GET['bkb_saved'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks a notice.
				'post_url' => admin_url( 'admin-post.php' ),
			)
		);
	}

	/** Saves the settings the editor sent as JSON. */
	public function save(): never {
		$raw = wp_unslash( $_POST['bkb_config_json'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing -- JSON, cleaned by bkb_sanitize_config(); nonce checked in FormActions.
		$c   = json_decode( (string) $raw, true );
		$ok  = is_array( $c );
		if ( $ok ) {
			update_option( 'bkb_config', SettingsCleaner::clean( $c ), false );
		}
		FormActions::back( 'edit.php?post_type=bk_booking&page=' . self::SLUG . '&bkb_saved=' . ( $ok ? 'ok' : 'bad' ) );
	}

	/** The settings as a JSON file, without the private calendar address. */
	public function export(): never {
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="booking-settings-' . gmdate( 'Y-m-d' ) . '.json"' );
		$c = $this->settings->all();
		unset( $c['ics'] ); // The private calendar address stays on this site.
		echo wp_json_encode( $c, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		exit;
	}

	/**
	 * Settings link in the list of plugins.
	 *
	 * @param array<string> $links Links of the plugin.
	 * @return array<string>
	 */
	public function plugin_link( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'edit.php?post_type=bk_booking&page=' . self::SLUG ) ) . '">' . esc_html__( 'Settings', 'shootbook' ) . '</a>' );
		return $links;
	}
}
