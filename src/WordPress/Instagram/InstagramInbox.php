<?php
/**
 * Messages from Instagram.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Instagram;

use Shootbook\Core\Hooks;
use Shootbook\Core\Mail\Outbox;
use Shootbook\Crm\ClientRepository;
use Shootbook\Crm\CrmJournal;
use Shootbook\Crm\InstagramHandle;
use Shootbook\Instagram\Conversations;
use Shootbook\Instagram\MessageText;
use Shootbook\Instagram\ReplyWindow;
use Shootbook\WordPress\Crm\Digest;
use Shootbook\WordPress\SiteProfile;
use WP_Error;

/**
 * A new person becomes a client with the source Instagram, and every message goes to the client's
 * history. The studio can answer within 24 hours after the client's last message.
 */
final class InstagramInbox {

	/**
	 * Sets up the service.
	 *
	 * @param InstagramAccount $account   The Instagram account of the site.
	 * @param InstagramClient  $instagram Calls to Instagram.
	 * @param InstagramPeople  $people    Who wrote to the studio.
	 * @param ClientRepository $clients   The clients.
	 * @param CrmJournal       $journal   History of the clients.
	 * @param SiteProfile      $site      Name, addresses and languages of the site.
	 * @param Outbox           $outbox    E-mails of the plugin.
	 * @param Hooks            $hooks     The public hooks.
	 */
	public function __construct(
		private readonly InstagramAccount $account,
		private readonly InstagramClient $instagram,
		private readonly InstagramPeople $people,
		private readonly ClientRepository $clients,
		private readonly CrmJournal $journal,
		private readonly SiteProfile $site,
		private readonly Outbox $outbox,
		private readonly Hooks $hooks
	) {
	}

	/**
	 * The client for an Instagram user: known already, the same @name in the CRM, or a new client.
	 *
	 * @param string    $igsid  Instagram id of the person.
	 * @param bool|null $is_new Becomes true when the client is new.
	 */
	public function client_for( string $igsid, ?bool &$is_new = false ): int {
		global $wpdb;
		$p = $this->people->find( $igsid );
		if ( $p && $p['client_id'] && $this->clients->find( (int) $p['client_id'] ) ) {
			return (int) $p['client_id'];
		}
		$prof     = $this->instagram->call( 'GET', rawurlencode( $igsid ), array( 'fields' => 'name,username' ) );
		$username = is_wp_error( $prof ) ? '' : InstagramHandle::normalize( (string) ( $prof['username'] ?? '' ) );
		$name     = is_wp_error( $prof ) ? '' : sanitize_text_field( (string) ( $prof['name'] ?? '' ) );
		$c        = $username ? $this->clients->find_by_instagram( $username ) : null;
		if ( $c ) {
			$cid = (int) $c['id'];
		} else {
			$now    = $this->journal->now();
			$cid    = $this->clients->insert(
				array(
					'email'        => '',
					'instagram'    => $username,
					'name'         => $name ? $name : ( $username ? '' : 'Instagram ' . substr( $igsid, -6 ) ),
					'phone'        => '',
					'lang'         => '',
					'source'       => 'Instagram',
					'stage'        => 'new',
					'lost_reason'  => '',
					'notes'        => '',
					'created'      => $now,
					'last_contact' => $now,
				)
			);
			$is_new = true;
		}
		$wpdb->replace( // phpcs:ignore WordPress.DB
			InstagramPeople::table( 'people' ),
			array(
				'igsid'     => $igsid,
				'client_id' => $cid,
				'username'  => $username,
				'last_in'   => $p['last_in'] ?? null,
			)
		);
		return $cid;
	}

	/**
	 * Text for the history: the message, or what was attached.
	 *
	 * @param array<mixed> $msg The message as Instagram gives it.
	 */
	public static function text( array $msg ): string {
		$text = new MessageText(
			array(
				'image'         => __( 'photo', 'shootbook' ),
				'video'         => __( 'video', 'shootbook' ),
				'audio'         => __( 'voice message', 'shootbook' ),
				'share'         => __( 'shared post', 'shootbook' ),
				'story_mention' => __( 'mention in a story', 'shootbook' ),
				'ig_reel'       => __( 'reel', 'shootbook' ),
				'reply_story'   => __( 'reply to a story', 'shootbook' ),
				'message'       => __( 'message', 'shootbook' ),
			)
		);
		return $text->of( (array) $msg );
	}

	/**
	 * Saves one message, once. Gives the history entry id, or 0 when it was saved before or is not a message.
	 *
	 * @param string $mid      Instagram message id.
	 * @param string $igsid    The other person (not the studio).
	 * @param bool   $incoming From the client (true) or from the studio (false).
	 * @param string $text     Text for the history.
	 * @param int    $time     Unix time of the message.
	 */
	public function save( string $mid, string $igsid, bool $incoming, string $text, int $time ): int {
		global $wpdb;
		if ( '' === $mid || '' === $igsid || $igsid === $this->account->get( 'ig_id' ) ) {
			return 0;
		}
		if ( $wpdb->get_var( $wpdb->prepare( 'SELECT mid FROM ' . InstagramPeople::table( 'messages' ) . ' WHERE mid = %s', $mid ) ) ) { // phpcs:ignore WordPress.DB
			return 0;
		}
		// Taken before the work, so the webhook and the hourly check do not save it twice.
		$taken = $wpdb->query( $wpdb->prepare( 'INSERT IGNORE INTO ' . InstagramPeople::table( 'messages' ) . ' (mid, igsid, event_id, created) VALUES (%s, %s, 0, %s)', $mid, $igsid, gmdate( 'Y-m-d H:i:s' ) ) ); // phpcs:ignore WordPress.DB
		if ( ! $taken ) {
			return 0;
		}
		$is_new = false;
		$cid    = $this->client_for( $igsid, $is_new );
		$when   = gmdate( 'Y-m-d H:i:s', $time ? $time : time() );
		$eid    = $this->journal->add_event( $cid, $incoming ? 'ig_in' : 'ig_out', $text, array( 'created' => $when ) );
		$wpdb->update( InstagramPeople::table( 'messages' ), array( 'event_id' => $eid ), array( 'mid' => $mid ) ); // phpcs:ignore WordPress.DB

		$c = $this->clients->find( $cid );
		if ( $c && $when > $c['last_contact'] ) {
			$this->clients->update( $cid, array( 'last_contact' => $when ) );
		}
		if ( $incoming ) {
			$p = $this->people->find( $igsid );
			if ( $p && ( ! $p['last_in'] || $when > $p['last_in'] ) ) {
				$wpdb->update( InstagramPeople::table( 'people' ), array( 'last_in' => $when ), array( 'igsid' => $igsid ) ); // phpcs:ignore WordPress.DB
			}
			if ( $is_new ) {
				$this->notify( $cid, $text );
			}
		} elseif ( $c && 'new' === $c['stage'] ) {
			$this->journal->set_stage( $cid, 'replied' );
		}
		$this->hooks->action( 'bkb_ig_message_saved', $eid, $cid, $incoming );
		return $eid;
	}

	/**
	 * A new person wrote: tell the studio by e-mail, like a new request.
	 *
	 * @param int    $client_id Client id.
	 * @param string $text      Text.
	 */
	public function notify( int $client_id, string $text ): void {
		if ( ! $this->hooks->filter( 'bkb_ig_notify', true, $client_id ) ) {
			return;
		}
		$c = $this->clients->find( $client_id );
		if ( ! $c ) {
			return;
		}
		$who  = $c['name'] ? $c['name'] : '@' . $c['instagram'];
		$body = $text . "\n\n" . ( $c['instagram'] ? 'https://instagram.com/' . $c['instagram'] . "\n" : '' ) . Digest::client_url( $client_id );
		/* translators: %s: client's name or @name */
		$this->outbox->send( $this->site->notify_emails(), sprintf( __( 'New message on Instagram from %s', 'shootbook' ), $who ), $body );
	}

	/**
	 * Read conversations changed since the last check and save the messages that are missing.
	 */
	public function sync(): int {
		if ( ! $this->account->connected() ) {
			return 0;
		}
		$o     = $this->account->get();
		$since = $o['last_sync'] ? $o['last_sync'] - HOUR_IN_SECONDS : time() - 3 * DAY_IN_SECONDS;
		$start = time();
		$saved = 0;
		$r     = $this->instagram->call(
			'GET',
			'me/conversations',
			array(
				'platform' => 'instagram',
				'fields'   => 'id,updated_time,messages.limit(25){id,created_time,from,to,message,attachments}',
				'limit'    => '25',
			)
		);
		if ( is_wp_error( $r ) ) {
			$this->account->set( array( 'last_error' => $r->get_error_message() ) );
			return 0;
		}
		foreach ( Conversations::messages( (array) $r, (int) $since, (string) $o['ig_id'] ) as $m ) {
			$saved += $this->save( $m->mid, $m->person, $m->incoming, self::text( $m->raw ), $m->time ) ? 1 : 0;
		}
		$this->account->set(
			array(
				'last_sync'  => $start,
				'last_error' => '',
			)
		);
		return $saved;
	}

	/**
	 * Until when the studio can write to this client (unix time), or 0 if it cannot now.
	 *
	 * @param array<string, mixed> $person The person, or null.
	 */
	public static function window( ?array $person ): int {
		return $person ? ReplyWindow::until( $person['last_in'] ? (string) $person['last_in'] : null, time() ) : 0;
	}

	/**
	 * Send a text to the client in Direct and save it in the history.
	 *
	 * @param int    $client_id Client id.
	 * @param string $text      Text.
	 * @return true|WP_Error
	 */
	public function send( int $client_id, string $text ): bool|WP_Error {
		$p = $this->people->find_by_client( $client_id );
		if ( ! $p ) {
			return new WP_Error( 'bkb_ig', __( 'This client has not written on Instagram yet.', 'shootbook' ) );
		}
		if ( ! self::window( $p ) ) {
			return new WP_Error( 'bkb_ig', __( 'More than 24 hours have passed since the client’s last message. Instagram lets you write only after the client writes again.', 'shootbook' ) );
		}
		$r = $this->instagram->call(
			'POST',
			rawurlencode( (string) $this->account->get( 'ig_id' ) ) . '/messages',
			array(
				'recipient' => array( 'id' => $p['igsid'] ),
				'message'   => array( 'text' => $text ),
			)
		);
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$mid = (string) ( $r['message_id'] ?? '' );
		if ( '' === $mid ) {
			return new WP_Error( 'bkb_ig', 'no message_id' );
		}
		$this->save( $mid, $p['igsid'], false, $text, time() );
		return true;
	}
}
