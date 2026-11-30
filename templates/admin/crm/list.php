<?php
/**
 * The list of clients: tasks for today, stages, search and the table.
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
	<h1 style="display:flex;gap:12px;align-items:center"><?php esc_html_e( 'Clients', 'shootbook' ); ?> <a class="page-title-action" href="<?php echo esc_url( $v['new_url'] ); ?>"><?php esc_html_e( 'Add a request from Instagram or by hand', 'shootbook' ); ?></a></h1>
	<?php if ( '' !== $v['notice'] ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $v['notice'] ); ?></p></div>
	<?php endif; ?>
	<?php if ( $v['tasks'] ) : ?>
		<div class="bkb-crm-box bkb-crm-tasks">
			<h2><?php esc_html_e( 'Tasks for today', 'shootbook' ); ?></h2>
			<ul>
				<?php foreach ( $v['tasks'] as $t ) : ?>
					<li>
						<span class="<?php echo $t['late'] ? 'bkb-late' : ''; ?>"><?php echo esc_html( '' !== $t['due'] ? $t['due'] : __( 'no due date', 'shootbook' ) ); ?></span>
						<?php echo esc_html( $t['body'] ); ?>
						<?php if ( '' !== $t['client_url'] ) : ?>
							— <a href="<?php echo esc_url( $t['client_url'] ); ?>"><?php echo esc_html( $t['name'] ); ?></a>
						<?php endif; ?>
						<a class="bkb-done" href="<?php echo esc_url( $t['done_url'] ); ?>"><?php esc_html_e( 'Done', 'shootbook' ); ?></a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<ul class="subsubsub">
		<li><a href="<?php echo esc_url( $v['base'] ); ?>" class="<?php echo '' === $v['stage'] ? 'current' : ''; ?>"><?php esc_html_e( 'All', 'shootbook' ); ?> <span class="count">(<?php echo (int) $v['all']; ?>)</span></a></li>
		<?php foreach ( $v['stages'] as $k => $stage_tab ) : ?>
			<li>| <a href="<?php echo esc_url( $stage_tab['url'] ); ?>" class="<?php echo $v['stage'] === $k ? 'current' : ''; ?>"><?php echo esc_html( $stage_tab['label'] ); ?> <span class="count">(<?php echo (int) $stage_tab['count']; ?>)</span></a></li>
		<?php endforeach; ?>
	</ul>
	<form method="get" class="search-box" style="margin:6px 0 10px">
		<input type="hidden" name="post_type" value="bk_booking">
		<input type="hidden" name="page" value="bkb-clients">
		<?php if ( '' !== $v['stage'] ) : ?>
			<input type="hidden" name="stage" value="<?php echo esc_attr( $v['stage'] ); ?>">
		<?php endif; ?>
		<input type="search" name="s" value="<?php echo esc_attr( $v['search'] ); ?>" placeholder="<?php esc_attr_e( 'Name, e-mail, Instagram, phone, notes', 'shootbook' ); ?>">
		<button class="button"><?php esc_html_e( 'Search', 'shootbook' ); ?></button>
	</form>
	<br class="clear">
	<table class="wp-list-table widefat fixed striped">
		<thead><tr><th style="width:24%"><?php esc_html_e( 'Client', 'shootbook' ); ?></th><th><?php esc_html_e( 'Contacts', 'shootbook' ); ?></th><th style="width:15%"><?php esc_html_e( 'Stage', 'shootbook' ); ?></th><th style="width:15%"><?php esc_html_e( 'Source', 'shootbook' ); ?></th><th style="width:8%"><?php echo esc_html_x( 'Requests', 'number of requests', 'shootbook' ); ?></th><th style="width:13%"><?php esc_html_e( 'Last contact', 'shootbook' ); ?></th></tr></thead>
		<tbody>
		<?php if ( ! $v['rows'] ) : ?>
			<tr><td colspan="6"><?php esc_html_e( 'No clients yet. They appear by themselves when a request comes from the site.', 'shootbook' ); ?></td></tr>
		<?php endif; ?>
		<?php foreach ( $v['rows'] as $c ) : ?>
			<tr>
				<td><strong><a href="<?php echo esc_url( $c['url'] ); ?>"><?php echo esc_html( $c['title'] ); ?></a></strong></td>
				<td><?php echo $c['contacts_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bkb_crm_contacts_html() escapes. ?></td>
				<td><?php echo $c['stage_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bkb_crm_stage_badge() escapes. ?></td>
				<td><?php echo esc_html( '' !== $c['source'] ? $c['source'] : '—' ); ?></td>
				<td><?php echo (int) $c['requests']; ?></td>
				<td><?php echo esc_html( $c['last'] ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php if ( '' !== $v['pages_html'] ) : ?>
		<div class="tablenav"><div class="tablenav-pages"><?php echo $v['pages_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- paginate_links() escapes. ?></div></div>
	<?php endif; ?>
</div>
