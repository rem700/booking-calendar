<?php
/**
 * Instagram on WordPress.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Instagram;

use Shootbook\Core\Api\Routes;
use Shootbook\Core\Container;
use Shootbook\Core\ServiceProvider;
use Shootbook\Core\Tasks\RecurringTasks;

/**
 * New messages come through the webhook. Every hour the site also reads the recent conversations,
 * so a message is not lost if the site was down.
 */
final class InstagramHooks implements ServiceProvider {

	/**
	 * The container makes the services of this module by itself.
	 *
	 * @param Container $c The plugin's services.
	 */
	public function register( Container $c ): void {
	}

	/**
	 * Connects the module to WordPress.
	 *
	 * @param Container $c The plugin's services.
	 */
	public function boot( Container $c ): void {
		add_action(
			'init',
			static function () use ( $c ): void {
				if ( get_option( 'bkb_ig_db' ) !== InstagramPeople::DB_VERSION ) {
					InstagramPeople::install();
				}
				// The checks run only while an account is connected.
				$on    = $c->get( InstagramAccount::class )->connected();
				$tasks = $c->get( RecurringTasks::class );
				$tasks->keep( 'bkb_ig_hourly', 'hourly', 300, $on );
				$tasks->keep( 'bkb_ig_daily', 'daily', 300, $on );
			}
		);
		add_action(
			'bkb_ig_hourly',
			static function () use ( $c ): void {
				$c->get( InstagramInbox::class )->sync();
			}
		);
		add_action( 'bkb_ig_daily', 'bkb_ig_refresh_token' );
		add_action(
			'rest_api_init',
			static function () use ( $c ): void {
				$hook = $c->get( InstagramWebhook::class );
				$c->get( Routes::class )->add( 'GET', '/instagram', $hook->verify( ... ) );
				$c->get( Routes::class )->add( 'POST', '/instagram', $hook->receive( ... ) );
			}
		);
	}
}
