<?php
/**
 * The Google Calendar page.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Admin;

use Shootbook\Admin\View;
use Shootbook\WordPress\Booking\BookingFeed;
use Shootbook\WordPress\Google\GoogleClient;
use Shootbook\WordPress\Google\GoogleQueue;
use Shootbook\WordPress\Google\GoogleSignIn;
use Shootbook\WordPress\OptionGoogleAccount;

/**
 * Connecting Google Calendar, its options, sending again, and the calendar address for other apps.
 */
final class GoogleCalendarScreen implements Screen {

	public const SLUG = 'bkb-gcal';

	/**
	 * Sets up the service.
	 *
	 * @param View                $view Templates.
	 * @param FormActions         $forms Form handlers.
	 * @param OptionGoogleAccount $account The connected account.
	 * @param GoogleClient        $google The Calendar API.
	 * @param GoogleSignIn        $sign_in Connecting the account.
	 * @param GoogleQueue         $queue Bookings waiting to be sent.
	 */
	public function __construct(
		private readonly View $view,
		private readonly FormActions $forms,
		private readonly OptionGoogleAccount $account,
		private readonly GoogleClient $google,
		private readonly GoogleSignIn $sign_in,
		private readonly GoogleQueue $queue
	) {
	}

	/** Adds the menu item, the forms and the notice about a lost connection. */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ), 21 );
		$this->forms->admin( 'bkb_gcal_keys', $this->save_keys( ... ) );
		$this->forms->admin( 'bkb_gcal_options', $this->save_options( ... ) );
		$this->forms->admin( 'bkb_gcal_resend', $this->resend( ... ) );
		$this->forms->admin( 'bkb_gcal_off', $this->disconnect( ... ) );
		$this->forms->admin( 'bkb_feed_renew', $this->renew_feed( ... ) );
		add_action( 'admin_notices', array( $this, 'lost_notice' ) );
	}

	/** The menu item under Bookings. */
	public function menu(): void {
		add_submenu_page( 'edit.php?post_type=bk_booking', __( 'Google Calendar', 'shootbook' ), __( 'Google Calendar', 'shootbook' ), 'manage_options', self::SLUG, array( $this, 'page' ) );
	}

	/**
	 * A link that runs an action, with its nonce.
	 *
	 * @param string $action Action name.
	 */
	public static function action_url( string $action ): string {
		return wp_nonce_url( admin_url( 'admin-post.php?action=' . $action ), $action );
	}

	/** The page. */
	public function page(): void {
		$this->view->render( 'admin/gcal', $this->data() );
	}

	/**
	 * One part of the page.
	 *
	 * @param string $part setup (the steps to connect) or connected (the status and options).
	 */
	public function part( string $part ): void {
		$this->view->render( 'admin/gcal/' . ( 'connected' === $part ? 'connected' : 'setup' ), $this->data() );
	}

	/**
	 * Everything the templates print.
	 *
	 * @return array<string, mixed>
	 */
	private function data(): array {
		$o   = $this->account->get();
		$msg = sanitize_key( wp_unslash( $_GET['bkb_gcal'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- only picks a notice.
		$err = get_transient( 'bkb_gcal_err' );
		delete_transient( 'bkb_gcal_err' );
		$done = array(
			'connected' => __( 'Connected. Bookings go to Google Calendar.', 'shootbook' ),
			'saved'     => __( 'Saved.', 'shootbook' ),
			'off'       => __( 'Disconnected. Events already in Google stay there.', 'shootbook' ),
			'feed'      => __( 'A new address is made. The old one no longer works.', 'shootbook' ),
		);
		if ( 'sent' === $msg ) {
			/* translators: %d: number of bookings */
			$notice = sprintf( __( 'Sent to Google: %d.', 'shootbook' ), absint( wp_unslash( $_GET['n'] ?? 0 ) ) ); // phpcs:ignore WordPress.Security.NonceVerification -- only a number in a notice.
		} else {
			$notice = $done[ $msg ] ?? '';
		}
		$v = array(
			'notice'     => $notice,
			'error'      => $err ? (string) $err : '',
			'connected'  => $this->account->connected(),
			'post_url'   => admin_url( 'admin-post.php' ),
			'last_error' => (string) $o['last_error'],
			'feed_url'   => BookingFeed::url(),
			'renew_url'  => self::action_url( 'bkb_feed_renew' ),
		);
		if ( ! $v['connected'] ) {
			return $v + array(
				'have_keys'    => '' !== $o['client_id'] && '' !== $o['client_secret'],
				'client_id'    => (string) $o['client_id'],
				'has_secret'   => '' !== (string) $o['client_secret'],
				'redirect_uri' => GoogleSignIn::redirect_uri(),
			);
		}
		$list = $this->google->calendars();
		return $v + array(
			'account'         => $o['account'] ? (string) $o['account'] : 'Google',
			'calendar_name'   => $o['calendar_name'] ? (string) $o['calendar_name'] : (string) $o['calendar'],
			'last_push'       => $o['last_push'] ? (string) wp_date( 'j.m.Y H:i', (int) $o['last_push'] ) : '',
			'dirty'           => count( GoogleQueue::waiting( 1000 ) ),
			'calendars'       => is_wp_error( $list ) ? null : $list,
			'calendars_error' => is_wp_error( $list ) ? $list->get_error_message() : '',
			'calendar'        => (string) $o['calendar'],
			'pending'         => (bool) $o['pending'],
			'busy'            => (bool) $o['busy'],
			'resend_url'      => self::action_url( 'bkb_gcal_resend' ),
			'off_url'         => self::action_url( 'bkb_gcal_off' ),
		);
	}

	/** Saves the keys of the OAuth client and goes to the Google sign-in. */
	public function save_keys(): void {
		// phpcs:disable WordPress.Security.NonceVerification -- checked in FormActions.
		$id     = trim( sanitize_text_field( wp_unslash( $_POST['client_id'] ?? '' ) ) );
		$secret = trim( sanitize_text_field( wp_unslash( $_POST['client_secret'] ?? '' ) ) );
		// phpcs:enable
		$old = $this->account->get();
		$this->account->set(
			array(
				'client_id'     => $id,
				'client_secret' => '' !== $secret ? $secret : ( $id === $old['client_id'] ? $old['client_secret'] : '' ),
				'last_error'    => '',
			)
		);
		if ( '' === $id || '' === $this->account->get( 'client_secret' ) ) {
			GoogleSignIn::back( 'err', (string) __( 'Fill in both fields.', 'shootbook' ) );
		}
		wp_redirect( $this->sign_in->url() ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Google's sign-in page.
		exit;
	}

	/** Saves the calendar, the requests option and the busy time option. */
	public function save_options(): void {
		// phpcs:disable WordPress.Security.NonceVerification -- checked in FormActions.
		$o       = $this->account->get();
		$cal     = sanitize_text_field( wp_unslash( $_POST['calendar'] ?? '' ) );
		$pending = ! empty( $_POST['pending'] );
		$this->account->set(
			array(
				'pending' => $pending,
				'busy'    => ! empty( $_POST['busy'] ),
			)
		);
		// phpcs:enable
		$this->account->forget_busy();
		if ( '' !== $cal && $cal !== $o['calendar'] ) {
			$name = $cal;
			$list = $this->google->calendars();
			foreach ( is_wp_error( $list ) ? array() : $list as $c ) {
				if ( $c['id'] === $cal ) {
					$name = $c['summary'];
				}
			}
			$this->sign_in->use_calendar( (string) $cal, (string) $name );
		} elseif ( (bool) $o['pending'] !== $pending ) {
			GoogleQueue::mark_all();
			$this->queue->send_waiting( 30 );
		}
		GoogleSignIn::back( 'saved' );
	}

	/** Sends all current bookings again. */
	public function resend(): never {
		GoogleQueue::mark_all();
		$n = $this->queue->send_waiting( 100 );
		FormActions::back( 'edit.php?post_type=bk_booking&page=' . self::SLUG . '&bkb_gcal=sent&n=' . $n );
	}

	/** Disconnects Google. */
	public function disconnect(): void {
		$this->sign_in->disconnect();
		GoogleSignIn::back( 'off' );
	}

	/** Makes a new address of the calendar feed. */
	public function renew_feed(): void {
		BookingFeed::key( (bool) true );
		GoogleSignIn::back( 'feed' );
	}

	/** Google stopped giving access: say so on the plugin screens, or bookings would quietly stop going there. */
	public function lost_notice(): void {
		$screen = get_current_screen();
		$o      = $this->account->get();
		if ( ! $screen || 'bk_booking' !== $screen->post_type || 'bk_booking_page_' . self::SLUG === $screen->id || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( '' === $o['client_id'] || '' === $o['calendar'] || '' !== $o['refresh'] ) {
			return;
		}
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Google Calendar is not connected any more, bookings do not go there.', 'shootbook' ) . ' <a href="' . esc_url( admin_url( 'edit.php?post_type=bk_booking&page=' . self::SLUG ) ) . '">' . esc_html__( 'Sign in again', 'shootbook' ) . '</a></p></div>';
	}

	/**
	 * The Google line in a request.
	 *
	 * @param int $id Booking ID.
	 */
	public function request_line( int $id ): string {
		if ( ! $this->account->connected() ) {
			return '';
		}
		$err = (string) get_post_meta( $id, '_bkb_gcal_error', true );
		if ( get_post_meta( $id, '_bkb_gcal_dirty', true ) ) {
			return '<span style="color:#b32d2e">' . esc_html( __( 'Not sent to Google yet, the site tries again every hour.', 'shootbook' ) . ( $err ? ' ' . $err : '' ) ) . '</span>';
		}
		if ( get_post_meta( $id, '_bkb_gcal_id', true ) ) {
			return esc_html__( 'In Google Calendar.', 'shootbook' );
		}
		return esc_html__( 'Not in Google Calendar.', 'shootbook' );
	}
}
