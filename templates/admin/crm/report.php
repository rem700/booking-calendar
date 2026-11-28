<?php
/**
 * The requests report: sources, stages and why requests are lost.
 *
 * @package Shootbook
 *
 * @var array<string, mixed> $v Data from Shootbook\WordPress\Admin\ClientsScreen.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap bkb-crm">
	<h1><?php esc_html_e( 'Requests report', 'shootbook' ); ?></h1>
	<ul class="subsubsub">
		<?php foreach ( $v['periods'] as $k => $p ) : ?>
			<li><a href="<?php echo esc_url( $p['url'] ); ?>" class="<?php echo $v['days'] === $k ? 'current' : ''; ?>"><?php echo esc_html( $p['label'] ); ?></a> <?php echo 0 === $k ? '' : '|'; ?></li>
		<?php endforeach; ?>
	</ul>
	<br class="clear">
	<h2><?php esc_html_e( 'Where requests come from', 'shootbook' ); ?></h2>
	<table class="wp-list-table widefat striped" style="max-width:760px">
		<thead><tr><th><?php esc_html_e( 'Source', 'shootbook' ); ?></th><th><?php echo esc_html_x( 'Requests', 'number of requests', 'shootbook' ); ?></th><th><?php echo esc_html_x( 'Clients', 'number of clients', 'shootbook' ); ?></th><th><?php echo esc_html_x( 'Confirmed', 'number of confirmed requests', 'shootbook' ); ?></th><th><?php esc_html_e( 'Share confirmed', 'shootbook' ); ?></th></tr></thead>
		<tbody>
			<?php if ( ! $v['sources'] ) : ?>
				<tr><td colspan="5"><?php esc_html_e( 'No requests in this period.', 'shootbook' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $v['sources'] as $r ) : ?>
				<tr>
					<td><?php echo esc_html( $r['src'] ); ?></td>
					<td><?php echo (int) $r['requests']; ?></td>
					<td><?php echo (int) $r['clients']; ?></td>
					<td><?php echo (int) $r['confirmed']; ?></td>
					<td><?php echo (int) $r['requests'] ? (int) round( 100 * $r['confirmed'] / $r['requests'] ) . '%' : '—'; ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<p class="description"><?php esc_html_e( 'Source is where the person first came to the site from: UTM tags in the link or the site they followed a link on. “Direct visit” means they opened the site themselves or the browser hid the source. Requests that came before tracking was on have no source.', 'shootbook' ); ?></p>
	<h2><?php esc_html_e( 'Clients by stage', 'shootbook' ); ?></h2>
	<table class="wp-list-table widefat striped" style="max-width:460px">
		<tbody>
			<?php foreach ( $v['stages'] as $row ) : ?>
				<tr><td><?php echo $row['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bkb_crm_stage_badge() escapes. ?></td><td><?php echo (int) $row['count']; ?></td></tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php if ( $v['lost'] ) : ?>
		<h2><?php esc_html_e( 'Why requests are lost', 'shootbook' ); ?></h2>
		<table class="wp-list-table widefat striped" style="max-width:460px">
			<tbody>
				<?php foreach ( $v['lost'] as $l ) : ?>
					<tr><td><?php echo esc_html( $l['r'] ); ?></td><td><?php echo (int) $l['n']; ?></td></tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
