<?php
/**
 * Forms of the admin screens.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Admin;

use Closure;

/**
 * One place for the checks every admin form needs: the user's rights first, then the nonce,
 * then the handler. Forms post to admin-post.php with action=<name>.
 */
final class FormActions {

	/**
	 * Adds a form handler that needs the manage_options right and the nonce named like the action.
	 *
	 * @param string  $action  Action name, like bkb_embed_sites.
	 * @param Closure $handler Runs after the checks.
	 */
	public function admin( string $action, Closure $handler ): void {
		$this->add( $action, static fn (): bool => current_user_can( 'manage_options' ), static fn (): string => $action, $handler );
	}

	/**
	 * Adds a form handler with its own checks.
	 *
	 * @param string  $action  Action name.
	 * @param Closure $allowed Returns whether the user may send this form now.
	 * @param Closure $nonce   Returns the nonce action to check.
	 * @param Closure $handler Runs after the checks.
	 */
	public function add( string $action, Closure $allowed, Closure $nonce, Closure $handler ): void {
		add_action(
			'admin_post_' . $action,
			static function () use ( $allowed, $nonce, $handler ): void {
				self::guard( $allowed, $nonce );
				$handler();
			}
		);
	}

	/**
	 * Adds an admin-ajax handler that needs the manage_options right and the nonce named like the action.
	 * A user without the right gets a JSON error, as the scripts expect.
	 *
	 * @param string  $action  Action name, like bkb_send_reply.
	 * @param Closure $handler Runs after the checks and answers with wp_send_json_*().
	 */
	public function ajax( string $action, Closure $handler ): void {
		add_action(
			'wp_ajax_' . $action,
			static function () use ( $action, $handler ): void {
				if ( ! current_user_can( 'manage_options' ) ) {
					wp_send_json_error( __( 'not allowed', 'shootbook' ) );
				}
				check_ajax_referer( $action );
				$handler();
			}
		);
	}

	/**
	 * Stops the request when the user may not send the form or the nonce is wrong.
	 *
	 * @param Closure $allowed Returns whether the user may send this form now.
	 * @param Closure $nonce   Returns the nonce action to check.
	 */
	public static function guard( Closure $allowed, Closure $nonce ): void {
		if ( ! $allowed() ) {
			wp_die( 'Forbidden' );
		}
		check_admin_referer( (string) $nonce() );
	}

	/**
	 * Sends the browser back to an admin page and ends the request.
	 *
	 * @param string $path Path after wp-admin/, like edit.php?post_type=bk_booking&page=bkb-embed.
	 */
	public static function back( string $path ): never {
		wp_safe_redirect( admin_url( $path ) );
		exit;
	}
}
