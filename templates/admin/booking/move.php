<?php
/**
 * "Change the time" of one request.
 *
 * @package Shootbook
 *
 * @var array{move: array{date: string, time: string}} $v
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php
// The request screen is one big form, so these fields belong to a form printed after it (form="bkb-move").
?>
<details style="margin-top:14px"<?php echo ! empty( $v['flex'] ) ? ' open' : ''; ?>><summary style="cursor:pointer"><?php esc_html_e( 'Change the time', 'shootbook' ); ?></summary><div style="margin-top:8px">
	<label><?php esc_html_e( 'Date', 'shootbook' ); ?> <input type="date" name="date" required value="<?php echo esc_attr( $v['move']['date'] ); ?>" form="bkb-move"></label>
	<label><?php esc_html_e( 'Start', 'shootbook' ); ?> <input type="time" name="time" step="900" required value="<?php echo esc_attr( $v['move']['time'] ); ?>" form="bkb-move"></label>
	<label style="white-space:nowrap"><input type="checkbox" name="force" value="1" form="bkb-move"> <?php esc_html_e( 'even if the time is busy', 'shootbook' ); ?></label>
	<button type="submit" class="button" id="bkb-move-go" form="bkb-move"><?php esc_html_e( 'Move', 'shootbook' ); ?></button>
	<p class="description"><?php esc_html_e( 'The length stays the same.', 'shootbook' ); ?></p>
</div></details>
