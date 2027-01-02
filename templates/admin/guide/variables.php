<?php
/**
 * The colour variables of the form with their values in the neutral look.
 *
 * @package Shootbook
 *
 * @var array{palettes: array<string, array<string, string>>, names: array<string, string>, heads: array{0: string, 1: string, 2: string, 3: string}} $v
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<table>
	<thead>
		<tr>
			<?php foreach ( $v['heads'] as $h ) : ?>
				<th><?php echo esc_html( $h ); ?></th>
			<?php endforeach; ?>
		</tr>
	</thead>
	<tbody>
		<?php foreach ( $v['names'] as $k => $name ) : ?>
			<tr>
				<td><code>--bkb-<?php echo esc_html( $k ); ?></code></td>
				<td><?php echo esc_html( $name ); ?></td>
				<?php foreach ( array( 'light', 'dark' ) as $scheme ) : ?>
					<td><span class="bkb-swatch" style="background:<?php echo esc_attr( $v['palettes'][ $scheme ][ $k ] ); ?>"></span><code><?php echo esc_html( $v['palettes'][ $scheme ][ $k ] ); ?></code></td>
				<?php endforeach; ?>
			</tr>
		<?php endforeach; ?>
	</tbody>
</table>
