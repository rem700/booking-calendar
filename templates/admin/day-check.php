<?php
/**
 * The "Check a day" page: why the time of a day is busy in the form.
 *
 * @package Shootbook
 *
 * @var array<string, mixed> $v Data from Shootbook\WordPress\Admin\DayCheckScreen.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap bkb-day">
	<h1><?php esc_html_e( 'Check a day', 'shootbook' ); ?></h1>
	<p><?php esc_html_e( 'Everything that makes the time of a day busy in the booking form.', 'shootbook' ); ?></p>
	<form method="get">
		<input type="hidden" name="post_type" value="bk_booking">
		<input type="hidden" name="page" value="bkb-day">
		<input type="date" name="date" value="<?php echo esc_attr( $v['date'] ); ?>">
		<button class="button"><?php esc_html_e( 'Check', 'shootbook' ); ?></button>
	</form>

	<h2><?php esc_html_e( 'Working hours', 'shootbook' ); ?></h2>
	<p>
	<?php
	if ( '' === $v['hours'] ) {
		esc_html_e( 'Closed on this day of the week.', 'shootbook' );
	} else {
		echo esc_html( $v['hours'] );
	}
	?>
	</p>
	<?php if ( $v['too_soon'] ) : ?>
		<?php /* translators: %d: number of days. */ ?>
		<p><?php echo esc_html( sprintf( _n( 'Too soon: requests are taken from %d day ahead.', 'Too soon: requests are taken from %d days ahead.', $v['lead_days'], 'shootbook' ), $v['lead_days'] ) ); ?></p>
	<?php endif; ?>
	<?php if ( $v['too_far'] ) : ?>
		<?php /* translators: %d: number of days. */ ?>
		<p><?php echo esc_html( sprintf( _n( 'Too far: requests are taken up to %d day ahead.', 'Too far: requests are taken up to %d days ahead.', $v['horizon'], 'shootbook' ), $v['horizon'] ) ); ?></p>
	<?php endif; ?>

	<h2><?php esc_html_e( 'What takes the time', 'shootbook' ); ?></h2>
	<?php if ( ! $v['rows'] ) : ?>
		<p><?php esc_html_e( 'Nothing.', 'shootbook' ); ?></p>
	<?php else : ?>
		<table class="widefat striped">
			<thead><tr><th><?php esc_html_e( 'Time', 'shootbook' ); ?></th><th><?php esc_html_e( 'What', 'shootbook' ); ?></th><th><?php esc_html_e( 'Where from', 'shootbook' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $v['rows'] as $r ) : ?>
				<tr<?php echo $r['counts'] ? '' : ' class="bkb-day-own"'; ?>>
					<td><?php echo esc_html( $r['time'] ); ?></td>
					<td>
						<?php if ( '' !== $r['link'] ) : ?>
							<a href="<?php echo esc_url( $r['link'] ); ?>"><?php echo esc_html( $r['what'] ); ?></a>
						<?php else : ?>
							<?php echo esc_html( $r['what'] ); ?>
						<?php endif; ?>
						<?php if ( ! $r['counts'] ) : ?>
							<br><span class="description"><?php esc_html_e( 'Not counted: it is already one of the requests.', 'shootbook' ); ?></span>
						<?php endif; ?>
					</td>
					<td><?php echo esc_html( $r['source'] ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>

	<h2><?php esc_html_e( 'Calendars that are read', 'shootbook' ); ?></h2>
	<ul>
		<?php if ( '' !== $v['google'] ) : ?>
			<?php /* translators: %s: calendar name. */ ?>
			<li><?php echo esc_html( sprintf( __( 'Google Calendar “%s”', 'shootbook' ), $v['google'] ) ); ?></li>
		<?php endif; ?>
		<?php foreach ( $v['addresses'] as $a ) : ?>
			<li>
				<?php /* translators: %s: the start of an iCal address. */ ?>
				<?php echo esc_html( sprintf( __( 'iCal address %s', 'shootbook' ), $a['name'] ) ); ?>
				<?php if ( $a['skipped'] ) : ?>
					— <?php esc_html_e( 'not read: the same calendar comes from Google directly', 'shootbook' ); ?>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
		<?php if ( '' === $v['google'] && ! $v['addresses'] ) : ?>
			<li><?php esc_html_e( 'None.', 'shootbook' ); ?></li>
		<?php endif; ?>
	</ul>

	<h2><?php esc_html_e( 'Free start times', 'shootbook' ); ?></h2>
	<table class="widefat striped">
		<tbody>
		<?php foreach ( $v['free'] as $len => $times ) : ?>
			<tr><th scope="row"><?php echo esc_html( $len ); ?></th><td><?php echo $times ? esc_html( implode( ', ', $times ) ) : esc_html__( 'None', 'shootbook' ); ?></td></tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
