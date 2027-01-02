<?php
/**
 * The Instagram Direct page.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Admin;

use Shootbook\Admin\View;
use Shootbook\WordPress\Instagram\InstagramAccount;
use Shootbook\WordPress\Instagram\InstagramClient;
use Shootbook\WordPress\Instagram\InstagramInbox;
use Shootbook\WordPress\Instagram\InstagramPeople;
use Shootbook\WordPress\Scripts;

/**
 * Connecting Instagram Direct, checking for messages now, and disconnecting.
 */
final class InstagramScreen implements Screen {

	public const SLUG = 'bkb-ig';

	/**
	 * Sets up the service.
	 *
	 * @param View             $view Templates.
	 * @param FormActions      $forms Form handlers.
	 * @param InstagramAccount $account The connected account.
	 * @param InstagramPeople  $people People who wrote.
	 * @param InstagramInbox   $inbox Messages.
	 * @param InstagramClient  $instagram The Instagram API.
	 */
	public function __construct(
		private readonly View $view,
		private readonly FormActions $forms,
		private readonly InstagramAccount $account,
		private readonly InstagramPeople $people,
		private readonly InstagramInbox $inbox,
		private readonly InstagramClient $instagram
	) {
	}

	/** Adds the menu item, the forms, the history names and the Direct parts of the client card. */
	public function register(): void {
		add_filter( 'bkb_crm_event_label', array( $this, 'event_label' ), 10, 2 );
		add_action( 'admin_menu', array( $this, 'menu' ), 20 );
		$this->forms->admin( 'bkb_ig_save', $this->connect( ... ) );
		$this->forms->admin( 'bkb_ig_sync', $this->sync( ... ) );
		$this->forms->admin( 'bkb_ig_off', $this->disconnect( ... ) );
		add_action( 'bkb_crm_card_history', array( $this, 'direct_box' ) );
		add_action( 'bkb_reply_actions', array( $this, 'reply_button' ) );
		$this->forms->ajax( 'bkb_ig_send', $this->send( ... ) );
	}

	/**
	 * Names of the Instagram entries in the client history.
	 *
	 * @param string $label Name so far.
	 * @param string $type  Entry type.
	 */
	public function event_label( string $label, string $type ): string {
		if ( 'ig_in' === $type ) {
			return __( 'Instagram, from the client', 'shootbook' );
		}
		if ( 'ig_out' === $type ) {
			return __( 'Instagram, to the client', 'shootbook' );
		}
		return $label;
	}

	/**
	 * "Answer in Instagram Direct" in the card of a client who wrote on Instagram.
	 *
	 * @param array<string, mixed> $c The client.
	 */
	public function direct_box( array $c ): void {
		if ( ! $this->account->connected() ) {
			return;
		}
		$p = $this->people->find_by_client( (int) $c['id'] );
		if ( ! $p ) {
			return;
		}
		$until = InstagramInbox::window( $p );
		$this->view->render(
			'admin/instagram/direct-box',
			array(
				'client_id' => (int) $c['id'],
				'until'     => $until ? (string) wp_date( 'j.m.Y H:i', $until ) : '',
			)
		);
		self::enqueue();
	}

	/**
	 * "Send to Direct" under a ready-made reply, while the client can be written to.
	 *
	 * @param array<string, mixed>|null $client The client, or null.
	 */
	public function reply_button( ?array $client ): void {
		if ( ! $client || ! $this->account->connected() ) {
			return;
		}
		$p = $this->people->find_by_client( (int) $client['id'] );
		if ( ! $p || ! InstagramInbox::window( $p ) ) {
			return;
		}
		echo '<button type="button" class="button" data-ig-reply="' . (int) $client['id'] . '">' . esc_html__( 'Send to Direct', 'shootbook' ) . '</button> ';
		self::enqueue();
	}

	/** The script that sends from the card and from the replies. */
	public static function enqueue(): void {
		Scripts::enqueue( 'bkb-ig', 'instagram' );
		wp_set_script_translations( 'bkb-ig', 'shootbook', BKB_DIR . 'languages' );
		wp_localize_script(
			'bkb-ig',
			'bkbIg',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'bkb_ig_send' ),
			)
		);
	}

	/** Sends a text to the client in Direct. */
	public function send(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in FormActions.
		$cid  = absint( wp_unslash( $_POST['client'] ?? 0 ) );
		$text = trim( sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ) );
		// phpcs:enable
		if ( ! $cid || '' === $text ) {
			wp_send_json_error( __( 'no text', 'shootbook' ) );
		}
		$r = $this->inbox->send( (int) $cid, (string) $text );
		if ( is_wp_error( $r ) ) {
			wp_send_json_error( $r->get_error_message() );
		}
		wp_send_json_success();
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
		$o   = $this->account->get();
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
				'connected'   => $this->account->connected(),
				'username'    => (string) $o['username'],
				'expires'     => (string) wp_date( 'j.m.Y', (int) $o['expires'] ),
				'last_hook'   => $o['last_hook'] ? (string) wp_date( 'j.m.Y H:i', (int) $o['last_hook'] ) : '',
				'last_sync'   => $o['last_sync'] ? (string) wp_date( 'j.m.Y H:i', (int) $o['last_sync'] ) : '',
				'last_error'  => (string) $o['last_error'],
				'sync_url'    => wp_nonce_url( admin_url( 'admin-post.php?action=bkb_ig_sync' ), 'bkb_ig_sync' ),
				'off_url'     => wp_nonce_url( admin_url( 'admin-post.php?action=bkb_ig_off' ), 'bkb_ig_off' ),
				'webhook_url' => InstagramAccount::webhook_url(),
				'verify'      => (string) $o['verify'],
				'post_url'    => admin_url( 'admin-post.php' ),
				'has_secret'  => '' !== (string) $o['secret'],
				'has_token'   => '' !== (string) $o['token'],
			)
		);
	}

	/** Saves the secret and the token, checks them with Instagram and reads the messages. */
	public function connect(): never {
		$o = $this->account->get();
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
		$r = $this->instagram->connect( (string) $token, (string) $secret );
		if ( is_wp_error( $r ) ) {
			set_transient( 'bkb_ig_err', $r->get_error_message(), 60 );
			self::back( array() );
		}
		$this->inbox->sync();
		self::back( array( 'bkb_ig' => 'saved' ) );
	}

	/** Checks for new messages now. */
	public function sync(): never {
		$n   = $this->inbox->sync();
		$err = $this->account->get( 'last_error' );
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
		$this->account->set(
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
