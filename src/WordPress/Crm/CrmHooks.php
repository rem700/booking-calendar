<?php
/**
 * Clients on WordPress.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Crm;

use Shootbook\Core\Api\ApiResponse;
use Shootbook\Core\Api\Routes;
use Shootbook\Core\Container;
use Shootbook\Core\ServiceProvider;
use Shootbook\Core\Tasks\RecurringTasks;
use Shootbook\Crm\CrmJournal;
use Shootbook\WordPress\TableClientRepository;

/**
 * Requests become clients, and the summary goes out in the morning.
 */
final class CrmHooks implements ServiceProvider {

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
			'plugins_loaded',
			static function (): void {
				if ( get_option( 'bkb_crm_db' ) !== TableClientRepository::DB_VERSION ) {
					TableClientRepository::install();
				}
			}
		);
		add_action(
			'admin_init',
			static function () use ( $c ): void {
				$c->get( Backfill::class )->run();
			}
		);

		add_filter( 'bkb_request_data', VisitTracker::add_to_request( ... ), 5, 2 );
		add_action( 'wp_enqueue_scripts', static fn () => $c->get( VisitTracker::class )->enqueue() );

		add_action(
			'bkb_request_saved',
			static function ( $id ) use ( $c ): void {
				$c->get( CrmJournal::class )->from_booking( (int) $id );
			}
		);
		add_action( 'bkb_status_changed', static fn ( $id, $status ) => $c->get( CrmJournal::class )->status_changed( (int) $id, (string) $status ), 10, 2 );
		add_action( 'bkb_booking_moved', static fn ( $id, $old, $note ) => $c->get( CrmJournal::class )->moved( (int) $id, (string) $note ), 10, 3 );

		add_action( 'init', static fn () => $c->get( RecurringTasks::class )->keep( 'bkb_crm_tick', 'hourly', 120 ) );
		add_action( 'bkb_crm_tick', static fn () => $c->get( Digest::class )->send_when_due() );

		// The same summary as JSON, for scripts and assistants (needs an admin login or an application password).
		add_action( 'rest_api_init', static fn () => $c->get( Routes::class )->add( 'GET', '/crm/digest', static fn () => ApiResponse::json( $c->get( Digest::class )->data() ), 'manage_options' ) );
	}
}
