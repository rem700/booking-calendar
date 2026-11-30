<?php
/**
 * The form that the "Change the time" fields of a request belong to, printed after the request screen's own form.
 *
 * @package Shootbook
 *
 * @var array{post_url: string, id: int} $v
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<form method="post" action="<?php echo esc_url( $v['post_url'] ); ?>" id="bkb-move">
	<input type="hidden" name="action" value="bkb_move"><input type="hidden" name="id" value="<?php echo (int) $v['id']; ?>">
	<?php wp_nonce_field( 'bkb_move_' . $v['id'], '_wpnonce', false ); ?>
</form>
