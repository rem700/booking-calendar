<?php
/**
 * The client card: the card fields, the history and the ready-made replies.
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
	<p><a href="<?php echo esc_url( $v['list_url'] ); ?>"><?php esc_html_e( '← All clients', 'shootbook' ); ?></a></p>
	<h1 style="display:flex;gap:12px;align-items:center;flex-wrap:wrap"><?php echo esc_html( $v['title'] ); ?> <?php echo $v['stage_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bkb_crm_stage_badge() escapes. ?> <a class="page-title-action" href="<?php echo esc_url( $v['new_url'] ); ?>"><?php esc_html_e( 'New request from this client', 'shootbook' ); ?></a></h1>
	<p><?php echo $v['contacts_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bkb_crm_contacts_html() escapes. ?></p>
	<?php if ( '' !== $v['notice'] ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $v['notice'] ); ?></p></div>
	<?php endif; ?>
	<div class="bkb-crm-cols">
		<div class="bkb-crm-box">
			<h2><?php esc_html_e( 'Card', 'shootbook' ); ?></h2>
			<form method="post" action="<?php echo esc_url( $v['post_url'] ); ?>">
				<input type="hidden" name="action" value="bkb_crm_save">
				<input type="hidden" name="client" value="<?php echo (int) $v['id']; ?>">
				<?php wp_nonce_field( 'bkb_crm_save' ); ?>
				<p><label><?php esc_html_e( 'Name', 'shootbook' ); ?><br><input type="text" class="widefat" name="name" value="<?php echo esc_attr( $v['client']['name'] ); ?>"></label></p>
				<p><label>E-mail<br><input type="email" class="widefat" name="email" value="<?php echo esc_attr( $v['client']['email'] ); ?>"></label></p>
				<p><label>Instagram<br><input type="text" class="widefat" name="instagram" value="<?php echo esc_attr( $v['client']['instagram'] ? '@' . $v['client']['instagram'] : '' ); ?>" placeholder="@name"></label></p>
				<p><label><?php esc_html_e( 'Phone or WhatsApp', 'shootbook' ); ?><br><input type="text" class="widefat" name="phone" value="<?php echo esc_attr( $v['client']['phone'] ); ?>"></label></p>
				<p><label><?php esc_html_e( 'Language to talk in', 'shootbook' ); ?><br><input type="text" class="widefat" name="lang" value="<?php echo esc_attr( $v['client']['lang'] ); ?>" placeholder="en, ru, uk…"></label></p>
				<p><label><?php esc_html_e( 'Source', 'shootbook' ); ?><br><input type="text" class="widefat" name="source" value="<?php echo esc_attr( $v['client']['source'] ); ?>"></label></p>
				<p><label><?php esc_html_e( 'Stage', 'shootbook' ); ?><br><select name="stage" class="widefat">
					<?php foreach ( $v['stages'] as $k => $label ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $v['client']['stage'], $k ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select></label></p>
				<p><label><?php esc_html_e( 'Why it was lost', 'shootbook' ); ?><br><input type="text" class="widefat" name="lost_reason" value="<?php echo esc_attr( $v['client']['lost_reason'] ); ?>" placeholder="<?php esc_attr_e( 'too expensive, date taken, stopped answering…', 'shootbook' ); ?>" list="bkb-reasons"></label></p>
				<datalist id="bkb-reasons"><option value="<?php esc_attr_e( 'Too expensive', 'shootbook' ); ?>"><option value="<?php esc_attr_e( 'Date taken', 'shootbook' ); ?>"><option value="<?php esc_attr_e( 'Stopped answering', 'shootbook' ); ?>"><option value="<?php esc_attr_e( 'Changed their mind', 'shootbook' ); ?>"><option value="<?php esc_attr_e( 'Declined', 'shootbook' ); ?>"></datalist>
				<p><label><?php esc_html_e( 'Notes', 'shootbook' ); ?><br><textarea class="widefat" rows="6" name="notes"><?php echo esc_textarea( $v['client']['notes'] ); ?></textarea></label></p>
				<p><button class="button button-primary"><?php esc_html_e( 'Save', 'shootbook' ); ?></button></p>
			</form>
			<p><a class="bkb-del" href="<?php echo esc_url( $v['delete_url'] ); ?>" onclick="return confirm(<?php echo esc_attr( (string) wp_json_encode( __( 'Remove the client and their whole history from the CRM? This cannot be undone. The requests stay in the list of requests.', 'shootbook' ) ) ); ?>);"><?php esc_html_e( 'Remove the client from the CRM', 'shootbook' ); ?></a></p>
			<p class="description">
			<?php
			/* translators: 1: date the client first came, 2: date and time of the last contact */
			echo esc_html( sprintf( __( 'Client since %1$s, last contact %2$s.', 'shootbook' ), $v['since'], $v['last'] ) );
			?>
			</p>
		</div>
		<div class="bkb-crm-box bkb-crm-history">
			<h2><?php esc_html_e( 'History', 'shootbook' ); ?></h2>
			<form method="post" action="<?php echo esc_url( $v['post_url'] ); ?>" class="bkb-crm-add">
				<input type="hidden" name="action" value="bkb_crm_add">
				<input type="hidden" name="client" value="<?php echo (int) $v['id']; ?>">
				<?php wp_nonce_field( 'bkb_crm_add' ); ?>
				<textarea name="body" rows="3" class="widefat" placeholder="<?php esc_attr_e( 'What happened or what to do: “Wrote on Instagram, waiting for an answer”, “Remind on Thursday”…', 'shootbook' ); ?>" required></textarea>
				<p>
					<select name="type">
						<option value="note"><?php esc_html_e( 'Note', 'shootbook' ); ?></option>
						<option value="message"><?php esc_html_e( 'Message to or from the client', 'shootbook' ); ?></option>
						<option value="task"><?php esc_html_e( 'Task', 'shootbook' ); ?></option>
					</select>
					<label><?php esc_html_e( 'due', 'shootbook' ); ?> <input type="date" name="due" min="<?php echo esc_attr( $v['today'] ); ?>"></label>
					<label><input type="checkbox" name="touch" value="1" checked> <?php esc_html_e( 'this is a contact with the client', 'shootbook' ); ?></label>
					<button class="button"><?php esc_html_e( 'Add', 'shootbook' ); ?></button>
				</p>
			</form>
			<?php echo $v['history_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- what the bkb_crm_card_history hook printed. ?>
			<?php if ( ! $v['events'] ) : ?>
				<p><?php esc_html_e( 'Nothing yet.', 'shootbook' ); ?></p>
			<?php endif; ?>
			<ul class="bkb-timeline">
				<?php foreach ( $v['events'] as $e ) : ?>
					<li class="bkb-ev bkb-ev-<?php echo esc_attr( $e['type'] ); ?><?php echo ( 'task' === $e['type'] && $e['done'] ) ? ' bkb-ev-done' : ''; ?>">
						<div class="bkb-ev-head">
							<b><?php echo esc_html( $e['label'] ); ?></b>
							<span><?php echo esc_html( $e['created'] ); ?></span>
							<?php if ( '' !== $e['source'] ) : ?>
								<span>· <?php echo esc_html( $e['source'] ); ?></span>
							<?php endif; ?>
							<?php if ( 'task' === $e['type'] ) : ?>
								<span>· <?php esc_html_e( 'due', 'shootbook' ); ?> <?php echo esc_html( '' !== $e['due'] ? $e['due'] : __( 'not set', 'shootbook' ) ); ?></span>
								<?php if ( ! $e['done'] ) : ?>
									<a href="<?php echo esc_url( $e['done_url'] ); ?>"><?php esc_html_e( 'Done', 'shootbook' ); ?></a>
								<?php else : ?>
									<span>· <?php esc_html_e( 'done', 'shootbook' ); ?></span>
								<?php endif; ?>
							<?php endif; ?>
							<?php if ( '' !== $e['booking_url'] ) : ?>
								<a href="<?php echo esc_url( $e['booking_url'] ); ?>"><?php esc_html_e( 'open the request', 'shootbook' ); ?></a>
							<?php endif; ?>
						</div>
						<div class="bkb-ev-body"><?php echo nl2br( esc_html( $e['body'] ) ); ?></div>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
	<div class="bkb-crm-box">
		<h2><?php esc_html_e( 'Ready-made replies', 'shootbook' ); ?></h2>
		<?php echo $v['replies_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bkb_replies_box() escapes. ?>
	</div>
</div>
