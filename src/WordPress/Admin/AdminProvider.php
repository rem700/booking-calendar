<?php
/**
 * Admin screens.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Admin;

use Shootbook\Admin\View;
use Shootbook\Ai\AiSettings;
use Shootbook\Ai\Assistant;
use Shootbook\Ai\Claude;
use Shootbook\Booking\ChangeStatus;
use Shootbook\Booking\MoveBooking;
use Shootbook\Core\Container;
use Shootbook\Mcp\OAuth\OAuthStore;
use Shootbook\Core\Mail\Mailer;
use Shootbook\Crm\ClientRepository;
use Shootbook\Core\ServiceProvider;
use Shootbook\Plugin;
use Shootbook\Schedule\Slots;
use Shootbook\WordPress\CrmQueries;
use Shootbook\WordPress\ManualRequest;

/**
 * The controllers of the admin screens, the shared form checks and the templates.
 */
final class AdminProvider implements ServiceProvider {

	/** Screens in the order their hooks are added. */
	public const SCREENS = array(
		ClientsScreen::class,
		BookingsScreen::class,
		RepliesBox::class,
		SettingsScreen::class,
		InstagramScreen::class,
		GoogleCalendarScreen::class,
		EmbedScreen::class,
		DayCheckScreen::class,
		AiScreen::class,
		AiBox::class,
	);

	/**
	 * Adds the services of this module.
	 *
	 * @param Container $c The plugin's services.
	 */
	public function register( Container $c ): void {
		$c->set( View::class, static fn () => new View( Plugin::instance()->dir() . 'templates/' ) );
		$c->set( FormActions::class, static fn () => new FormActions() );
		$c->set( CrmQueries::class, static fn () => new CrmQueries() );
		$c->set( ManualRequest::class, static fn ( Container $c ) => new ManualRequest( $c->get( ClientRepository::class ) ) );
		$c->set(
			ClientsScreen::class,
			static fn ( Container $c ) => new ClientsScreen( $c->get( View::class ), $c->get( FormActions::class ), $c->get( CrmQueries::class ), $c->get( ClientRepository::class ), $c->get( ManualRequest::class ) )
		);
		$c->set(
			BookingsScreen::class,
			static fn ( Container $c ) => new BookingsScreen( $c->get( View::class ), $c->get( FormActions::class ), $c->get( ChangeStatus::class ), $c->get( MoveBooking::class ) )
		);
		$c->set( RepliesBox::class, static fn ( Container $c ) => new RepliesBox( $c->get( View::class ), $c->get( FormActions::class ), $c->get( Mailer::class ) ) );
		$c->set( SettingsScreen::class, static fn ( Container $c ) => new SettingsScreen( $c->get( View::class ), $c->get( FormActions::class ) ) );
		$c->set( InstagramScreen::class, static fn ( Container $c ) => new InstagramScreen( $c->get( View::class ), $c->get( FormActions::class ) ) );
		$c->set( GoogleCalendarScreen::class, static fn ( Container $c ) => new GoogleCalendarScreen( $c->get( View::class ), $c->get( FormActions::class ) ) );
		$c->set( DayCheckScreen::class, static fn ( Container $c ) => new DayCheckScreen( $c->get( View::class ), $c->get( Slots::class ) ) );
		$c->set( AiScreen::class, static fn ( Container $c ) => new AiScreen( $c->get( View::class ), $c->get( FormActions::class ), $c->get( Claude::class ), $c->get( AiSettings::class ), $c->get( OAuthStore::class ) ) );
		$c->set( AiBox::class, static fn ( Container $c ) => new AiBox( $c->get( View::class ), $c->get( FormActions::class ), $c->get( Assistant::class ) ) );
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
