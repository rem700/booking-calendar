<?php
/**
 * Start, upgrade and stop of the plugin.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Core\Container;
use Shootbook\Core\ServiceProvider;
use Shootbook\Core\Settings;
use Shootbook\Core\Tasks\RecurringTasks;
use Shootbook\Plugin;

/**
 * Translations, the fixed admin language, upgrades from older versions, activation and deactivation.
 */
final class LifecycleProvider implements ServiceProvider {

	/**
	 * Adds the services of this module.
	 *
	 * @param Container $container The plugin's services.
	 */
	public function register( Container $container ): void {
		$container->set( AdminLanguage::class, static fn ( Container $c ) => new AdminLanguage( $c->get( Plugin::class )->dir() . 'languages/' ) );
		$container->set( Upgrade::class, static fn ( Container $c ) => new Upgrade( Plugin::VERSION, $c->get( Settings::class ) ) );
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
		add_action( 'admin_init', static fn () => $container->get( Upgrade::class )->first_settings() );
		add_action( 'init', static fn () => $container->get( AdminLanguage::class )->apply( (string) $container->get( Settings::class )->get( 'admin_lang' ) ), 1 );

		register_activation_hook(
			$file,
			static function (): void {
				TableClientRepository::install();
			}
		);
		// Stop the scheduled tasks; they are set up again on the next page load after activation.
		register_deactivation_hook(
			$file,
			static function () use ( $container ): void {
				$container->get( RecurringTasks::class )->stop_all();
			}
		);
	}
}
