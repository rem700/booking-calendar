<?php
/**
 * The form on the site.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Form;

use Shootbook\Booking\RequestReader;
use Shootbook\Core\Container;
use Shootbook\Core\ServiceProvider;

/**
 * The shortcodes, the block and the preview on the settings page.
 */
final class FormProvider implements ServiceProvider {

	/**
	 * Adds the services of this module that stand behind an interface.
	 *
	 * @param Container $c The plugin's services.
	 */
	public function register( Container $c ): void {
		$c->set( RequestReader::class, static fn ( Container $c ) => $c->get( FormRequestReader::class ) );
	}

	/**
	 * Adds the shortcodes, the block and the preview.
	 *
	 * @param Container $c The plugin's services.
	 */
	public function boot( Container $c ): void {
		$form = static fn ( $atts ): string => $c->get( FormView::class )->render( $atts );
		add_shortcode( 'bk_booking', $form );
		add_shortcode( 'booking_calendar', $form );
		add_action( 'init', static fn () => $c->get( FormBlock::class )->register() );
		add_action( 'enqueue_block_editor_assets', static fn () => $c->get( FormBlock::class )->editor_data() );
		add_action( 'template_redirect', static fn () => $c->get( FormPreview::class )->maybe_show(), 0 );
	}
}
