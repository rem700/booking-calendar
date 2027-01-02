<?php
/**
 * Google Calendar on WordPress.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Google;

use Shootbook\Calendar\Google\EventSource;
use Shootbook\Calendar\Google\GoogleAccount;
use Shootbook\Calendar\Google\GoogleApi;
use Shootbook\Core\Container;
use Shootbook\Core\ServiceProvider;
use Shootbook\Core\Tasks\RecurringTasks;
use Shootbook\WordPress\OptionGoogleAccount;

/**
 * Changes of the bookings go to Google, and the chosen calendar is busy time on the site.
 */
final class GoogleHooks implements ServiceProvider {

	/**
	 * Adds the services of this module that stand behind an interface.
	 *
	 * @param Container $c The plugin's services.
	 */
	public function register( Container $c ): void {
		$c->set( GoogleAccount::class, static fn ( Container $c ) => $c->get( OptionGoogleAccount::class ) );
		$c->set( GoogleApi::class, static fn ( Container $c ) => $c->get( GoogleClient::class ) );
		$c->set( EventSource::class, static fn ( Container $c ) => $c->get( BookingEvents::class ) );
	}

	/**
	 * Connects the module to WordPress.
	 *
	 * @param Container $c The plugin's services.
	 */
	public function boot( Container $c ): void {
		add_action( 'admin_post', static fn () => $c->get( GoogleSignIn::class )->finish() );

		add_action( 'added_post_meta', 'bkb_gcal_meta_changed', 10, 3 );
		add_action( 'updated_post_meta', 'bkb_gcal_meta_changed', 10, 3 );
		add_action( 'trashed_post', 'bkb_gcal_queue' );
		add_action( 'untrashed_post', 'bkb_gcal_queue' );
		add_action( 'before_delete_post', static fn ( $id ) => $c->get( GoogleQueue::class )->before_delete( (int) $id ) );

		add_action(
			'bkb_gcal_hourly',
			static function () use ( $c ): void {
				$c->get( GoogleQueue::class )->send_waiting( 50 );
			}
		);
		add_action( 'init', static fn () => $c->get( RecurringTasks::class )->keep( 'bkb_gcal_hourly', 'hourly', 600, $c->get( OptionGoogleAccount::class )->connected() ) );

		add_filter(
			'bkb_busy',
			static function ( $busy, $from, $to ) use ( $c ) {
				$google = $c->get( GoogleBusyTimes::class );
				return $google->reading() ? array_merge( (array) $busy, $google->between( (int) $from, (int) $to ) ) : $busy;
			},
			5,
			3
		);
		// The iCal address of the calendar that is read through the API is left out: it shows changes hours late.
		add_filter(
			'bkb_skip_ics',
			static function ( $skip, $url ) use ( $c ) {
				$google = $c->get( GoogleBusyTimes::class );
				return $skip || ( $google->reading() && $google->is_own_feed( (string) $url ) );
			},
			10,
			2
		);
		add_filter( 'bkb_is_own_event', static fn ( $own, $uid ) => $c->get( GoogleBusyTimes::class )->is_own_event( (bool) $own, (string) $uid ), 10, 2 );
	}
}
