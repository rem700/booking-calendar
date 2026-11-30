<?php
/**
 * Clients module.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Crm;

use Shootbook\Booking\BookingRepository;
use Shootbook\Core\Clock;
use Shootbook\Core\Container;
use Shootbook\Core\EmailCheck;
use Shootbook\Core\Hooks;
use Shootbook\Core\ServiceProvider;
use Shootbook\Core\Settings;

/**
 * The client list: the journal that keeps it in step with the requests.
 * Its hooks are still set in includes/crm.php, which calls the journal.
 */
final class CrmProvider implements ServiceProvider {

	/**
	 * Adds the services of this module.
	 *
	 * @param Container $c The plugin's services.
	 */
	public function register( Container $c ): void {
		$c->set(
			CrmJournal::class,
			static fn ( Container $c ) => new CrmJournal(
				$c->get( ClientRepository::class ),
				$c->get( BookingRepository::class ),
				$c->get( CrmTexts::class ),
				$c->get( Settings::class ),
				$c->get( Hooks::class ),
				$c->get( Clock::class ),
				$c->get( EmailCheck::class )
			)
		);
	}

	/**
	 * Nothing to connect yet.
	 *
	 * @param Container $c The plugin's services.
	 */
	public function boot( Container $c ): void {
	}
}
