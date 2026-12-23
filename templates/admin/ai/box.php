<?php
/**
 * The AI assistant box: a draft reply under a request, a summary and a draft in the client card,
 * or reading a message on the form of a new request. The script is js/admin/ai.ts.
 *
 * @package Shootbook
 *
 * @var array<string, mixed> $v Data from Shootbook\WordPress\Admin\AiBox.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="bkb-ai<?php echo 'reply' === $v['kind'] ? '' : ' bkb-crm-box'; ?>" data-kind="<?php echo esc_attr( $v['kind'] ); ?>" data-client="<?php echo (int) $v['client_id']; ?>" data-booking="<?php echo (int) $v['booking_id']; ?>" data-nonce="<?php echo esc_attr( $v['nonce'] ); ?>" data-send-nonce="<?php echo esc_attr( $v['send_nonce'] ); ?>" data-ajax="<?php echo esc_url( $v['ajax_url'] ); ?>">
	<?php if ( 'reply' !== $v['kind'] ) : ?>
		<h2><?php esc_html_e( 'AI assistant', 'shootbook' ); ?></h2>
	<?php endif; ?>
	<?php if ( $v['over_limit'] ) : ?>
		<p class="description">
		<?php
		printf(
			/* translators: %s: link to the AI assistant page */
			esc_html__( 'The monthly limit is reached. The assistant works again next month, or after you change the limit on the %s.', 'shootbook' ),
			'<a href="' . esc_url( $v['page_url'] ) . '">' . esc_html__( 'AI assistant page', 'shootbook' ) . '</a>'
		);
		?>
		</p>
	<?php elseif ( 'read' === $v['kind'] ) : ?>
		<p><label><?php esc_html_e( 'Paste the message or the chat, and the assistant fills in the form below. Check the fields before saving.', 'shootbook' ); ?>
			<textarea class="widefat" rows="5" data-ai-text></textarea></label></p>
		<p><button type="button" class="button button-primary" data-ai="read"><?php esc_html_e( 'Fill in the form', 'shootbook' ); ?></button> <span class="bkb-ai-status" aria-live="polite"></span></p>
		<div class="bkb-ai-out" hidden></div>
	<?php else : ?>
		<?php if ( 'card' === $v['kind'] ) : ?>
			<p><button type="button" class="button" data-ai="review"><?php esc_html_e( 'Summary and next step', 'shootbook' ); ?></button></p>
			<div class="bkb-ai-review" hidden></div>
		<?php endif; ?>
		<p class="bkb-ai-row">
			<label><?php esc_html_e( 'What to say (optional)', 'shootbook' ); ?>
				<input type="text" class="widefat" data-ai-wish placeholder="<?php esc_attr_e( 'for example: offer Saturday at 14:00, ask for a prepayment', 'shootbook' ); ?>"></label>
			<label><?php esc_html_e( 'Language', 'shootbook' ); ?>
				<select data-ai-lang>
					<?php foreach ( $v['langs'] as $l => $name ) : ?>
						<option value="<?php echo esc_attr( $l ); ?>" <?php selected( $v['client_lang'], $l ); ?>><?php echo esc_html( $name ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<button type="button" class="button button-primary" data-ai="reply"><?php esc_html_e( 'Write a reply', 'shootbook' ); ?></button>
		</p>
		<p class="bkb-ai-status" aria-live="polite"></p>
		<div class="bkb-ai-draft" hidden>
			<textarea class="widefat" rows="8" data-ai-reply></textarea>
			<p class="bkb-rep-actions">
				<button type="button" class="button button-primary" data-ai-copy><?php esc_html_e( 'Copy', 'shootbook' ); ?></button>
				<?php if ( '' !== $v['instagram'] ) : ?>
					<a class="button" target="_blank" rel="noopener" href="<?php echo esc_url( 'https://ig.me/m/' . $v['instagram'] ); ?>"><?php esc_html_e( 'Open the Instagram chat', 'shootbook' ); ?></a>
				<?php endif; ?>
				<?php if ( '' !== $v['email'] ) : ?>
					<button type="button" class="button" data-ai-send="<?php echo esc_attr( $v['email'] ); ?>"><?php esc_html_e( 'Send an e-mail from the site', 'shootbook' ); ?></button>
				<?php endif; ?>
				<span class="bkb-ai-sent"></span>
			</p>
			<div class="bkb-rep-tr" data-ai-translation hidden></div>
		</div>
		<p class="description"><?php esc_html_e( 'The assistant only writes a draft. Read it and change it before sending.', 'shootbook' ); ?></p>
	<?php endif; ?>
</div>
