<?php
/**
 * Signing in to Google.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Google;

use Shootbook\Core\Http\HttpRequest;
use Shootbook\WordPress\OptionGoogleAccount;
use Shootbook\WordPress\RemoteCalls;

/**
 * The owner signs in with the site's own OAuth client from Google Cloud and chooses a calendar.
 */
final class GoogleSignIn {

	private const SCOPES = 'https://www.googleapis.com/auth/calendar.events https://www.googleapis.com/auth/calendar.calendarlist.readonly';

	/**
	 * Sets up the service.
	 *
	 * @param OptionGoogleAccount $account The Google account of the site.
	 * @param GoogleClient        $google  Calls to Google.
	 * @param GoogleQueue         $queue   Bookings to send to Google.
	 * @param RemoteCalls         $remote  Calls to other servers.
	 */
	public function __construct(
		private readonly OptionGoogleAccount $account,
		private readonly GoogleClient $google,
		private readonly GoogleQueue $queue,
		private readonly RemoteCalls $remote
	) {
	}

	/**
	 * The address Google sends the owner back to after signing in. It goes into the OAuth client in Google Cloud.
	 */
	public static function redirect_uri(): string {
		return admin_url( 'admin-post.php' );
	}

	/**
	 * Where the "Sign in with Google" button leads.
	 */
	public function url(): string {
		$state = wp_generate_password( 24, false );
		set_transient( 'bkb_gcal_state_' . get_current_user_id(), $state, 30 * MINUTE_IN_SECONDS );
		return add_query_arg(
			array_map(
				'rawurlencode',
				array(
					'client_id'              => (string) $this->account->get( 'client_id' ),
					'redirect_uri'           => self::redirect_uri(),
					'response_type'          => 'code',
					'scope'                  => self::SCOPES,
					'access_type'            => 'offline',
					'prompt'                 => 'consent',
					'include_granted_scopes' => 'true',
					'state'                  => 'bkb_gcal.' . $state,
				)
			),
			'https://accounts.google.com/o/oauth2/v2/auth'
		);
	}

	/**
	 * Back to the Google Calendar page with a notice.
	 *
	 * @param string $msg Code of the notice.
	 * @param string $err The error, if any.
	 */
	public static function back( string $msg, string $err = '' ): never {
		if ( '' !== $err ) {
			set_transient( 'bkb_gcal_err', $err, 120 );
		}
		wp_safe_redirect( admin_url( 'edit.php?post_type=bk_booking&page=bkb-gcal&bkb_gcal=' . $msg ) );
		exit;
	}

	/**
	 * Google sends the owner back to admin-post.php with ?code=…&state=bkb_gcal.…; admin-post.php
	 * without an action runs the "admin_post" hook.
	 */
	public function finish(): void {
		$state = (string) wp_unslash( $_GET['state'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( 0 !== strpos( $state, 'bkb_gcal.' ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Forbidden' );
		}
		$key  = 'bkb_gcal_state_' . get_current_user_id();
		$want = (string) get_transient( $key );
		delete_transient( $key );
		if ( '' === $want || ! hash_equals( 'bkb_gcal.' . $want, $state ) ) {
			self::back( 'err', __( 'The sign-in link is old. Try again.', 'shootbook' ) );
		}
		if ( ! empty( $_GET['error'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			self::back( 'err', sanitize_text_field( wp_unslash( $_GET['error'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		$r = $this->google->oauth(
			array(
				'grant_type'   => 'authorization_code',
				'code'         => sanitize_text_field( wp_unslash( $_GET['code'] ?? '' ) ), // phpcs:ignore WordPress.Security.NonceVerification
				'redirect_uri' => self::redirect_uri(),
			)
		);
		if ( is_wp_error( $r ) ) {
			self::back( 'err', $r->get_error_message() );
		}
		if ( empty( $r['refresh_token'] ) ) {
			self::back( 'err', __( 'Google did not give a key for constant access. Remove the access of this app in your Google account and sign in again.', 'shootbook' ) );
		}
		$this->account->set(
			array(
				'refresh'    => (string) $r['refresh_token'],
				'token'      => (string) $r['access_token'],
				'expires'    => time() + (int) ( $r['expires_in'] ?? 3600 ),
				'last_error' => '',
			)
		);
		// The main calendar of the account until another one is chosen.
		$list = $this->google->calendars();
		if ( is_wp_error( $list ) ) {
			self::back( 'err', $list->get_error_message() );
		}
		$main = null;
		foreach ( $list as $c ) {
			if ( ! empty( $c['primary'] ) ) {
				$main = $c;
			}
		}
		$cur = $this->account->get( 'calendar' );
		$ids = array_column( $list, 'id' );
		if ( $main ) {
			$this->account->set( array( 'account' => $main['id'] ) );
		}
		if ( '' === $cur || ! in_array( $cur, $ids, true ) ) {
			$pick = $main ? $main : ( $list[0] ?? null );
			$this->use_calendar( $pick ? $pick['id'] : '', $pick ? $pick['summary'] : '' );
		} else {
			GoogleQueue::mark_all();
			$this->queue->send_waiting( 30 );
		}
		self::back( 'connected' );
	}

	/**
	 * Switch to a calendar and send all current bookings there. Events in the old calendar are removed when they are touched.
	 *
	 * @param string $id   Calendar ID.
	 * @param string $name Its name.
	 */
	public function use_calendar( string $id, string $name ): void {
		$this->account->set(
			array(
				'calendar'      => (string) $id,
				'calendar_name' => (string) $name,
			)
		);
		$this->account->forget_busy();
		if ( '' !== $id ) {
			GoogleQueue::mark_all();
			$this->queue->send_waiting( 30 );
		}
	}

	/**
	 * Gives the access back to Google and forgets the keys of the account.
	 */
	public function disconnect(): void {
		$o = $this->account->get();
		if ( '' !== $o['refresh'] ) {
			$this->remote->send( HttpRequest::form( 'https://oauth2.googleapis.com/revoke', array( 'token' => $o['refresh'] ), 10 ) );
		}
		$this->account->set(
			array(
				'refresh'    => '',
				'token'      => '',
				'expires'    => 0,
				'last_error' => '',
			)
		);
		$this->account->forget_busy();
	}
}
