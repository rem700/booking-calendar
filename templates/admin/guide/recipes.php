<?php
/**
 * The ready examples of CSS in the guide.
 *
 * @package Shootbook
 *
 * @var array{recipes: array<string, array{title: string, css: string}>} $v
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
foreach ( $v['recipes'] as $r ) :
	?>
	<h3><?php echo esc_html( $r['title'] ); ?></h3>
	<pre data-copy><code><?php echo esc_html( $r['css'] ); ?></code></pre>
	<?php
endforeach;
