<?php
/**
 * Google Calendar when it is connected: the status and the options.
 *
 * @package Shootbook
 *
 * @var array<string, mixed> $v Data from Shootbook\WordPress\Admin\GoogleCalendarScreen.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<h2><?php esc_html_e( 'Status', 'shootbook' ); ?></h2>
<p>
<?php
/* translators: 1: Google account, 2: calendar name */
echo esc_html( sprintf( __( 'Connected to %1$s. Bookings go to the calendar “%2$s”.', 'shootbook' ), $v['account'], $v['calendar_name'] ) );
echo '<br>';
echo esc_html( __( 'Last change sent:', 'shootbook' ) . ' ' . ( '' !== $v['last_push'] ? $v['last_push'] : __( 'none yet', 'shootbook' ) ) );
?>
</p>
<?php if ( $v['dirty'] ) : ?>
	<div class="notice notice-warning inline"><p>
	<?php
	/* translators: %d: number of bookings */
	echo esc_html( sprintf( __( 'Waiting to be sent: %d. The site tries again every hour.', 'shootbook' ), $v['dirty'] ) );
	if ( '' !== $v['last_error'] ) {
		echo '<br>' . esc_html( __( 'Last error:', 'shootbook' ) . ' ' . $v['last_error'] );
	}
	?>
	</p></div>
<?php endif; ?>
<form method="post" action="<?php echo esc_url( $v['post_url'] ); ?>">
	<input type="hidden" name="action" value="bkb_gcal_options">
	<?php wp_nonce_field( 'bkb_gcal_options' ); ?>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="bkb-gcal-cal"><?php esc_html_e( 'Calendar', 'shootbook' ); ?></label></th>
			<td>
				<?php if ( null === $v['calendars'] ) : ?>
					<p class="description"><?php echo esc_html( __( 'Could not get the list of calendars:', 'shootbook' ) . ' ' . $v['calendars_error'] ); ?></p>
					<input type="hidden" name="calendar" value="<?php echo esc_attr( $v['calendar'] ); ?>">
				<?php else : ?>
					<select id="bkb-gcal-cal" name="calendar">
						<?php foreach ( $v['calendars'] as $c ) : ?>
							<option value="<?php echo esc_attr( $c['id'] ); ?>" <?php selected( $c['id'], $v['calendar'] ); ?>><?php echo esc_html( $c['summary'] ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'When you choose another calendar, the bookings move there.', 'shootbook' ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Requests', 'shootbook' ); ?></th>
			<td><label><input type="checkbox" name="pending" value="1" <?php checked( $v['pending'] ); ?>> <?php esc_html_e( 'Also send requests that wait for an answer, with “?” before the title', 'shootbook' ); ?></label></td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Busy time', 'shootbook' ); ?></th>
			<td>
				<label><input type="checkbox" name="busy" value="1" <?php checked( $v['busy'] ); ?>> <?php esc_html_e( 'Other events of this calendar make the time busy on the site', 'shootbook' ); ?></label>
				<p class="description"><?php esc_html_e( 'Then the iCal address of the same calendar in the settings is not needed. Addresses of other calendars keep working.', 'shootbook' ); ?></p>
			</td>
		</tr>
	</table>
	<p class="submit"><button type="submit" class="button button-primary"><?php esc_html_e( 'Save', 'shootbook' ); ?></button></p>
</form>
<p>
	<a class="button" href="<?php echo esc_url( $v['resend_url'] ); ?>"><?php esc_html_e( 'Send all current bookings again', 'shootbook' ); ?></a>
	<a class="button" href="<?php echo esc_url( $v['off_url'] ); ?>"><?php esc_html_e( 'Disconnect', 'shootbook' ); ?></a>
</p>
