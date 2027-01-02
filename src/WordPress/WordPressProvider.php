<?php
/**
 * WordPress platform.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Ai\AiSettings;
use Shootbook\Booking\BookingRepository;
use Shootbook\Catalog\Catalog;
use Shootbook\Core\Mail\Outbox;
use Shootbook\Calendar\Google\EventLinks;
use Shootbook\Booking\Lock;
use Shootbook\Core\Clock;
use Shootbook\Core\Container;
use Shootbook\Core\EmailCheck;
use Shootbook\Core\Hooks;
use Shootbook\Core\Api\Routes;
use Shootbook\Core\Http\HttpClient;
use Shootbook\Core\Mail\Mailer;
use Shootbook\Core\Tasks\TaskScheduler;
use Shootbook\Core\ServiceProvider;
use Shootbook\Core\Settings;
use Shootbook\Crm\ClientRepository;
use Shootbook\Crm\CrmTexts;
use Shootbook\Pricing\MoneyFormat;
use Shootbook\Schedule\BusyTimes;

/**
 * The WordPress side of the plugin's ports: settings in an option, requests as posts,
 * clients in tables, hooks, the clock, a database lock, wp_mail() and Google Calendar.
 */
final class WordPressProvider implements ServiceProvider {

	/**
	 * Adds the services of this module.
	 *
	 * @param Container $c The plugin's services.
	 */
	public function register( Container $c ): void {
		$c->set( Settings::class, static fn () => new OptionSettings() );
		$c->set( Hooks::class, static fn () => new WordPressHooks() );
		$c->set( Clock::class, static fn () => new WordPressClock() );
		$c->set( BusyTimes::class, static fn ( Container $c ) => $c->get( SiteBusyTimes::class ) );
		$c->set( BookingRepository::class, static fn ( Container $c ) => new PostBookingRepository( $c->get( Catalog::class ), $c->get( SiteProfile::class ) ) );
		$c->set( Lock::class, static fn () => new DatabaseLock() );
		$c->set( Mailer::class, static fn () => new WordPressMailer() );
		$c->set( HttpClient::class, static fn () => new WordPressHttpClient() );
		$c->set( TaskScheduler::class, static fn () => new WordPressTaskScheduler() );
		$c->set( Routes::class, static fn () => new WordPressRoutes() );
		$c->set( MoneyFormat::class, static fn ( Container $c ) => $c->get( SiteMoneyFormat::class ) );
		$c->set( EmailCheck::class, static fn () => new WordPressEmailCheck() );
		$c->set( ClientRepository::class, static fn () => new TableClientRepository() );
		$c->set( CrmTexts::class, static fn ( Container $c ) => $c->get( WordPressCrmTexts::class ) );
		$c->set( EventLinks::class, static fn () => new MetaEventLinks() );
		$c->set( AiSettings::class, static fn ( Container $c ) => new OptionAiSettings( $c->get( Settings::class ), $c->get( Outbox::class ), $c->get( SiteProfile::class ) ) );
	}

	/**
	 * Nothing to connect.
	 *
	 * @param Container $c The plugin's services.
	 */
	public function boot( Container $c ): void {
	}
}
