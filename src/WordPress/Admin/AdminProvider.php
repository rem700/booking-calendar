<?php
/**
 * Admin screens.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Admin;

use Shootbook\Admin\View;
use Shootbook\Booking\ChangeStatus;
use Shootbook\Booking\MoveBooking;
use Shootbook\Core\Container;
use Shootbook\Core\ServiceProvider;
use Shootbook\Plugin;

/**
 * The controllers of the admin screens, the shared form checks and the templates.
 */
final class AdminProvider implements ServiceProvider {

	/** Screens in the order their hooks are added. */
	public const SCREENS = array(
		BookingsScreen::class,
		SettingsScreen::class,
		InstagramScreen::class,
		GoogleCalendarScreen::class,
		EmbedScreen::class,
	);

	/**
	 * Adds the services of this module.
	 *
	 * @param Container $c The plugin's services.
	 */
	public function register( Container $c ): void {
		$c->set( View::class, static fn () => new View( Plugin::instance()->dir() . 'templates/' ) );
		$c->set( FormActions::class, static fn () => new FormActions() );
		$c->set(
			BookingsScreen::class,
			static fn ( Container $c ) => new BookingsScreen( $c->get( View::class ), $c->get( FormActions::class ), $c->get( ChangeStatus::class ), $c->get( MoveBooking::class ) )
		);
		$c->set( SettingsScreen::class, static fn ( Container $c ) => new SettingsScreen( $c->get( View::class ), $c->get( FormActions::class ) ) );
		$c->set( InstagramScreen::class, static fn ( Container $c ) => new InstagramScreen( $c->get( View::class ), $c->get( FormActions::class ) ) );
		$c->set( GoogleCalendarScreen::class, static fn ( Container $c ) => new GoogleCalendarScreen( $c->get( View::class ), $c->get( FormActions::class ) ) );
		$c->set( EmbedScreen::class, static fn ( Container $c ) => new EmbedScreen( $c->get( View::class ), $c->get( FormActions::class ) ) );
	}

	/**
	 * Adds the hooks of every screen.
	 *
	 * @param Container $c The plugin's services.
	 */
	public function boot( Container $c ): void {
		foreach ( self::SCREENS as $screen ) {
			$c->get( $screen )->register();
		}
	}
}
