<?php
/**
 * The form on the site.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Form;

use Shootbook\Core\Container;
use Shootbook\Core\ServiceProvider;

/**
 * The shortcodes and the preview on the settings page.
 */
final class FormProvider implements ServiceProvider {

	/**
	 * The container makes the services of this module by itself.
	 *
	 * @param Container $c The plugin's services.
	 */
	public function register( Container $c ): void {
	}

	/**
	 * Adds the shortcodes and the preview.
	 *
	 * @param Container $c The plugin's services.
	 */
	public function boot( Container $c ): void {
		add_shortcode( 'bk_booking', 'bkb_shortcode' );
		add_shortcode( 'booking_calendar', 'bkb_shortcode' );
		add_action( 'template_redirect', static fn () => $c->get( FormPreview::class )->maybe_show(), 0 );
	}
}
