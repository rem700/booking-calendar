<?php
/**
 * The Google Calendar page: the connection and the calendar address for other apps.
 *
 * @package Shootbook
 *
 * @var array<string, mixed> $v Data from Shootbook\WordPress\Admin\GoogleCalendarScreen.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap bkb-gcal">
	<h1><?php esc_html_e( 'Google Calendar', 'shootbook' ); ?></h1>
	<p><?php esc_html_e( 'A confirmed booking appears in your Google Calendar by itself. When you change its time, the event moves. When you decline or delete the request, the event is removed. The events of the calendar are busy time on the site at once.', 'shootbook' ); ?></p>
	<?php if ( '' !== $v['notice'] ) : ?>
		<div class="notice notice-success"><p><?php echo esc_html( $v['notice'] ); ?></p></div>
	<?php endif; ?>
	<?php if ( '' !== $v['error'] ) : ?>
		<div class="notice notice-error"><p><?php echo esc_html( __( 'Google answered:', 'shootbook' ) . ' ' . $v['error'] ); ?></p></div>
	<?php endif; ?>

	<?php
	if ( $v['connected'] ) {
		require __DIR__ . '/gcal/connected.php';
	} else {
		require __DIR__ . '/gcal/setup.php';
	}
	?>

	<h2><?php esc_html_e( 'Calendar address for other apps', 'shootbook' ); ?></h2>
	<p><?php esc_html_e( 'Confirmed bookings as a calendar you can subscribe to in Apple Calendar, Outlook or on a phone. Apps check it on their own schedule, from a few minutes to a day. Keep the address private: anyone who has it sees the bookings.', 'shootbook' ); ?></p>
	<p><input type="text" class="large-text code" readonly id="bkb-feed-url" value="<?php echo esc_attr( $v['feed_url'] ); ?>" onclick="this.select()"></p>
	<p><a class="button" href="<?php echo esc_url( $v['renew_url'] ); ?>"><?php esc_html_e( 'Make a new address', 'shootbook' ); ?></a></p>
</div>
