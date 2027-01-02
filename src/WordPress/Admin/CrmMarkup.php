<?php
/**
 * Parts of the client screens.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Admin;

use Shootbook\Core\Hooks;
use Shootbook\Core\Settings;
use Shootbook\Crm\StageLabels;

/**
 * Small pieces of HTML and labels shared by the screens of the requests and the clients.
 */
final class CrmMarkup {

	/**
	 * Sets up the service.
	 *
	 * @param StageLabels $stages   Names of the stages.
	 * @param Settings    $settings The settings.
	 * @param Hooks       $hooks    The public hooks.
	 */
	public function __construct(
		private readonly StageLabels $stages,
		private readonly Settings $settings,
		private readonly Hooks $hooks
	) {
	}

	/**
	 * The stage as a coloured label.
	 *
	 * @param string $s Code of the stage.
	 */
	public function stage_badge( string $s ): string {
		return '<span class="bkb-stage bkb-stage-' . esc_attr( $s ) . '">' . esc_html( $this->stages->of( $s ) ) . '</span>';
	}

	/**
	 * The address of an admin action with its nonce.
	 *
	 * @param string               $action Name of the action.
	 * @param array<string, mixed> $args   Arguments.
	 */
	public static function action_url( string $action, array $args = array() ): string {
		return wp_nonce_url( add_query_arg( array_merge( array( 'action' => $action ), $args ), admin_url( 'admin-post.php' ) ), $action );
	}

	/**
	 * The name of a history entry type. The bkb_crm_event_label filter names the types other plugins add.
	 *
	 * @param string $type Type.
	 */
	public function event_label( string $type ): string {
		$m = array(
			'request' => __( 'Request', 'shootbook' ),
			'status'  => __( 'Answer to the request', 'shootbook' ),
			'stage'   => __( 'Stage', 'shootbook' ),
			'note'    => __( 'Note', 'shootbook' ),
			'task'    => __( 'Task', 'shootbook' ),
			'mail'    => __( 'E-mail', 'shootbook' ),
			'message' => __( 'Message', 'shootbook' ),
		);
		return (string) $this->hooks->filter( 'bkb_crm_event_label', $m[ $type ] ?? $type, $type );
	}

	/**
	 * Instagram, e-mail and phone of a client as links.
	 *
	 * @param array<string, mixed> $c The client.
	 */
	public static function contacts( array $c ): string {
		$out = array();
		if ( $c['instagram'] ) {
			$out[] = '<a href="' . esc_url( 'https://instagram.com/' . $c['instagram'] ) . '" target="_blank" rel="noopener">@' . esc_html( $c['instagram'] ) . '</a>';
		}
		if ( $c['email'] ) {
			$out[] = '<a href="mailto:' . esc_attr( $c['email'] ) . '">' . esc_html( $c['email'] ) . '</a>';
		}
		if ( $c['phone'] ) {
			$out[] = esc_html( $c['phone'] );
		}
		return implode( '<br>', $out );
	}

	/**
	 * Sources to pick from when a client is added by hand: the standard ones, then the studio's own from the settings.
	 *
	 * @return list<string>
	 */
	public function manual_sources(): array {
		$list   = array( 'Instagram', 'Facebook', 'WhatsApp', 'Telegram', __( 'Phone', 'shootbook' ), 'E-mail', __( 'In person', 'shootbook' ), __( 'Recommendation', 'shootbook' ) );
		$crm    = (array) $this->settings->get( 'crm' );
		$own    = explode( "\n", str_replace( "\r", "\n", (string) ( $crm['sources'] ?? '' ) ) );
		$list   = array_merge( $list, array_filter( array_map( 'trim', $own ), static fn( string $s ): bool => '' !== $s ) );
		$list[] = __( 'Other', 'shootbook' );
		return array_values( array_unique( $list ) );
	}

	/**
	 * The status of a request in its colour.
	 *
	 * @param string $s Code of the status.
	 */
	public static function status( string $s ): string {
		$m = array(
			'pending'   => '<span style="color:#b26200;font-weight:600">' . esc_html__( 'Waiting for an answer', 'shootbook' ) . '</span>',
			'confirmed' => '<span style="color:#1a7f37;font-weight:600">' . esc_html__( 'Confirmed', 'shootbook' ) . '</span>',
			'declined'  => '<span style="color:#8c8f94">' . esc_html__( 'Declined', 'shootbook' ) . '</span>',
		);
		return $m[ $s ] ?? esc_html( $s );
	}
}
