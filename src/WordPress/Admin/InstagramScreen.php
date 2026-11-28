<?php
/**
 * The Instagram Direct page.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Admin;

use Shootbook\Admin\View;

/**
 * Connecting Instagram Direct, checking for messages now, and disconnecting.
 */
final class InstagramScreen implements Screen {

	public const SLUG = 'bkb-ig';

	/**
	 * Sets up the screen.
	 *
	 * @param View        $view  Templates.
	 * @param FormActions $forms Form handlers.
	 */
	public function __construct( private readonly View $view, private readonly FormActions $forms ) {
	}

	/** Adds the menu item and the forms. */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ), 20 );
		$this->forms->admin( 'bkb_ig_save', $this->connect( ... ) );
		$this->forms->admin( 'bkb_ig_sync', $this->sync( ... ) );
		$this->forms->admin( 'bkb_ig_off', $this->disconnect( ... ) );
	}

	/** The menu item under Bookings. */
	public function menu(): void {
		add_submenu_page( 'edit.php?post_type=bk_booking', 'Instagram', 'Instagram', 'manage_options', self::SLUG, array( $this, 'page' ) );
	}

	/**
	 * Back to the page and the end of the request.
	 *
	 * @param array<string, int|string> $args Query arguments of the notice.
	 */
	public static function back( array $args ): never {
		wp_safe_redirect( add_query_arg( $args, admin_url( 'edit.php?post_type=bk_booking&page=' . self::SLUG ) ) );
		exit;
	}

	/** The page. */
	public function page(): void {
		$o   = bkb_ig_get();
		$msg = sanitize_key( wp_unslash( $_GET['bkb_ig'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- only picks a notice.
		$err = get_transient( 'bkb_ig_err' );
		delete_transient( 'bkb_ig_err' );
		$notices = array(
			'saved' => __( 'Connected.', 'shootbook' ),
			'off'   => __( 'Disconnected. The messages already saved stay in the client cards.', 'shootbook' ),
		);
		if ( 'synced' === $msg ) {
			/* translators: %d: number of messages */
			$notice = sprintf( __( 'Checked. New messages saved: %d.', 'shootbook' ), absint( wp_unslash( $_GET['n'] ?? 0 ) ) ); // phpcs:ignore WordPress.Security.NonceVerification -- only a number in a notice.
		} else {
			$notice = $notices[ $msg ] ?? '';
		}
		$this->view->render(
			'admin/instagram',
			array(
				'notice'      => $notice,
				'error'       => $err ? (string) $err : '',
				'connected'   => bkb_ig_connected(),
				'username'    => (string) $o['username'],
				'expires'     => (string) wp_date( 'j.m.Y', (int) $o['expires'] ),
				'last_hook'   => $o['last_hook'] ? (string) wp_date( 'j.m.Y H:i', (int) $o['last_hook'] ) : '',
				'last_sync'   => $o['last_sync'] ? (string) wp_date( 'j.m.Y H:i', (int) $o['last_sync'] ) : '',
				'last_error'  => (string) $o['last_error'],
				'sync_url'    => wp_nonce_url( admin_url( 'admin-post.php?action=bkb_ig_sync' ), 'bkb_ig_sync' ),
				'off_url'     => wp_nonce_url( admin_url( 'admin-post.php?action=bkb_ig_off' ), 'bkb_ig_off' ),
				'webhook_url' => bkb_ig_webhook_url(),
				'verify'      => (string) $o['verify'],
				'post_url'    => admin_url( 'admin-post.php' ),
				'has_secret'  => '' !== (string) $o['secret'],
				'has_token'   => '' !== (string) $o['token'],
			)
		);
	}

	/** Saves the secret and the token, checks them with Instagram and reads the messages. */
	public function connect(): never {
		$o = bkb_ig_get();
		// phpcs:disable WordPress.Security.NonceVerification -- checked in FormActions.
		$secret = trim( sanitize_text_field( wp_unslash( $_POST['secret'] ?? '' ) ) );
		$token  = trim( sanitize_text_field( wp_unslash( $_POST['token'] ?? '' ) ) );
		// phpcs:enable
		$secret = '' === $secret ? $o['secret'] : $secret;
		$token  = '' === $token ? $o['token'] : $token;
		if ( '' === $secret || '' === $token ) {
			set_transient( 'bkb_ig_err', __( 'Fill in both the app secret and the access token.', 'shootbook' ), 60 );
			self::back( array() );
		}
		$r = bkb_ig_connect( $token, $secret );
		if ( is_wp_error( $r ) ) {
			set_transient( 'bkb_ig_err', $r->get_error_message(), 60 );
			self::back( array() );
		}
		bkb_ig_sync();
		self::back( array( 'bkb_ig' => 'saved' ) );
	}

	/** Checks for new messages now. */
	public function sync(): never {
		$n   = bkb_ig_sync();
		$err = bkb_ig_get( 'last_error' );
		if ( $err ) {
			set_transient( 'bkb_ig_err', $err, 60 );
		}
		self::back(
			array(
				'bkb_ig' => 'synced',
				'n'      => $n,
			)
		);
	}

	/** Forgets the keys; saved messages stay in the client cards. */
	public function disconnect(): never {
		bkb_ig_set(
			array(
				'token'      => '',
				'secret'     => '',
				'ig_id'      => '',
				'username'   => '',
				'expires'    => 0,
				'last_error' => '',
			)
		);
		self::back( array( 'bkb_ig' => 'off' ) );
	}
}
