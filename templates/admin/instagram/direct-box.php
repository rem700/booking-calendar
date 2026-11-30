<?php
/**
 * "Answer in Instagram Direct" in the client card.
 *
 * @package Shootbook
 *
 * @var array{client_id: int, until: string} $v
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="bkb-ig-box" data-client="<?php echo (int) $v['client_id']; ?>" style="margin:12px 0;padding:10px 12px;border:1px solid #dcdcde;border-radius:6px;background:#f6f7f7">
	<p style="margin-top:0"><b><?php esc_html_e( 'Answer in Instagram Direct', 'shootbook' ); ?></b><br>
	<?php
	if ( '' !== $v['until'] ) {
		/* translators: %s: date and time */
		echo esc_html( sprintf( __( 'You can write until %s, 24 hours after the client’s last message.', 'shootbook' ), $v['until'] ) );
	} else {
		esc_html_e( 'More than 24 hours have passed since the client’s last message. Instagram lets you write only after the client writes again.', 'shootbook' );
	}
	?>
	</p>
	<?php if ( '' !== $v['until'] ) : ?>
		<textarea class="widefat" rows="3" data-ig-text></textarea>
		<p style="margin-bottom:0"><button type="button" class="button button-primary" data-ig-send><?php esc_html_e( 'Send to Direct', 'shootbook' ); ?></button> <span data-ig-result></span></p>
	<?php endif; ?>
</div>
