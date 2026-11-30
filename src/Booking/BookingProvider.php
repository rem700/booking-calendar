<?php
/**
 * Requests module.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Booking;

use Shootbook\Core\Clock;
use Shootbook\Core\Container;
use Shootbook\Core\Hooks;
use Shootbook\Core\ServiceProvider;
use Shootbook\Core\Settings;
use Shootbook\Core\Api\Routes;
use Shootbook\Http\RequestController;
use Shootbook\Http\SlotsController;
use Shootbook\Pricing\MoneyFormat;
use Shootbook\Pricing\Prices;
use Shootbook\Schedule\BusyTimes;
use Shootbook\Schedule\Slots;

/**
 * Requests: free times, prices, sending, answering and moving, and the REST routes.
 *
 * The storage, the lock, the e-mails and the other ports come from the platform's provider
 * (WordPressProvider on WordPress).
 */
final class BookingProvider implements ServiceProvider {

	/**
	 * Adds the services of this module.
	 *
	 * @param Container $c The plugin's services.
	 */
	public function register( Container $c ): void {
		$c->set( Slots::class, static fn ( Container $c ) => new Slots( $c->get( Settings::class ), $c->get( BusyTimes::class ), $c->get( Clock::class ) ) );
		$c->set( Prices::class, static fn ( Container $c ) => new Prices( $c->get( Settings::class ), $c->get( Hooks::class ) ) );
		$c->set(
			SubmitBooking::class,
			static fn ( Container $c ) => new SubmitBooking(
				$c->get( BookingRepository::class ),
				$c->get( Slots::class ),
				$c->get( Prices::class ),
				$c->get( MoneyFormat::class ),
				$c->get( Lock::class ),
				$c->get( Notifier::class ),
				$c->get( Hooks::class ),
				$c->get( Clock::class )
			)
		);
		$c->set( ChangeStatus::class, static fn ( Container $c ) => new ChangeStatus( $c->get( BookingRepository::class ), $c->get( Notifier::class ), $c->get( Hooks::class ) ) );
		$c->set(
			MoveBooking::class,
			static fn ( Container $c ) => new MoveBooking(
				$c->get( BookingRepository::class ),
				$c->get( Slots::class ),
				$c->get( BusyTimes::class ),
				$c->get( Hooks::class ),
				$c->get( Clock::class ),
				static function ( int $from, int $to ): string {
					$tz = wp_timezone();
					/* translators: 1: old date and time, 2: new date and time */
					return sprintf( __( 'Moved from %1$s to %2$s', 'shootbook' ), wp_date( 'j.m.Y H:i', $from, $tz ), wp_date( 'j.m.Y H:i', $to, $tz ) );
				}
			)
		);
		$c->set( SlotsController::class, static fn ( Container $c ) => new SlotsController( $c->get( Slots::class ) ) );
		$c->set( RequestController::class, static fn ( Container $c ) => new RequestController( $c->get( SubmitBooking::class ) ) );
	}

	/**
	 * Connects the module to WordPress.
	 *
	 * @param Container $c The plugin's services.
	 */
	public function boot( Container $c ): void {
		add_action(
			'rest_api_init',
			static function () use ( $c ): void {
				$routes = $c->get( Routes::class );
				$c->get( SlotsController::class )->register_routes( $routes );
				$c->get( RequestController::class )->register_routes( $routes );
			}
		);
	}
}
