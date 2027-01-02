<?php
/**
 * The guide to the booking form: the contents and the text in the admin language.
 *
 * @package Shootbook
 *
 * @var array{lang: string, settings: string, preview: string, palettes: array<string, array<string, string>>, recipes: array<string, array{title: string, css: string}>, view: Shootbook\Admin\View} $v
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$toc = array(
	'start'     => __( 'Quick start', 'shootbook' ),
	'forms'     => __( 'Forms and pages', 'shootbook' ),
	'structure' => __( 'Form structure', 'shootbook' ),
	'fields'    => __( 'Form fields', 'shootbook' ),
	'texts'     => __( 'Texts', 'shootbook' ),
	'look'      => __( 'Appearance', 'shootbook' ),
	'css'       => __( 'Own CSS: first steps', 'shootbook' ),
	'map'       => __( 'Map of the form', 'shootbook' ),
	'variables' => __( 'Variables', 'shootbook' ),
	'classes'   => __( 'Classes and states', 'shootbook' ),
	'recipes'   => __( 'Ready examples', 'shootbook' ),
	'width'     => __( 'Phones and narrow places', 'shootbook' ),
	'dark'      => __( 'Dark colours', 'shootbook' ),
	'bare'      => __( 'A look from scratch', 'shootbook' ),
	'help'      => __( 'If something does not work', 'shootbook' ),
	'dev'       => __( 'For developers', 'shootbook' ),
);
?>
<div class="wrap bkb-guide">
	<h1><?php esc_html_e( 'Guide to the booking form', 'shootbook' ); ?></h1>
	<div class="bkb-guide-cols">
		<nav aria-label="<?php esc_attr_e( 'Contents', 'shootbook' ); ?>">
			<ol>
				<?php foreach ( $toc as $k => $name ) : ?>
					<li><a href="#<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $name ); ?></a></li>
				<?php endforeach; ?>
			</ol>
		</nav>
		<main>
			<?php $v['view']->render( 'admin/guide/' . $v['lang'], $v ); ?>
		</main>
	</div>
</div>
