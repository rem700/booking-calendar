<?php
/**
 * The admin page of the widget.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Admin;

use Shootbook\Admin\View;
use Shootbook\WordPress\Scripts;

/**
 * Form on other sites: the code to paste into Framer, Webflow, Tilda or Wix, a preview,
 * and the sites that may show the form.
 */
final class EmbedScreen implements Screen {

	public const SLUG = 'bkb-embed';

	/**
	 * Sets up the screen.
	 *
	 * @param View        $view  Templates.
	 * @param FormActions $forms Form handlers.
	 */
	public function __construct( private readonly View $view, private readonly FormActions $forms ) {
	}

	/** Adds the menu item, the scripts and the form. */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ), 22 );
		add_action( 'admin_enqueue_scripts', array( $this, 'scripts' ) );
		$this->forms->admin( 'bkb_embed_sites', $this->save_sites( ... ) );
	}

	/** The menu item under Bookings. */
	public function menu(): void {
		add_submenu_page( 'edit.php?post_type=bk_booking', __( 'Form on other sites', 'shootbook' ), __( 'Site widget', 'shootbook' ), 'manage_options', self::SLUG, array( $this, 'page' ) );
	}

	/**
	 * Scripts of the page, with the addresses and colours the code builder needs.
	 *
	 * @param string $hook The admin page.
	 */
	public function scripts( string $hook ): void {
		if ( 'bk_booking_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'bkb-admin', BKB_URL . 'assets/admin.css', array(), BKB_VER );
		Scripts::enqueue( 'bkb-embed-admin', 'embed-admin' );
		$s = (array) bkb_cfg( 'style' );
		wp_add_inline_script(
			'bkb-embed-admin',
			'window.BKB_EMBED=' . wp_json_encode(
				array(
					'form'   => bkb_embed_url(),
					'script' => bkb_embed_script_url(),
					'style'  => array(
						'ink'    => $s['ink'],
						'paper'  => $s['paper'],
						'accent' => $s['accent'],
					),
					'copied' => __( 'Copied', 'shootbook' ),
					'lang'   => bkb_admin_lang(),
				)
			) . ';',
			'before'
		);
	}

	/** The page. */
	public function page(): void {
		$names = bkb_lang_names();
		$langs = array();
		foreach ( bkb_langs() as $l ) {
			$langs[ $l ] = $names[ $l ] ?? $l;
		}
		$this->view->render(
			'admin/embed',
			array(
				'saved'    => ! empty( $_GET['bkb_saved'] ), // phpcs:ignore WordPress.Security.NonceVerification -- only shows a notice.
				'langs'    => $langs,
				'forms'    => array_column( (array) bkb_cfg( 'forms' ), 'name', 'id' ),
				'sites'    => (string) bkb_embed_get()['sites'],
				'post_url' => admin_url( 'admin-post.php' ),
			)
		);
	}

	/** Saves the list of sites that may show the form. */
	public function save_sites(): never {
		bkb_embed_save( sanitize_textarea_field( wp_unslash( (string) ( $_POST['sites'] ?? '' ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification -- checked in FormActions.
		FormActions::back( 'edit.php?post_type=bk_booking&page=' . self::SLUG . '&bkb_saved=1#bkb-embed-sites' );
	}
}
