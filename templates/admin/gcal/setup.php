<?php
/**
 * Google Calendar before it is connected: the steps and the keys.
 *
 * @package Shootbook
 *
 * @var array<string, mixed> $v Data from Shootbook\WordPress\Admin\GoogleCalendarScreen.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php if ( '' !== $v['last_error'] && $v['have_keys'] ) : ?>
	<div class="notice notice-warning inline"><p><?php echo esc_html( __( 'Last error:', 'shootbook' ) . ' ' . $v['last_error'] ); ?></p></div>
<?php endif; ?>
<h2><?php esc_html_e( 'How to connect', 'shootbook' ); ?></h2>
<p><?php esc_html_e( 'It is done once and is free. You make your own access in Google Cloud, so the bookings go only between this site and your Google account.', 'shootbook' ); ?></p>
<ol class="bkb-steps">
	<li>
	<?php
	/* translators: %s: link to Google Cloud console */
	printf( esc_html__( 'Open %s and create a project, for example “Shootbook”.', 'shootbook' ), '<a href="https://console.cloud.google.com/projectcreate" target="_blank" rel="noopener">Google Cloud</a>' );
	?>
	</li>
	<li>
	<?php
	/* translators: %s: link to the Google Calendar API page */
	printf( esc_html__( 'Turn on %s for this project.', 'shootbook' ), '<a href="https://console.cloud.google.com/apis/library/calendar-json.googleapis.com" target="_blank" rel="noopener">Google Calendar API</a>' );
	?>
	</li>
	<li>
	<?php
	/* translators: %s: link to Google Auth Platform */
	printf( esc_html__( 'In %s fill in the app name and your e-mail, and choose the type External.', 'shootbook' ), '<a href="https://console.cloud.google.com/auth/overview" target="_blank" rel="noopener">Google Auth Platform</a>' );
	?>
	</li>
	<li><?php esc_html_e( 'On the Audience tab press Publish app. While the app is in Testing, Google ends the access after 7 days.', 'shootbook' ); ?></li>
	<li>
	<?php
	esc_html_e( 'On the Clients tab create a client of the type Web application. Under Authorized redirect URIs add this address:', 'shootbook' );
	echo '<br><input type="text" class="large-text code" readonly value="' . esc_attr( $v['redirect_uri'] ) . '" onclick="this.select()">';
	?>
	</li>
	<li><?php esc_html_e( 'Copy the Client ID and the Client secret of the new client into the fields below and press the button.', 'shootbook' ); ?></li>
	<li><?php esc_html_e( 'Google will say the app is not verified. This is normal for your own app: press Advanced and go on.', 'shootbook' ); ?></li>
</ol>
<form method="post" action="<?php echo esc_url( $v['post_url'] ); ?>">
	<input type="hidden" name="action" value="bkb_gcal_keys">
	<?php wp_nonce_field( 'bkb_gcal_keys' ); ?>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="bkb-gcal-id">Client ID</label></th>
			<td><input type="text" class="large-text code" id="bkb-gcal-id" name="client_id" value="<?php echo esc_attr( $v['client_id'] ); ?>" autocomplete="off"></td>
		</tr>
		<tr>
			<th scope="row"><label for="bkb-gcal-secret">Client secret</label></th>
			<td><input type="password" class="regular-text code" id="bkb-gcal-secret" name="client_secret" value="" autocomplete="new-password" placeholder="<?php echo $v['has_secret'] ? esc_attr__( 'saved, leave empty to keep', 'shootbook' ) : ''; ?>"></td>
		</tr>
	</table>
	<p class="submit"><button type="submit" class="button button-primary"><?php esc_html_e( 'Save and sign in with Google', 'shootbook' ); ?></button></p>
</form>
