<?php
/**
 * The AI assistant page.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Admin;

use Shootbook\Admin\View;
use Shootbook\Ai\AiError;
use Shootbook\Ai\AiSettings;
use Shootbook\Ai\Claude;
use Shootbook\Ai\Models;
use Shootbook\Crm\ClientRepository;
use Shootbook\Mcp\OAuth\OAuthStore;
use Shootbook\WordPress\Crm\Digest;
use Shootbook\WordPress\Mcp\ConnectorOptions;
use Shootbook\WordPress\OptionAiSettings;

/**
 * The studio's own Anthropic API key, the model, the monthly limits, what was spent and the journal.
 */
final class AiScreen implements Screen {

	public const SLUG = 'bkb-ai';

	/**
	 * Sets up the service.
	 *
	 * @param View             $view Templates.
	 * @param FormActions      $forms Form handlers.
	 * @param Claude           $claude The API, to check a key.
	 * @param AiSettings       $settings The key and the spending.
	 * @param OAuthStore       $oauth Connections of the Claude app.
	 * @param ClientRepository $clients Clients and their history.
	 */
	public function __construct(
		private readonly View $view,
		private readonly FormActions $forms,
		private readonly Claude $claude,
		private readonly AiSettings $settings,
		private readonly OAuthStore $oauth,
		private readonly ClientRepository $clients
	) {
	}

	/** Adds the menu item and the forms. */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ), 22 );
		$this->forms->admin( 'bkb_ai_save', $this->save( ... ) );
		$this->forms->admin( 'bkb_ai_check', $this->check( ... ) );
		$this->forms->admin( 'bkb_mcp_save', $this->save_connector( ... ) );
		$this->forms->admin( 'bkb_mcp_revoke', $this->revoke( ... ) );
	}

	/** The menu item under Bookings. */
	public function menu(): void {
		add_submenu_page( 'edit.php?post_type=bk_booking', __( 'AI assistant', 'shootbook' ), __( 'AI assistant', 'shootbook' ), 'manage_options', self::SLUG, array( $this, 'page' ) );
	}

	/** The page. */
	public function page(): void {
		$o     = OptionAiSettings::get();
		$key   = $this->settings->key();
		$msg   = sanitize_key( wp_unslash( $_GET['bkb_ai'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification -- only picks a notice.
		$err   = get_transient( 'bkb_ai_err' );
		$names = array(
			'reply'   => __( 'Draft reply', 'shootbook' ),
			'summary' => __( 'Summary and next step', 'shootbook' ),
			'read'    => __( 'Request from a message', 'shootbook' ),
			'check'   => __( 'Key check', 'shootbook' ),
		);
		delete_transient( 'bkb_ai_err' );
		$journal = array();
		foreach ( $o['journal'] as $e ) {
			$cid       = (int) ( $e['client'] ?? 0 );
			$c         = $cid ? $this->clients->find( (int) $cid ) : null;
			$journal[] = array(
				'time'       => wp_date( 'j.m.Y H:i', (int) ( $e['time'] ?? 0 ) ),
				'feature'    => $names[ (string) ( $e['feature'] ?? '' ) ] ?? (string) ( $e['feature'] ?? '' ),
				'model'      => Models::LIST[ Models::valid( (string) ( $e['model'] ?? '' ) ) ][0],
				'tokens'     => number_format_i18n( (int) ( $e['input'] ?? 0 ) ) . ' / ' . number_format_i18n( (int) ( $e['output'] ?? 0 ) ),
				'cost'       => '$' . number_format( (float) ( $e['cost'] ?? 0 ), 4 ),
				'client'     => $c ? (string) $c['name'] : '',
				'client_url' => $c ? Digest::client_url( (int) $cid ) : '',
				'error'      => '' !== (string) ( $e['error'] ?? '' ) ? AiBox::error_text( new AiError( (string) $e['error'], '' ) ) : '',
			);
		}
		$this->view->render(
			'admin/ai',
			array(
				'notice'        => array(
					'saved'   => __( 'Saved.', 'shootbook' ),
					'removed' => __( 'The key is removed from the site.', 'shootbook' ),
					'ok'      => __( 'The key works.', 'shootbook' ),
					'revoked' => __( 'The connection is removed. Claude no longer has access through it.', 'shootbook' ),
				)[ $msg ] ?? '',
				'error'         => $err ? (string) $err : '',
				'post_url'      => admin_url( 'admin-post.php' ),
				'has_key'       => '' !== $key,
				'key_end'       => '' !== $key ? substr( $key, -4 ) : '',
				'key_in_config' => OptionAiSettings::key_in_config(),
				'models'        => Models::names(),
				'model'         => $o['model'],
				'limit'         => $o['limit'] > 0 ? (string) $o['limit'] : '',
				'tokens'        => $o['tokens'] > 0 ? (string) $o['tokens'] : '',
				'mask'          => $o['mask'],
				'spent'         => number_format( $this->settings->spent(), 2 ),
				'used'          => number_format_i18n( $this->settings->tokens_used() ),
				'tokens_label'  => $o['tokens'] > 0 ? number_format_i18n( $o['tokens'] ) : '',
				'limit_label'   => $o['limit'] > 0 ? number_format( $o['limit'], 2 ) : '',
				'check_url'     => wp_nonce_url( admin_url( 'admin-post.php?action=bkb_ai_check' ), 'bkb_ai_check' ),
				'journal'       => $journal,
				'mcp'           => ConnectorOptions::get(),
				'mcp_url'       => ConnectorOptions::mcp_url(),
				'mcp_problem'   => ConnectorOptions::problem(),
				'connections'   => array_map(
					static function ( array $g ): array {
						$u = get_userdata( (int) $g['user'] );
						return array(
							'id'     => (string) $g['id'],
							'client' => (string) $g['client_name'],
							'user'   => $u ? $u->display_name : '',
							'since'  => wp_date( 'j.m.Y H:i', (int) $g['created'] ),
							'used'   => wp_date( 'j.m.Y H:i', (int) $g['used'] ),
						);
					},
					$this->oauth->grants()
				),
			)
		);
	}

	/**
	 * Back to the page with a notice or an error.
	 *
	 * @param string $msg saved, removed, ok or err.
	 * @param string $err The error text.
	 */
	private static function back( string $msg, string $err = '' ): never {
		if ( '' !== $err ) {
			set_transient( 'bkb_ai_err', $err, 60 );
		}
		FormActions::back( 'edit.php?post_type=bk_booking&page=' . self::SLUG . '&bkb_ai=' . $msg );
	}

	/** Saves the key, the model, the limits and the masking. */
	public function save(): void {
		// phpcs:disable WordPress.Security.NonceVerification -- checked in FormActions.
		$p   = wp_unslash( $_POST );
		$key = trim( sanitize_text_field( (string) ( $p['key'] ?? '' ) ) );
		// phpcs:enable
		$data = array(
			'model'  => Models::valid( sanitize_text_field( (string) ( $p['model'] ?? '' ) ) ),
			'limit'  => max( 0.0, round( (float) str_replace( ',', '.', (string) ( $p['limit'] ?? '' ) ), 2 ) ),
			'tokens' => max( 0, (int) preg_replace( '/\D/', '', (string) ( $p['tokens'] ?? '' ) ) ),
			'mask'   => ! empty( $p['mask'] ),
		);
		OptionAiSettings::set( $data );
		if ( ! empty( $p['remove'] ) ) {
			OptionAiSettings::save_key( '' );
			self::back( 'removed' );
		}
		if ( '' !== $key ) {
			if ( ! str_starts_with( $key, 'sk-ant-' ) ) {
				self::back( 'err', __( 'This does not look like an Anthropic API key. It starts with sk-ant-.', 'shootbook' ) );
			}
			OptionAiSettings::save_key( $key );
		}
		self::back( 'saved' );
	}

	/** Checks the key with a token count, which costs nothing. */
	public function check(): void {
		$key = $this->settings->key();
		if ( '' === $key ) {
			self::back( 'err', __( 'Add the API key on the AI assistant page.', 'shootbook' ) );
		}
		try {
			$this->claude->count(
				$key,
				array(
					'model'    => $this->settings->model(),
					'messages' => array(
						array(
							'role'    => 'user',
							'content' => 'Hello',
						),
					),
				)
			);
		} catch ( AiError $e ) {
			self::back( 'err', AiBox::error_text( $e ) );
		}
		self::back( 'ok' );
	}

	/** Turns the connector on or off and allows or forbids changes. */
	public function save_connector(): void {
		$p = wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification -- checked in FormActions.
		ConnectorOptions::set( ! empty( $p['on'] ), ! empty( $p['writes'] ) );
		self::back( 'saved' );
	}

	/** Removes a connection of the Claude app with all its tokens. */
	public function revoke(): void {
		$this->oauth->delete_grant( sanitize_text_field( (string) wp_unslash( $_POST['grant'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification -- checked in FormActions.
		self::back( 'revoked' );
	}
}
