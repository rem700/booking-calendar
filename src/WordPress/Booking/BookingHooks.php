<?php
/**
 * Requests on WordPress.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Booking;

use Shootbook\Booking\MoveNote;
use Shootbook\Booking\Notifier;
use Shootbook\Core\Api\Routes;
use Shootbook\Core\Container;
use Shootbook\Core\ServiceProvider;
use Shootbook\Http\RequestController;
use Shootbook\Http\SlotsController;

/**
 * The post type, the e-mails, the calendar feed and the regular tasks.
 */
final class BookingHooks implements ServiceProvider {

	/**
	 * Adds the services of this module that stand behind an interface.
	 *
	 * @param Container $c The plugin's services.
	 */
	public function register( Container $c ): void {
		$c->set( Notifier::class, static fn ( Container $c ) => $c->get( BookingMails::class ) );
		$c->set( MoveNote::class, static fn () => new SiteMoveNote() );
	}

	/**
	 * Connects the module to WordPress.
	 *
	 * @param Container $c The plugin's services.
	 */
	public function boot( Container $c ): void {
		add_action( 'init', BookingPostType::register( ... ) );
		add_action( 'updated_post_meta', BookingPostType::meta_updated( ... ), 10, 3 );

		add_filter( 'wp_mail_from', static fn ( $from ) => $c->get( MailSender::class )->address( $from ) );
		add_filter( 'wp_mail_from_name', static fn ( $name ) => $c->get( MailSender::class )->name( $name ) );
		add_action( 'phpmailer_init', static fn ( $mailer ) => $c->get( MailSender::class )->bounces( $mailer ) );

		add_action( 'init', static fn () => $c->get( BookingTasks::class )->schedule() );
		add_action( 'bkb_cleanup', static fn () => $c->get( BookingTasks::class )->remove_old() );
		add_action( 'bkb_remind', static fn () => $c->get( BookingTasks::class )->remind() );

		add_action(
			'rest_api_init',
			static function () use ( $c ): void {
				$routes = $c->get( Routes::class );
				$routes->add( 'GET', '/feed', $c->get( BookingFeed::class )->handle( ... ) );
				$c->get( SlotsController::class )->register_routes( $routes );
				$c->get( RequestController::class )->register_routes( $routes );
			}
		);
	}
}
