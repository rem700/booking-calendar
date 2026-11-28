<?php
/**
 * The Instagram Direct page: the status and how to connect.
 *
 * @package Shootbook
 *
 * @var array<string, mixed> $v Data from Shootbook\WordPress\Admin\InstagramScreen.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1><?php esc_html_e( 'Instagram Direct', 'shootbook' ); ?></h1>
	<p><?php esc_html_e( 'Messages to your Instagram account come into Requests → Clients. A person who writes for the first time becomes a new client with the source Instagram, and every message goes to the client’s history. You can answer from the client card within 24 hours after the client’s last message.', 'shootbook' ); ?></p>
	<?php if ( '' !== $v['notice'] ) : ?>
		<div class="notice notice-success"><p><?php echo esc_html( $v['notice'] ); ?></p></div>
	<?php endif; ?>
	<?php if ( '' !== $v['error'] ) : ?>
		<div class="notice notice-error"><p><?php echo esc_html( __( 'Instagram answered:', 'shootbook' ) . ' ' . $v['error'] ); ?></p></div>
	<?php endif; ?>

	<h2><?php esc_html_e( 'Status', 'shootbook' ); ?></h2>
	<?php if ( $v['connected'] ) : ?>
		<p>
		<?php
		/* translators: 1: @name of the account, 2: date */
		echo esc_html( sprintf( __( 'Connected to @%1$s. The access key is renewed automatically, the current one is valid until %2$s.', 'shootbook' ), $v['username'], $v['expires'] ) );
		?>
		</p>
		<p>
		<?php
		echo esc_html( __( 'Last message from Instagram:', 'shootbook' ) . ' ' . ( '' !== $v['last_hook'] ? $v['last_hook'] : __( 'none yet', 'shootbook' ) ) );
		echo '<br>';
		echo esc_html( __( 'Last hourly check:', 'shootbook' ) . ' ' . ( '' !== $v['last_sync'] ? $v['last_sync'] : __( 'none yet', 'shootbook' ) ) );
		?>
		</p>
		<?php if ( '' !== $v['last_error'] ) : ?>
			<p class="description"><?php echo esc_html( __( 'Last error:', 'shootbook' ) . ' ' . $v['last_error'] ); ?></p>
		<?php endif; ?>
		<p>
			<a class="button" href="<?php echo esc_url( $v['sync_url'] ); ?>"><?php esc_html_e( 'Check for new messages now', 'shootbook' ); ?></a>
			<a class="button-link-delete" style="margin-left:12px" href="<?php echo esc_url( $v['off_url'] ); ?>"><?php esc_html_e( 'Disconnect', 'shootbook' ); ?></a>
		</p>
	<?php else : ?>
		<p><?php esc_html_e( 'Not connected.', 'shootbook' ); ?></p>
	<?php endif; ?>

	<h2><?php esc_html_e( 'How to connect', 'shootbook' ); ?></h2>
	<ol>
		<li><?php esc_html_e( 'Your Instagram account must be a professional one: Business or Creator.', 'shootbook' ); ?></li>
		<li><?php esc_html_e( 'In the Instagram app, open Settings → Messages and story replies → Message controls → Connected tools, and turn on “Allow access to messages”.', 'shootbook' ); ?></li>
		<li><?php esc_html_e( 'On developers.facebook.com create an app of the Business type and add the Instagram product. Choose “API setup with Instagram login”.', 'shootbook' ); ?></li>
		<li><?php esc_html_e( 'In step “Generate access tokens”, add your Instagram account and generate a token. Paste it below together with the Instagram app secret from the same page.', 'shootbook' ); ?></li>
		<li><?php esc_html_e( 'In step “Configure webhooks”, paste the address and the verify token below, press “Verify and save”, then turn on the “messages” field.', 'shootbook' ); ?></li>
	</ol>
	<table class="form-table" role="presentation">
		<tr><th><?php esc_html_e( 'Callback URL', 'shootbook' ); ?></th><td><input type="text" class="large-text code" readonly value="<?php echo esc_attr( $v['webhook_url'] ); ?>" onclick="this.select()"></td></tr>
		<tr><th><?php esc_html_e( 'Verify token', 'shootbook' ); ?></th><td><input type="text" class="regular-text code" readonly value="<?php echo esc_attr( $v['verify'] ); ?>" onclick="this.select()"></td></tr>
	</table>
	<form method="post" action="<?php echo esc_url( $v['post_url'] ); ?>">
		<input type="hidden" name="action" value="bkb_ig_save">
		<?php wp_nonce_field( 'bkb_ig_save' ); ?>
		<table class="form-table" role="presentation">
			<tr><th><label for="bkb-ig-secret"><?php esc_html_e( 'Instagram app secret', 'shootbook' ); ?></label></th><td><input type="password" id="bkb-ig-secret" name="secret" class="regular-text" autocomplete="off" placeholder="<?php echo esc_attr( $v['has_secret'] ? __( 'saved, leave empty to keep it', 'shootbook' ) : '' ); ?>"></td></tr>
			<tr><th><label for="bkb-ig-token"><?php esc_html_e( 'Access token', 'shootbook' ); ?></label></th><td><input type="password" id="bkb-ig-token" name="token" class="large-text" autocomplete="off" placeholder="<?php echo esc_attr( $v['has_token'] ? __( 'saved, leave empty to keep it', 'shootbook' ) : '' ); ?>"></td></tr>
		</table>
		<p><button class="button button-primary"><?php esc_html_e( 'Connect', 'shootbook' ); ?></button></p>
	</form>
</div>
