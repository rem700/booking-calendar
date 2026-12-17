<?php
/**
 * The page where the site owner allows the Claude app to connect.
 *
 * @package Shootbook
 *
 * @var array<string, mixed> $v Page data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?php esc_html_e( 'Connect Claude', 'shootbook' ); ?></title>
<style>
body { margin: 0; background: #f0f0f1; color: #1d2327; font: 15px/1.5 -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
.bkb-consent { max-width: 440px; margin: 8vh auto; background: #fff; border: 1px solid #dcdcde; border-radius: 8px; padding: 28px 32px; }
h1 { font-size: 21px; margin: 0 0 16px; }
ul { padding-left: 20px; }
li { margin: 4px 0; }
.bkb-host { font-weight: 600; word-break: break-all; }
.bkb-warn { background: #fcf9e8; border-left: 4px solid #dba617; padding: 8px 12px; }
.bkb-actions { display: flex; gap: 12px; margin-top: 24px; }
button { font: inherit; padding: 8px 18px; border-radius: 4px; cursor: pointer; border: 1px solid #2271b1; }
.bkb-allow { background: #2271b1; color: #fff; }
.bkb-deny { background: #fff; color: #2271b1; }
.bkb-small { color: #50575e; font-size: 13px; }
</style>
</head>
<body>
<main class="bkb-consent">
	<h1><?php esc_html_e( 'Connect Claude to the studio', 'shootbook' ); ?></h1>
	<p>
		<?php
		/* translators: 1: client name, 2: site name */
		echo esc_html( sprintf( __( '%1$s asks for access to the requests and clients of %2$s.', 'shootbook' ), $v['client'], $v['site'] ) );
		?>
	</p>
	<p><?php esc_html_e( 'After you allow it, Claude can:', 'shootbook' ); ?></p>
	<ul>
		<li><?php esc_html_e( 'read requests, clients with their history, tasks, free times, services and prices', 'shootbook' ); ?></li>
		<?php if ( $v['writes'] ) : ?>
			<li><?php esc_html_e( 'add notes, tasks and requests and change the stage of a client, when you ask it to', 'shootbook' ); ?></li>
		<?php endif; ?>
	</ul>
	<p><?php esc_html_e( 'Claude cannot send messages to clients, delete anything or change prices and settings.', 'shootbook' ); ?></p>
	<p><?php esc_html_e( 'The answer goes to:', 'shootbook' ); ?> <span class="bkb-host"><?php echo esc_html( $v['host'] ); ?></span></p>
	<?php if ( $v['loopback'] ) : ?>
		<p class="bkb-warn"><?php esc_html_e( 'This is an app on your own computer, like Claude Code. Allow it only if you started the connection yourself just now.', 'shootbook' ); ?></p>
	<?php endif; ?>
	<form method="post" action="<?php echo esc_url( $v['post_url'] ); ?>">
		<input type="hidden" name="action" value="bkb_mcp_consent">
		<?php wp_nonce_field( 'bkb_mcp_consent' ); ?>
		<?php foreach ( $v['fields'] as $k => $val ) : ?>
			<input type="hidden" name="<?php echo esc_attr( $k ); ?>" value="<?php echo esc_attr( $val ); ?>">
		<?php endforeach; ?>
		<div class="bkb-actions">
			<button type="submit" name="allow" value="1" class="bkb-allow"><?php esc_html_e( 'Allow', 'shootbook' ); ?></button>
			<button type="submit" name="deny" value="1" class="bkb-deny"><?php esc_html_e( 'Deny', 'shootbook' ); ?></button>
		</div>
	</form>
	<p class="bkb-small">
		<?php
		/* translators: %s: user name */
		echo esc_html( sprintf( __( 'Signed in as %s. You can remove the connection any time on the AI assistant page.', 'shootbook' ), $v['user'] ) );
		?>
	</p>
</main>
</body>
</html>
