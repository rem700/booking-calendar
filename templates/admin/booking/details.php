<?php
/**
 * The "Request details" box of one request: the request, the answer buttons, Google Calendar,
 * another time and the notices after an action.
 *
 * @package Shootbook
 *
 * @var array<string, mixed> $v Data from Shootbook\WordPress\Admin\BookingsScreen.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<table class="form-table" style="margin-top:0">
	<tr><th style="width:170px;padding:8px 10px"><?php esc_html_e( 'Status', 'shootbook' ); ?></th><td style="padding:8px 10px"><?php echo $v['status_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bkb_status_label() escapes. ?></td></tr>
	<tr><th style="padding:8px 10px"><?php esc_html_e( 'When', 'shootbook' ); ?></th><td style="padding:8px 10px"><?php echo esc_html( $v['when'] ) . ( $v['prep'] ? ' <span class="description">' . esc_html__( '(with preparation)', 'shootbook' ) . '</span>' : '' ); ?></td></tr>
	<?php foreach ( $v['lines'] as $line ) : ?>
		<tr><th style="padding:8px 10px"><?php echo esc_html( $line[0] ); ?></th><td style="padding:8px 10px"><?php echo nl2br( esc_html( $line[1] ) ); ?></td></tr>
	<?php endforeach; ?>
	<tr><th style="padding:8px 10px"><?php esc_html_e( 'Message', 'shootbook' ); ?></th><td style="padding:8px 10px"><?php echo nl2br( esc_html( '' !== $v['msg'] ? $v['msg'] : '—' ) ); ?></td></tr>
</table>
<?php if ( ! empty( $v['flex'] ) ) : ?>
	<div class="notice notice-warning inline"><p><?php esc_html_e( 'The client did not choose a time. Agree on it, set it below under “Change the time”, then confirm the request.', 'shootbook' ); ?></p></div>
<?php endif; ?>
<p style="margin:16px 0 6px">
	<?php foreach ( $v['actions'] as $a ) : ?>
		<a class="button <?php echo esc_attr( $a['class'] ); ?>" href="<?php echo esc_url( $a['url'] ); ?>"><?php echo esc_html( $a['label'] ); ?></a>
	<?php endforeach; ?>
<?php if ( $v['gcal_connected'] ) : ?>
</p>
<p class="description"><?php esc_html_e( 'The client gets the e-mail in their language.', 'shootbook' ); ?> <?php echo $v['gcal_line']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bkb_gcal_request_line() escapes. ?></p>
<?php else : ?>
	<a class="button" target="_blank" rel="noopener" href="<?php echo esc_url( $v['gcal_link'] ); ?>"><?php esc_html_e( 'Add to Google Calendar', 'shootbook' ); ?></a>
</p>
<p class="description"><?php esc_html_e( 'The client gets the e-mail in their language. Add a confirmed booking to Google Calendar so the time is busy for others too.', 'shootbook' ); ?> <a href="<?php echo esc_url( $v['gcal_page'] ); ?>"><?php esc_html_e( 'Or connect Google Calendar, then it happens by itself.', 'shootbook' ); ?></a></p>
<?php endif; ?>
<?php
if ( null !== $v['move'] ) {
	require __DIR__ . '/move.php';
}
?>
<?php foreach ( $v['notices'] as $n ) : ?>
	<div class="notice notice-<?php echo esc_attr( $n[0] ); ?> inline"><p><?php echo esc_html( $n[1] ); ?></p></div>
<?php endforeach; ?>
