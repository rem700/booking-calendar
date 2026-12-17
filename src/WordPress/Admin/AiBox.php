<?php
/**
 * The AI assistant under a request, in the client card and on the form of a new request.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Admin;

use Shootbook\Admin\View;
use Shootbook\Ai\AiError;
use Shootbook\Ai\Assistant;
use Shootbook\Ai\ClientReview;
use Shootbook\Ai\MessageReader;
use Shootbook\Ai\ReplyDraft;
use Shootbook\Crm\Stage;
use Shootbook\WordPress\AiContext;
use Shootbook\WordPress\Scripts;
use WP_Post;

/**
 * Buttons that ask Claude for a draft reply, a summary with the next step, or the fields of a
 * request read from a message. The assistant only writes drafts: sending an e-mail, changing
 * the stage or adding a task happens when the admin presses the button under the draft.
 */
final class AiBox implements Screen {

	/**
	 * Sets up the box.
	 *
	 * @param View        $view      Templates.
	 * @param FormActions $forms     Form handlers.
	 * @param Assistant   $assistant Asks Claude.
	 */
	public function __construct(
		private readonly View $view,
		private readonly FormActions $forms,
		private readonly Assistant $assistant
	) {
	}

	/** Adds the boxes, the script and the handlers. */
	public function register(): void {
		add_action( 'add_meta_boxes_bk_booking', array( $this, 'add_box' ) );
		add_action( 'bkb_crm_card_history', array( $this, 'card' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the plugin's own hook.
		add_action( 'bkb_crm_new_form', array( $this, 'new_form' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the plugin's own hook.
		add_action( 'admin_enqueue_scripts', array( $this, 'scripts' ) );
		$this->forms->ajax( 'bkb_ai', $this->answer( ... ) );
	}

	/** The script, enqueued where a box is shown. */
	public function scripts(): void {
		Scripts::register( 'bkb-ai', 'ai' );
		wp_set_script_translations( 'bkb-ai', 'shootbook', BKB_DIR . 'languages' );
	}

	/** The box on the request screen, when a key is saved. */
	public function add_box(): void {
		if ( ! $this->assistant->ready() ) {
			return;
		}
		add_meta_box(
			'bkb_ai',
			__( 'AI assistant', 'shootbook' ),
			function ( WP_Post $post ): void {
				$cid = (int) get_post_meta( $post->ID, '_bkb_client', true );
				$this->render( 'reply', (int) $post->ID, $cid ? (array) bkb_crm_client( $cid ) : null );
			},
			'bk_booking',
			'normal',
			'high'
		);
	}

	/**
	 * The box in the client card.
	 *
	 * @param array<string, mixed> $client The client.
	 */
	public function card( array $client ): void {
		if ( $this->assistant->ready() ) {
			$b = bkb_replies_latest_booking( (int) $client['id'] );
			$this->render( 'card', $b ? (int) $b['id'] : 0, $client );
		}
	}

	/**
	 * The box on the form of a request added by hand.
	 *
	 * @param array<string, mixed>|null $client The client it is for, or null.
	 */
	public function new_form( ?array $client ): void {
		if ( $this->assistant->ready() ) {
			$this->render( 'read', 0, $client );
		}
	}

	/**
	 * Prints a box.
	 *
	 * @param string                    $kind    reply (under a request), card or read.
	 * @param int                       $booking Request id, or 0.
	 * @param array<string, mixed>|null $client  The client, or null.
	 */
	private function render( string $kind, int $booking, ?array $client ): void {
		$b     = $booking ? bkb_get( $booking ) : null;
		$names = bkb_lang_names();
		$langs = array();
		foreach ( bkb_langs() as $l ) {
			$langs[ $l ] = $names[ $l ] ?? strtoupper( $l );
		}
		$email = $b ? (string) $b['email'] : (string) ( $client['email'] ?? '' );
		$this->view->render(
			'admin/ai/box',
			array(
				'kind'        => $kind,
				'booking_id'  => $booking,
				'client_id'   => (int) ( $client['id'] ?? 0 ),
				'langs'       => $langs,
				'client_lang' => bkb_reply_client_lang( $b, $client ),
				'nonce'       => wp_create_nonce( 'bkb_ai' ),
				'send_nonce'  => wp_create_nonce( 'bkb_send_reply' ),
				'ajax_url'    => admin_url( 'admin-ajax.php' ),
				'email'       => is_email( $email ) ? $email : '',
				'instagram'   => (string) ( $client['instagram'] ?? '' ),
				'over_limit'  => $this->assistant->over_limit(),
				'stages'      => bkb_crm_stages(),
				'page_url'    => admin_url( 'edit.php?post_type=bk_booking&page=' . AiScreen::SLUG ),
			)
		);
		wp_enqueue_script( 'bkb-ai' );
	}

	/** Answers a button of a box: reply, review, read, stage or task. */
	public function answer(): void {
		$p    = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput -- nonce checked in FormActions; each field is cleaned below.
		$what = sanitize_key( (string) ( $p['what'] ?? '' ) );
		$cid  = (int) ( $p['client'] ?? 0 );
		$c    = $cid ? bkb_crm_client( $cid ) : null;
		$c    = $c ? (array) $c : null;
		try {
			switch ( $what ) {
				case 'reply':
					$bid = (int) ( $p['booking'] ?? 0 );
					$b   = $bid && 'bk_booking' === get_post_type( $bid ) ? bkb_get( $bid ) : null;
					if ( ! $c && $b ) {
						$own = (int) get_post_meta( $bid, '_bkb_client', true );
						$c   = $own ? (array) bkb_crm_client( $own ) : null;
					}
					$lang = sanitize_key( (string) ( $p['lang'] ?? '' ) );
					$task = new ReplyDraft(
						AiContext::studio(),
						AiContext::situation( $b, $c ),
						AiContext::lang_name( '' !== $lang ? $lang : bkb_reply_client_lang( $b, $c ) ),
						AiContext::lang_name( AiContext::admin_lang() ),
						sanitize_textarea_field( (string) ( $p['wish'] ?? '' ) ),
						AiContext::examples()
					);
					wp_send_json_success( $this->assistant->run( $task, (int) ( $c['id'] ?? 0 ) ) );
					break;
				case 'review':
					if ( ! $c ) {
						wp_send_json_error( __( 'no such client', 'shootbook' ) );
					}
					$task               = new ClientReview( AiContext::studio(), AiContext::situation( null, $c ), AiContext::today(), array_map( static fn ( Stage $s ): string => $s->value, Stage::cases() ), AiContext::lang_name( AiContext::admin_lang() ) );
					$out                = $this->assistant->run( $task, (int) $c['id'] );
					$out['stage_label'] = '' !== $out['stage'] ? bkb_crm_stage_label( $out['stage'] ) : '';
					$out['due_label']   = '' !== $out['due'] ? wp_date( 'j.m.Y', (int) strtotime( $out['due'] . ' 12:00' ) ) : '';
					wp_send_json_success( $out );
					break;
				case 'read':
					wp_send_json_success( $this->read( sanitize_textarea_field( (string) ( $p['text'] ?? '' ) ) ) );
					break;
				case 'stage':
					$stage = sanitize_key( (string) ( $p['stage'] ?? '' ) );
					if ( ! $c || ! isset( bkb_crm_stages()[ $stage ] ) ) {
						wp_send_json_error( __( 'no such client', 'shootbook' ) );
					}
					bkb_crm_set_stage( (int) $c['id'], $stage );
					wp_send_json_success();
					break;
				case 'task':
					$text = sanitize_textarea_field( (string) ( $p['text'] ?? '' ) );
					if ( ! $c || '' === trim( $text ) ) {
						wp_send_json_error( __( 'no such client', 'shootbook' ) );
					}
					$due = ClientsScreen::due( (string) ( $p['due'] ?? '' ) );
					bkb_crm_add_event( (int) $c['id'], 'task', $text . "\n(" . __( 'suggested by the AI assistant', 'shootbook' ) . ')', '' !== $due ? array( 'due' => $due ) : array() );
					wp_send_json_success();
					break;
				default:
					wp_send_json_error( 'unknown' );
			}
		} catch ( AiError $e ) {
			wp_send_json_error( self::error_text( $e ) );
		}
	}

	/**
	 * The fields of a request read from a message.
	 *
	 * @param string $text The message or the chat.
	 * @return array<string, mixed>
	 * @throws AiError When Claude could not answer.
	 */
	private function read( string $text ): array {
		if ( '' === trim( $text ) ) {
			throw new AiError( 'answer', 'empty' );
		}
		$cfg  = (array) bkb_cfg();
		$durs = array_map( 'strval', bkb_durations() );
		foreach ( (array) $cfg['packages'] as $pk ) {
			$durs[] = 'p:' . $pk['id'];
		}
		$task = new MessageReader(
			AiContext::studio(),
			$text,
			AiContext::today(),
			array_map( static fn ( array $s ): string => (string) $s['id'], (array) $cfg['services'] ),
			array_map( static fn ( array $l ): string => (string) $l['id'], (array) $cfg['locations'] ),
			$durs,
			array_values( array_unique( array_merge( bkb_langs(), bkb_known_langs() ) ) )
		);
		return $this->assistant->run( $task );
	}

	/**
	 * What went wrong, for the admin.
	 *
	 * @param AiError $e The error.
	 */
	public static function error_text( AiError $e ): string {
		return match ( $e->reason ) {
			'no_key'     => __( 'Add the API key on the AI assistant page.', 'shootbook' ),
			'limit'      => __( 'The monthly limit of the AI assistant is reached. You can change it on the AI assistant page.', 'shootbook' ),
			'key'        => __( 'Anthropic did not accept the API key. Check it on the AI assistant page.', 'shootbook' ),
			'credit'     => __( 'There is no money left on the Anthropic account. Top it up in Claude Console.', 'shootbook' ),
			'busy'       => __( 'Claude is busy now. Try again in a minute.', 'shootbook' ),
			'refusal'    => __( 'Claude declined to answer this.', 'shootbook' ),
			'answer'     => __( 'Claude did not give a usable answer. Try again.', 'shootbook' ),
			/* translators: %s: error message */
			'connection' => sprintf( __( 'No connection to Anthropic: %s', 'shootbook' ), $e->getMessage() ),
			/* translators: %s: error message */
			default      => sprintf( __( 'Anthropic answered with an error: %s', 'shootbook' ), $e->getMessage() ),
		};
	}
}
