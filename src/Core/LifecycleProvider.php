<?php
/**
 * Start, upgrade and stop of the plugin.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core;

use Shootbook\Plugin;

/**
 * Translations, the fixed admin language, upgrades from older versions, activation and deactivation.
 */
final class LifecycleProvider implements ServiceProvider {

	/**
	 * Scheduled tasks of the plugin: removing old requests, reminders, the morning summary,
	 * Instagram and Google Calendar.
	 */
	public const CRON_HOOKS = array( 'bkb_cleanup', 'bkb_remind', 'bkb_crm_tick', 'bkb_ig_hourly', 'bkb_ig_daily', 'bkb_gcal_hourly' );

	/**
	 * Adds the services of this module.
	 *
	 * @param Container $container The plugin's services.
	 */
	public function register( Container $container ): void {
		$container->set( AdminLanguage::class, static fn ( Container $c ) => new AdminLanguage( $c->get( Plugin::class )->dir() . 'languages/' ) );
		$container->set( Upgrade::class, static fn () => new Upgrade( Plugin::VERSION ) );
	}

	/**
	 * Connects the module to WordPress.
	 *
	 * @param Container $container The plugin's services.
	 */
	public function boot( Container $container ): void {
		$file = $container->get( Plugin::class )->file();

		// Bundled translations; a newer file in wp-content/languages/plugins wins.
		add_action(
			'init',
			static function () use ( $file ): void {
				load_plugin_textdomain( 'shootbook', false, dirname( plugin_basename( $file ) ) . '/languages' );
			},
			0
		);
		add_action( 'init', static fn () => $container->get( Upgrade::class )->run(), 0 );
		add_action( 'init', static fn () => $container->get( AdminLanguage::class )->apply( (string) bkb_cfg( 'admin_lang' ) ), 1 );

		register_activation_hook(
			$file,
			static function (): void {
				bkb_crm_install();
			}
		);
		// Stop the scheduled tasks; they are set up again on the next page load after activation.
		register_deactivation_hook(
			$file,
			static function (): void {
				foreach ( self::CRON_HOOKS as $hook ) {
					wp_clear_scheduled_hook( $hook );
				}
			}
		);
	}
}
