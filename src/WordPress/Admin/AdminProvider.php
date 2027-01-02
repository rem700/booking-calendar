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
		GuideScreen::class,
		InstagramScreen::class,
		GoogleCalendarScreen::class,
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
