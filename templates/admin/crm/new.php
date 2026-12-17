<?php
/**
 * A request added by hand: from Instagram, by phone or in person.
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
	<p><a href="<?php echo esc_url( $v['back_url'] ); ?>">← <?php echo esc_html( $v['client'] ? __( 'Client card', 'shootbook' ) : __( 'All clients', 'shootbook' ) ); ?></a></p>
	<h1><?php echo esc_html( $v['client'] ? __( 'New request:', 'shootbook' ) . ' ' . $v['client']['name'] : __( 'New request by hand', 'shootbook' ) ); ?></h1>
	<?php if ( 'contact' === $v['error'] ) : ?>
		<div class="notice notice-error"><p><?php esc_html_e( 'Enter a name and at least one contact: Instagram, e-mail or phone.', 'shootbook' ); ?></p></div>
	<?php elseif ( 'date' === $v['error'] ) : ?>
		<div class="notice notice-error"><p><?php esc_html_e( 'Could not read the date or time.', 'shootbook' ); ?></p></div>
	<?php endif; ?>
	<p class="description"><?php esc_html_e( 'For requests that did not come through the site: from Instagram, by phone, in person. If the client is already known (same Instagram or e-mail), the request goes to their card. No e-mails are sent to the client.', 'shootbook' ); ?></p>
	<?php echo $v['above_html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- what the bkb_crm_new_form hook printed. ?>
	<form method="post" action="<?php echo esc_url( $v['post_url'] ); ?>" class="bkb-crm-box bkb-crm-new">
		<input type="hidden" name="action" value="bkb_crm_new">
		<input type="hidden" name="client" value="<?php echo (int) $v['client_id']; ?>">
		<?php wp_nonce_field( 'bkb_crm_new' ); ?>
		<h2><?php esc_html_e( 'Client', 'shootbook' ); ?></h2>
		<div class="bkb-grid">
			<label><?php esc_html_e( 'Name', 'shootbook' ); ?> *<input type="text" name="name" required value="<?php echo esc_attr( $v['client'] ? $v['client']['name'] : '' ); ?>"></label>
			<label>Instagram<input type="text" name="instagram" placeholder="<?php esc_attr_e( '@name or a link to the profile', 'shootbook' ); ?>" value="<?php echo esc_attr( $v['client'] && $v['client']['instagram'] ? '@' . $v['client']['instagram'] : '' ); ?>"></label>
			<label>E-mail<input type="email" name="email" value="<?php echo esc_attr( $v['client'] ? $v['client']['email'] : '' ); ?>"></label>
			<label><?php esc_html_e( 'Phone or WhatsApp', 'shootbook' ); ?><input type="text" name="phone" value="<?php echo esc_attr( $v['client'] ? $v['client']['phone'] : '' ); ?>"></label>
			<label><?php esc_html_e( 'Where they came from', 'shootbook' ); ?>
				<select name="source">
					<?php foreach ( $v['sources'] as $src ) : ?>
						<option <?php selected( $v['client'] ? $v['client']['source'] : 'Instagram', $src ); ?>><?php echo esc_html( $src ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label><?php esc_html_e( 'Language to talk in', 'shootbook' ); ?>
				<select name="lang">
					<option value="">—</option>
					<?php foreach ( $v['langs'] as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $v['client'] ? $v['client']['lang'] : '', $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		</div>
		<h2><?php esc_html_e( 'What they want', 'shootbook' ); ?></h2>
		<div class="bkb-grid">
			<?php if ( $v['services'] ) : ?>
				<label><?php esc_html_e( 'Service', 'shootbook' ); ?>
					<select name="service">
						<option value=""><?php esc_html_e( 'not decided', 'shootbook' ); ?></option>
						<?php foreach ( $v['services'] as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			<?php endif; ?>
			<?php if ( $v['locations'] ) : ?>
				<label><?php esc_html_e( 'Location', 'shootbook' ); ?>
					<select name="location">
						<?php foreach ( $v['locations'] as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			<?php endif; ?>
			<label><?php esc_html_e( 'Date', 'shootbook' ); ?><input type="date" name="date"></label>
			<label><?php esc_html_e( 'Start', 'shootbook' ); ?><input type="time" name="time" step="900"></label>
			<label><?php esc_html_e( 'Duration', 'shootbook' ); ?>
				<select name="hours">
					<?php foreach ( $v['hours'] as $h ) : ?>
						<option value="<?php echo esc_attr( $h ); ?>" <?php selected( (string) $v['default_hours'], (string) $h ); ?>><?php echo esc_html( sprintf( /* translators: %s: number of hours */ __( '%s h', 'shootbook' ), $h ) ); ?></option>
					<?php endforeach; ?>
					<?php foreach ( $v['packages'] as $pk ) : ?>
						<option value="p:<?php echo esc_attr( $pk['id'] ); ?>"><?php echo esc_html( $pk['label'] . ', ' . sprintf( /* translators: %s: number of hours */ __( '%s h', 'shootbook' ), $pk['hours'] ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label><?php esc_html_e( 'Price', 'shootbook' ); ?><input type="text" name="price" placeholder="<?php esc_attr_e( 'for example 630 €', 'shootbook' ); ?>"></label>
		</div>
		<p><label><input type="checkbox" name="block" value="1" checked> <?php esc_html_e( 'If a date and time are given, hold this time in the calendar on the site', 'shootbook' ); ?></label></p>
		<p><label><?php esc_html_e( 'What the client wrote or what you agreed', 'shootbook' ); ?><textarea name="msg" rows="5" class="widefat" placeholder="<?php esc_attr_e( 'You can simply paste the Instagram chat', 'shootbook' ); ?>"></textarea></label></p>
		<div class="bkb-grid">
			<label><?php esc_html_e( 'Stage', 'shootbook' ); ?>
				<select name="stage">
					<?php foreach ( $v['stages'] as $k => $label ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>" <?php selected( 'new', $k ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label><?php esc_html_e( 'Task for later', 'shootbook' ); ?><input type="text" name="task" placeholder="<?php esc_attr_e( 'for example: answer when they name the date', 'shootbook' ); ?>"></label>
			<label><?php esc_html_e( 'Task due', 'shootbook' ); ?><input type="date" name="task_due"></label>
		</div>
		<p><button class="button button-primary button-large"><?php esc_html_e( 'Save the request', 'shootbook' ); ?></button></p>
	</form>
</div>
