<?php
/**
 * The guide to setting up the booking form.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Admin;

use Shootbook\Admin\View;
use Shootbook\Form\Look;
use Shootbook\Form\Recipes;
use Shootbook\WordPress\Form\FormPreview;
use Shootbook\WordPress\Scripts;
use Shootbook\WordPress\SiteProfile;

/**
 * Requests → Form guide: how to build, style and place the form, with all classes and variables.
 * The text is in templates/admin/guide/, one file per admin language.
 */
final class GuideScreen implements Screen {

	public const SLUG = 'bkb-guide';

	/**
	 * Sets up the service.
	 *
	 * @param View        $view Templates.
	 * @param SiteProfile $site Name, languages and addresses of the site.
	 */
	public function __construct(
		private readonly View $view,
		private readonly SiteProfile $site
	) {
	}

	/** Adds the menu item and the scripts. */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'scripts' ) );
	}

	/** The address of the page. */
	public static function url(): string {
		return admin_url( 'edit.php?post_type=bk_booking&page=' . self::SLUG );
	}

	/** The menu item under Requests. */
	public function menu(): void {
		add_submenu_page( 'edit.php?post_type=bk_booking', __( 'Guide to the booking form', 'shootbook' ), __( 'Form guide', 'shootbook' ), 'manage_options', self::SLUG, array( $this, 'page' ) );
	}

	/**
	 * The styles and the script of the page.
	 *
	 * @param string $hook The admin page.
	 */
	public function scripts( string $hook ): void {
		if ( 'bk_booking_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'bkb-admin', BKB_URL . 'assets/admin.css', array(), BKB_VER );
		wp_enqueue_style( 'bkb-guide', BKB_URL . 'assets/guide.css', array( 'bkb-admin' ), BKB_VER );
		Scripts::enqueue( 'bkb-guide', 'guide' );
		wp_set_script_translations( 'bkb-guide', 'shootbook', BKB_DIR . 'languages' );
	}

	/** The page. */
	public function page(): void {
		$recipes = array();
		foreach ( Recipes::all() as $id => $r ) {
			$recipes[ $id ] = array(
				'title' => $r['title'],
				'css'   => Recipes::for_form( $r['css'] ),
			);
		}
		$this->view->render(
			'admin/guide',
			array(
				'lang'     => 'ru' === $this->site->admin_language() ? 'ru' : 'en',
				'settings' => admin_url( 'edit.php?post_type=bk_booking&page=' . SettingsScreen::SLUG ),
				'preview'  => add_query_arg( 'lang', $this->site->admin_language(), FormPreview::url() ),
				'palettes' => Look::PALETTES,
				'recipes'  => $recipes,
				'view'     => $this->view,
			)
		);
	}
}
