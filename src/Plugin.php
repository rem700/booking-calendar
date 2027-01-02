<?php
/**
 * The plugin.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook;

use LogicException;
use Shootbook\Core\Container;
use Shootbook\Core\ServiceProvider;
use Shootbook\WordPress\Admin\AdminProvider;
use Shootbook\WordPress\Booking\BookingHooks;
use Shootbook\WordPress\Crm\CrmHooks;
use Shootbook\WordPress\Form\FormProvider;
use Shootbook\WordPress\Google\GoogleHooks;
use Shootbook\WordPress\Instagram\InstagramHooks;
use Shootbook\WordPress\LifecycleProvider;
use Shootbook\WordPress\Mcp\McpProvider;
use Shootbook\WordPress\WordPressProvider;

/**
 * Builds the service container from the modules and connects them to WordPress.
 */
final class Plugin {

	public const VERSION = '2.12.0';

	/**
	 * The running plugin, for the old bkb_* functions that wrap its services.
	 *
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * Sets up the plugin.
	 *
	 * @param string    $file      Full path of bk-booking.php.
	 * @param Container $container The plugin's services.
	 */
	private function __construct(
		private readonly string $file,
		private readonly Container $container
	) {
	}

	/**
	 * Starts the plugin: registers the services of every module, then connects them to WordPress.
	 *
	 * @param string $file Full path of bk-booking.php.
	 */
	public static function boot( string $file ): self {
		if ( null !== self::$instance ) {
			return self::$instance;
		}
		$plugin = new self( $file, new Container() );
		$plugin->container->set( self::class, static fn () => $plugin );

		$providers = $plugin->providers();
		foreach ( $providers as $provider ) {
			$provider->register( $plugin->container );
		}
		self::$instance = $plugin;
		foreach ( $providers as $provider ) {
			$provider->boot( $plugin->container );
		}
		return $plugin;
	}

	/**
	 * The running plugin.
	 *
	 * @throws LogicException Before boot().
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			throw new LogicException( 'Shootbook has not started yet.' );
		}
		return self::$instance;
	}

	/**
	 * The plugin's services.
	 */
	public function container(): Container {
		return $this->container;
	}

	/**
	 * Full path of bk-booking.php.
	 */
	public function file(): string {
		return $this->file;
	}

	/**
	 * Folder of the plugin, with a slash at the end.
	 */
	public function dir(): string {
		return dirname( $this->file ) . '/';
	}

	/**
	 * The plugin's modules, in the order they start.
	 *
	 * @return list<ServiceProvider>
	 */
	private function providers(): array {
		$own = array(
			new WordPressProvider(),
			new LifecycleProvider(),
			new BookingHooks(),
			new CrmHooks(),
			new InstagramHooks(),
			new GoogleHooks(),
			new FormProvider(),
			new AdminProvider(),
			new McpProvider(),
		);
		/**
		 * Filters the modules of the plugin. A module added at the end can replace services of
		 * the others, for example Shootbook Server puts its own Mailer in place of wp_mail().
		 *
		 * @param list<ServiceProvider> $own The plugin's modules.
		 */
		$all = apply_filters( 'bkb_service_providers', $own ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- a public hook of the plugin.
		return is_array( $all ) ? array_values( array_filter( $all, static fn ( $p ): bool => $p instanceof ServiceProvider ) ) : $own;
	}
}
