<?php
/**
 * The ready-made replies of a request or a client: the client's language, the texts in every
 * language with a translation into the admin language, and the ways to send them.
 *
 * @package Shootbook
 *
 * @var array<string, mixed> $v Data from Shootbook\WordPress\Admin\RepliesBox.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! $v['items'] ) :
	?>
	<p>
	<?php
	printf(
		/* translators: %s: link to the settings */
		esc_html__( 'There are no ready-made replies. Add them in the %s, tab “Ready-made replies”.', 'shootbook' ),
		'<a href="' . esc_url( $v['settings_url'] ) . '">' . esc_html__( 'settings', 'shootbook' ) . '</a>'
	);
	?>
	</p>
	<?php
	return;
endif;
?>
<div class="bkb-replies" data-lang="<?php echo esc_attr( $v['client_lang'] ); ?>" data-client="<?php echo (int) $v['client_id']; ?>" data-booking="<?php echo (int) $v['booking_id']; ?>" data-nonce="<?php echo esc_attr( $v['nonce'] ); ?>" data-ajax="<?php echo esc_url( $v['ajax_url'] ); ?>">
	<p class="bkb-rep-langs"><?php esc_html_e( 'Client language:', 'shootbook' ); ?>
		<?php foreach ( $v['langs'] as $l => $name ) : ?>
			<button type="button" class="button button-small<?php echo $l === $v['client_lang'] ? ' button-primary' : ''; ?>" data-rl="<?php echo esc_attr( $l ); ?>"><?php echo esc_html( $name ); ?></button>
		<?php endforeach; ?>
	</p>
	<?php foreach ( $v['items'] as $i => $r ) : ?>
		<details class="bkb-rep"<?php echo 0 === $i ? ' open' : ''; ?>><summary><?php echo esc_html( $r['title'] ); ?></summary>
			<?php foreach ( $r['texts'] as $l => $t ) : ?>
				<div class="bkb-rep-l" data-l="<?php echo esc_attr( $l ); ?>"<?php echo $l === $v['client_lang'] ? '' : ' hidden'; ?>>
				<?php if ( '' === $t['text'] ) : ?>
					<p class="description"><?php esc_html_e( 'There is no text for this language.', 'shootbook' ); ?></p></div>
					<?php
					continue;
				endif;
				?>
				<textarea class="widefat" rows="<?php echo (int) $t['rows']; ?>"><?php echo esc_textarea( $t['text'] ); ?></textarea>
				<p class="bkb-rep-actions"><button type="button" class="button button-primary" data-copy><?php esc_html_e( 'Copy', 'shootbook' ); ?></button>
					<?php if ( '' !== $v['instagram'] ) : ?>
						<a class="button" target="_blank" rel="noopener" href="<?php echo esc_url( 'https://ig.me/m/' . $v['instagram'] ); ?>"><?php esc_html_e( 'Open the Instagram chat', 'shootbook' ); ?></a>
					<?php endif; ?>
					<?php echo $t['actions_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- what the bkb_reply_actions hook printed. ?>
					<?php if ( '' !== $v['email'] ) : ?>
						<button type="button" class="button" data-send="<?php echo esc_attr( $v['email'] ); ?>" data-title="<?php echo esc_attr( $r['title'] ); ?>"><?php esc_html_e( 'Send an e-mail from the site', 'shootbook' ); ?></button>
						<a class="button-link" data-mail="<?php echo esc_attr( $v['email'] ); ?>" data-subj="<?php echo esc_attr( $v['site_name'] ); ?>" href="#"><?php esc_html_e( 'or open in the mail app', 'shootbook' ); ?></a>
					<?php endif; ?>
					<span class="bkb-rep-ok" hidden><?php esc_html_e( 'Copied', 'shootbook' ); ?></span><span class="bkb-rep-sent" hidden></span></p>
				<?php if ( '' !== $t['translation'] ) : ?>
					<div class="bkb-rep-tr"><b><?php esc_html_e( 'Translation:', 'shootbook' ); ?></b><br><?php echo nl2br( esc_html( $t['translation'] ) ); ?></div>
				<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</details>
	<?php endforeach; ?>
</div>
