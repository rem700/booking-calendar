<?php
/**
 * Ready-made replies in the admin.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Admin;

use Shootbook\Admin\View;
use Shootbook\Core\Mail\Email;
use Shootbook\Core\Mail\Mailer;
use Shootbook\WordPress\Scripts;
use WP_Post;

/**
 * The box with ready-made replies under a request and in the client card, its script,
 * and sending a reply by e-mail from the site.
 */
final class RepliesBox implements Screen {

	/**
	 * Sets up the box.
	 *
	 * @param View        $view   Templates.
	 * @param FormActions $forms  Form handlers.
	 * @param Mailer      $mailer Sends the reply.
	 */
	public function __construct(
		private readonly View $view,
		private readonly FormActions $forms,
		private readonly Mailer $mailer
	) {
	}

	/** Adds the box to the request screen, the script and the e-mail handler. */
	public function register(): void {
		add_action( 'add_meta_boxes_bk_booking', array( $this, 'add_box' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'scripts' ) );
		$this->forms->ajax( 'bkb_send_reply', $this->send( ... ) );
	}

	/** The box under a request. */
	public function add_box(): void {
		add_meta_box(
			'bkb_replies',
			__( 'Ready-made replies', 'shootbook' ),
			function ( WP_Post $post ): void {
				$cid = (int) get_post_meta( $post->ID, '_bkb_client', true );
				$this->render( bkb_get( $post->ID ), $cid ? bkb_crm_client( $cid ) : null );
			},
			'bk_booking',
			'normal',
			'default'
		);
	}

	/** The admin styles on a request, and the replies script for wherever the box is shown. */
	public function scripts(): void {
		$s = get_current_screen();
		if ( $s && 'bk_booking' === $s->post_type && 'post' === $s->base ) {
			wp_enqueue_style( 'bkb-admin', BKB_URL . 'assets/admin.css', array(), BKB_VER );
		}
		/* Enqueued by render() where the replies are shown. */
		Scripts::register( 'bkb-replies', 'replies' );
		wp_set_script_translations( 'bkb-replies', 'shootbook', BKB_DIR . 'languages' );
	}

	/**
	 * Prints the box.
	 *
	 * @param array<string, mixed>|null $b      A request (bkb_get()), or null.
	 * @param array<string, mixed>|null $client A client row, or null.
	 */
	public function render( ?array $b, ?array $client ): void {
		$items = bkb_replies();
		if ( ! $items ) {
			$this->view->render(
				'admin/replies/box',
				array(
					'items'        => array(),
					'settings_url' => admin_url( 'edit.php?post_type=bk_booking&page=bkb-settings' ),
				)
			);
			return;
		}
		$langs = bkb_langs();
		$admin = bkb_replies_admin_lang();
		$cl    = bkb_reply_client_lang( $b, $client );
		$email = $b ? (string) $b['email'] : (string) ( $client['email'] ?? '' );
		$names = bkb_lang_names();
		$out   = array();
		foreach ( $items as $r ) {
			$tr    = bkb_reply_fill( $r['text'][ $admin ] ?? '', bkb_reply_vars( $b, $client, $admin ) );
			$texts = array();
			foreach ( $langs as $l ) {
				$txt = bkb_reply_fill( $r['text'][ $l ] ?? '', bkb_reply_vars( $b, $client, $l ) );
				$act = '';
				if ( '' !== $txt ) {
					ob_start();
					/** Fires among the buttons under a reply text, to add more ways to send it. */
					do_action( 'bkb_reply_actions', $client, $b, $l ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- a public hook of the plugin.
					$act = (string) ob_get_clean();
				}
				$texts[ $l ] = array(
					'text'         => $txt,
					'rows'         => min( 14, substr_count( $txt, "\n" ) + 2 ),
					'actions_html' => $act,
					'translation'  => $l !== $admin ? $tr : '',
				);
			}
			$out[] = array(
				'title' => (string) $r['title'],
				'texts' => $texts,
			);
		}
		$lang_names = array();
		foreach ( $langs as $l ) {
			$lang_names[ $l ] = $names[ $l ] ?? strtoupper( $l );
		}
		$this->view->render(
			'admin/replies/box',
			array(
				'items'       => $out,
				'client_lang' => $cl,
				'client_id'   => (int) ( $client['id'] ?? 0 ),
				'booking_id'  => (int) ( $b['id'] ?? 0 ),
				'nonce'       => wp_create_nonce( 'bkb_send_reply' ),
				'ajax_url'    => admin_url( 'admin-ajax.php' ),
				'langs'       => $lang_names,
				'instagram'   => (string) ( $client['instagram'] ?? '' ),
				'email'       => is_email( $email ) ? $email : '',
				'site_name'   => bkb_site_name(),
			)
		);
		wp_enqueue_script( 'bkb-replies' );
	}

	/** Sends a reply by e-mail to the address of this client or request, and writes it to the history. */
	public function send(): void {
		$p    = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput -- nonce checked in FormActions; each field is cleaned below.
		$to   = sanitize_email( (string) ( $p['to'] ?? '' ) );
		$text = sanitize_textarea_field( (string) ( $p['text'] ?? '' ) );
		$cid  = (int) ( $p['client'] ?? 0 );
		$bid  = (int) ( $p['booking'] ?? 0 );
		if ( ! is_email( $to ) || '' === trim( $text ) ) {
			wp_send_json_error( __( 'no address or text', 'shootbook' ) );
		}
		// The address must belong to this client or request, so the button cannot be used to write to anyone.
		$known = array();
		if ( $bid ) {
			$known[] = strtolower( (string) get_post_meta( $bid, '_bkb_email', true ) );
		}
		if ( $cid ) {
			$c       = bkb_crm_client( $cid );
			$known[] = strtolower( (string) ( $c['email'] ?? '' ) );
		}
		if ( ! in_array( strtolower( $to ), $known, true ) ) {
			wp_send_json_error( __( 'the address is not the client’s address', 'shootbook' ) );
		}
		$ok = $this->mailer->send( new Email( $to, bkb_site_name(), $text, array( 'Reply-To: ' . bkb_site_name() . ' <' . bkb_reply_to() . '>' ) ) );
		if ( ! $ok ) {
			wp_send_json_error( __( 'the mail server did not accept the e-mail', 'shootbook' ) );
		}
		if ( ! $cid && $bid ) {
			$cid = (int) get_post_meta( $bid, '_bkb_client', true );
		}
		if ( $cid ) {
			$title = sanitize_text_field( (string) ( $p['title'] ?? '' ) );
			bkb_crm_add_event(
				$cid,
				'mail',
				/* translators: 1: reply title, 2: e-mail address */
				( $title ? sprintf( __( 'E-mail to the client (“%1$s”) to %2$s', 'shootbook' ), $title, $to ) : sprintf( /* translators: %s: e-mail address */ __( 'E-mail to the client to %s', 'shootbook' ), $to ) ) . ":\n\n" . $text,
				array( 'booking_id' => $bid )
			);
			bkb_crm_update_client( $cid, array( 'last_contact' => bkb_crm_now() ) );
			$c = bkb_crm_client( $cid );
			if ( $c && 'new' === $c['stage'] ) {
				bkb_crm_set_stage( $cid, 'replied', '', $bid );
			}
		}
		wp_send_json_success();
	}
}
