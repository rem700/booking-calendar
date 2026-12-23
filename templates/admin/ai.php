<?php
/**
 * The AI assistant page: the key, the model, the limits, the spending and the journal.
 *
 * @package Shootbook
 *
 * @var array<string, mixed> $v Data from Shootbook\WordPress\Admin\AiScreen.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap bkb-ai-page">
	<h1><?php esc_html_e( 'AI assistant', 'shootbook' ); ?></h1>
	<?php if ( '' !== $v['notice'] ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $v['notice'] ); ?></p></div>
	<?php endif; ?>
	<?php if ( '' !== $v['error'] ) : ?>
		<div class="notice notice-error"><p><?php echo esc_html( $v['error'] ); ?></p></div>
	<?php endif; ?>
	<p><?php esc_html_e( 'The assistant writes draft replies to clients, fills in a request from a message and suggests the next step for a client. It works through Claude by Anthropic with your own API key: you pay Anthropic for what it uses. It never sends anything by itself.', 'shootbook' ); ?></p>

	<form method="post" action="<?php echo esc_url( $v['post_url'] ); ?>">
		<input type="hidden" name="action" value="bkb_ai_save">
		<?php wp_nonce_field( 'bkb_ai_save' ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="bkb-ai-key"><?php esc_html_e( 'API key', 'shootbook' ); ?></label></th>
				<td>
					<?php if ( $v['key_in_config'] ) : ?>
						<p><?php esc_html_e( 'The key is set in wp-config.php (SHOOTBOOK_ANTHROPIC_KEY).', 'shootbook' ); ?></p>
					<?php else : ?>
						<input type="password" id="bkb-ai-key" name="key" class="regular-text" autocomplete="off" placeholder="<?php echo esc_attr( $v['has_key'] ? '…' . $v['key_end'] : 'sk-ant-…' ); ?>">
						<?php if ( $v['has_key'] ) : ?>
							<label><input type="checkbox" name="remove" value="1"> <?php esc_html_e( 'Remove the key', 'shootbook' ); ?></label>
						<?php endif; ?>
					<?php endif; ?>
					<p class="description">
						<?php if ( $v['has_key'] ) : ?>
							<?php
							/* translators: %s: last four characters of the key */
							echo esc_html( sprintf( __( 'A key ending in %s is saved, encrypted. Leave the field empty to keep it.', 'shootbook' ), $v['key_end'] ) );
							?>
							<a style="white-space:nowrap" href="<?php echo esc_url( $v['check_url'] ); ?>"><?php esc_html_e( 'Check the key', 'shootbook' ); ?></a>
						<?php else : ?>
							<?php esc_html_e( 'Create a key in Claude Console under API keys. Claude Console is a separate account from a Claude subscription: Claude Pro or Max cannot be used here.', 'shootbook' ); ?>
							<a href="https://platform.claude.com/settings/keys" target="_blank" rel="noopener">platform.claude.com</a>
						<?php endif; ?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="bkb-ai-model"><?php esc_html_e( 'Model', 'shootbook' ); ?></label></th>
				<td>
					<select id="bkb-ai-model" name="model">
						<?php foreach ( $v['models'] as $model_id => $model_name ) : ?>
							<option value="<?php echo esc_attr( $model_id ); ?>" <?php selected( $v['model'], $model_id ); ?>><?php echo esc_html( $model_name ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Opus writes best and costs most. Sonnet costs half as much. Haiku is the cheapest and fits simple work like filling in a request.', 'shootbook' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="bkb-ai-tokens"><?php esc_html_e( 'Token limit per month', 'shootbook' ); ?></label></th>
				<td>
					<input type="text" inputmode="numeric" id="bkb-ai-tokens" name="tokens" class="regular-text" value="<?php echo esc_attr( $v['tokens'] ); ?>" placeholder="<?php esc_attr_e( 'no limit', 'shootbook' ); ?>">
					<p class="description"><?php esc_html_e( 'A hard limit on input and output tokens together. Before each request the site counts its tokens and lets the answer use only what is left, so the month never goes over the limit.', 'shootbook' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="bkb-ai-limit"><?php esc_html_e( 'Cost limit per month, $', 'shootbook' ); ?></label></th>
				<td>
					<input type="text" inputmode="decimal" id="bkb-ai-limit" name="limit" class="small-text" value="<?php echo esc_attr( $v['limit'] ); ?>" placeholder="—">
					<p class="description"><?php esc_html_e( 'The site stops the assistant when its estimate of the cost reaches this sum. For a limit that Anthropic itself keeps, put the key in its own workspace in Claude Console and set a monthly spend limit there.', 'shootbook' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Client contacts', 'shootbook' ); ?></th>
				<td><label><input type="checkbox" name="mask" value="1" <?php checked( $v['mask'] ); ?>> <?php esc_html_e( 'Do not send e-mail addresses and phone numbers to Claude', 'shootbook' ); ?></label>
					<p class="description"><?php esc_html_e( 'They are replaced with marks before sending and put back into the answer on the site.', 'shootbook' ); ?></p></td>
			</tr>
		</table>
		<p><button class="button button-primary"><?php esc_html_e( 'Save', 'shootbook' ); ?></button></p>
	</form>

	<h2><?php esc_html_e( 'This month', 'shootbook' ); ?></h2>
	<p>
		<?php
		echo esc_html(
			'' !== $v['tokens_label']
				/* translators: 1: tokens used, 2: token limit */
				? sprintf( __( 'Tokens: %1$s of %2$s.', 'shootbook' ), $v['used'], $v['tokens_label'] )
				/* translators: %s: tokens used */
				: sprintf( __( 'Tokens: %s.', 'shootbook' ), $v['used'] )
		);
		echo ' ';
		echo esc_html(
			'' !== $v['limit_label']
				/* translators: 1: dollars spent, 2: cost limit */
				? sprintf( __( 'Cost: about $%1$s of $%2$s.', 'shootbook' ), $v['spent'], $v['limit_label'] )
				/* translators: %s: dollars spent */
				: sprintf( __( 'Cost: about $%s.', 'shootbook' ), $v['spent'] )
		);
		?>
	</p>
	<p class="description"><?php esc_html_e( 'Counted from the answers of Anthropic at list prices. The exact bill is in Claude Console.', 'shootbook' ); ?></p>

	<h2><?php esc_html_e( 'Journal', 'shootbook' ); ?></h2>
	<?php if ( ! $v['journal'] ) : ?>
		<p><?php esc_html_e( 'Nothing yet.', 'shootbook' ); ?></p>
	<?php else : ?>
		<table class="widefat striped">
			<thead><tr>
				<th><?php esc_html_e( 'When', 'shootbook' ); ?></th>
				<th><?php esc_html_e( 'What', 'shootbook' ); ?></th>
				<th><?php esc_html_e( 'Client', 'shootbook' ); ?></th>
				<th><?php esc_html_e( 'Model', 'shootbook' ); ?></th>
				<th style="white-space:nowrap"><?php esc_html_e( 'Tokens in / out', 'shootbook' ); ?></th>
				<th><?php esc_html_e( 'Cost', 'shootbook' ); ?></th>
				<th><?php esc_html_e( 'Result', 'shootbook' ); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $v['journal'] as $e ) : ?>
				<tr>
					<td style="white-space:nowrap"><?php echo esc_html( $e['time'] ); ?></td>
					<td><?php echo esc_html( $e['feature'] ); ?></td>
					<td style="white-space:nowrap">
					<?php
					if ( '' !== $e['client_url'] ) :
						?>
						<a href="<?php echo esc_url( $e['client_url'] ); ?>"><?php echo esc_html( $e['client'] ); ?></a><?php endif; ?></td>
					<td style="white-space:nowrap"><?php echo esc_html( $e['model'] ); ?></td>
					<td style="white-space:nowrap"><?php echo esc_html( $e['tokens'] ); ?></td>
					<td style="white-space:nowrap"><?php echo esc_html( $e['cost'] ); ?></td>
					<td><?php echo esc_html( '' !== $e['error'] ? $e['error'] : __( 'done', 'shootbook' ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
	<h2 id="bkb-mcp"><?php esc_html_e( 'Connector for the Claude app', 'shootbook' ); ?></h2>
	<p><?php esc_html_e( 'Another way: work with requests and clients right in the Claude app (claude.ai, desktop or phone) on your own Claude plan, without an API key. The site becomes a custom connector of Claude.', 'shootbook' ); ?></p>
	<?php if ( '' !== $v['mcp_problem'] ) : ?>
		<div class="notice notice-warning inline"><p><?php echo esc_html( $v['mcp_problem'] ); ?></p></div>
	<?php endif; ?>
	<form method="post" action="<?php echo esc_url( $v['post_url'] ); ?>">
		<input type="hidden" name="action" value="bkb_mcp_save">
		<?php wp_nonce_field( 'bkb_mcp_save' ); ?>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Connector', 'shootbook' ); ?></th>
				<td><label><input type="checkbox" name="on" value="1" <?php checked( $v['mcp']['on'] ); ?>> <?php esc_html_e( 'Let the Claude app connect to this site', 'shootbook' ); ?></label></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Changes', 'shootbook' ); ?></th>
				<td><label><input type="checkbox" name="writes" value="1" <?php checked( $v['mcp']['writes'] ); ?>> <?php esc_html_e( 'Claude may add notes, tasks and requests and change the stage of a client', 'shootbook' ); ?></label>
					<p class="description"><?php esc_html_e( 'Without this, Claude only reads. In the Claude app, under Customize → Connectors, you can set for each tool whether Claude asks you first or may not use it at all. Claude can never send messages to clients, delete anything or change prices and settings.', 'shootbook' ); ?></p></td>
			</tr>
			<?php if ( $v['mcp']['on'] ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Server address', 'shootbook' ); ?></th>
					<td><input type="text" readonly class="large-text code" value="<?php echo esc_attr( $v['mcp_url'] ); ?>" onclick="this.select()">
						<p class="description"><?php esc_html_e( 'In the Claude app open Customize → Connectors → Add custom connector, give it a name and paste this address. If the app asks about the OAuth client, choose "Use Claude\'s published identity". Claude then opens this site, where you sign in and press Allow.', 'shootbook' ); ?></p></td>
				</tr>
			<?php endif; ?>
		</table>
		<p><button class="button button-primary"><?php esc_html_e( 'Save', 'shootbook' ); ?></button></p>
	</form>

	<?php if ( $v['connections'] ) : ?>
		<h3><?php esc_html_e( 'Connections', 'shootbook' ); ?></h3>
		<table class="widefat striped">
			<thead><tr>
				<th><?php esc_html_e( 'App', 'shootbook' ); ?></th>
				<th><?php esc_html_e( 'Allowed by', 'shootbook' ); ?></th>
				<th><?php esc_html_e( 'Since', 'shootbook' ); ?></th>
				<th><?php esc_html_e( 'Last used', 'shootbook' ); ?></th>
				<th></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $v['connections'] as $g ) : ?>
				<tr>
					<td><?php echo esc_html( $g['client'] ); ?></td>
					<td><?php echo esc_html( $g['user'] ); ?></td>
					<td style="white-space:nowrap"><?php echo esc_html( $g['since'] ); ?></td>
					<td style="white-space:nowrap"><?php echo esc_html( $g['used'] ); ?></td>
					<td>
						<form method="post" action="<?php echo esc_url( $v['post_url'] ); ?>">
							<input type="hidden" name="action" value="bkb_mcp_revoke">
							<input type="hidden" name="grant" value="<?php echo esc_attr( $g['id'] ); ?>">
							<?php wp_nonce_field( 'bkb_mcp_revoke' ); ?>
							<button class="button-link button-link-delete"><?php esc_html_e( 'Remove', 'shootbook' ); ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
