<?php
/**
 * The form on a page.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Form;

use Shootbook\Core\Hooks;
use Shootbook\Form\Look;
use Shootbook\Texts\FormTexts;
use Shootbook\WordPress\Scripts;
use Shootbook\WordPress\SiteProfile;

/**
 * The HTML of the form with its script and look. The shortcodes and the block both use it.
 */
final class FormView {

	/**
	 * Sets up the service.
	 *
	 * @param Forms       $forms  The forms.
	 * @param FormTexts   $texts  Texts of the form and the e-mails.
	 * @param SiteProfile $site   Name, addresses and languages of the site.
	 * @param FormConfig  $config What the script of the form gets.
	 * @param Hooks       $hooks  The public hooks.
	 */
	public function __construct(
		private readonly Forms $forms,
		private readonly FormTexts $texts,
		private readonly SiteProfile $site,
		private readonly FormConfig $config,
		private readonly Hooks $hooks
	) {
	}

	/**
	 * The form, for the shortcodes and the block.
	 *
	 * @param mixed $atts Attributes: lang and form.
	 */
	public function render( mixed $atts ): string {
		$atts = shortcode_atts(
			array(
				'lang' => '',
				'form' => '',
			),
			$atts
		);
		$lang = $this->site->page_language( (string) $atts['lang'] );
		$form = $this->forms->find( (string) $atts['form'] )['id'];
		$t    = $this->texts->in( $lang );
		Scripts::enqueue( 'bk-booking', 'booking' );
		wp_add_inline_script( 'bk-booking', 'window.BKB=' . wp_json_encode( $this->hooks->filter( 'bkb_front_config', $this->config->for_page( $lang, $form ), $lang, $form ) ) . ';', 'before' );
		$this->hooks->action( 'bkb_enqueue', $lang );
		$st    = (array) $this->forms->find( $form )['style'];
		$theme = (string) Look::clean( $st )['theme'];
		$this->enqueue_look( $theme );
		$cls  = implode( ' ', array_merge( array( 'bkb' ), Look::classes( $st ) ) );
		$attr = 'classic' === $theme
			? ' style="' . esc_attr( $this->style_attribute( $form ) ) . '"'
			: ' data-scheme="' . esc_attr( Look::clean( $st )['scheme'] ) . '"';
		$css  = 'classic' === $theme ? '' : '<style id="bkb-look-' . esc_attr( $form ) . '">' . $this->style_css( $form ) . '</style>';
		$own  = '' !== (string) ( $st['css'] ?? '' ) ? '<style id="bkb-css-' . esc_attr( $form ) . '">' . str_replace( '<', '', (string) $st['css'] ) . '</style>' : '';
		return $css . '<div class="' . esc_attr( $cls ) . '" id="bkb" data-lang="' . esc_attr( $lang ) . '" data-form="' . esc_attr( $form ) . '"' . $attr . '><p class="bkb-loading">' . esc_html( $t['loading'] ) . '</p></div>' . $own;
	}

	/**
	 * The colours, fonts and corners of a form with the classic look as CSS variables for its style
	 * attribute. The other looks have theirs in style_css().
	 *
	 * @param mixed $form Code of the form.
	 */
	public function style_attribute( mixed $form = '' ): string {
		$s   = (array) $this->hooks->filter( 'bkb_style', (array) $this->forms->find( $form )['style'], $this->forms->find( $form )['id'] );
		$css = '--ink:' . $s['ink'] . ';--cream:' . $s['paper'] . ';--gold:' . $s['accent'] . ';';
		if ( ! empty( $s['heading_font'] ) ) {
			$css .= '--bkb-head:' . $s['heading_font'] . ';';
		}
		if ( ! empty( $s['body_font'] ) ) {
			$css .= '--bkb-body:' . $s['body_font'] . ';';
		}
		if ( is_numeric( $s['radius'] ?? '' ) ) {
			$css .= '--bkb-r:' . (int) $s['radius'] . 'px;--bkb-rb:' . (int) $s['radius'] . 'px;';
		}
		return $css;
	}

	/**
	 * The CSS variables of a form with the neutral look or without one.
	 *
	 * @param mixed $form Code of the form.
	 */
	public function style_css( mixed $form = '' ): string {
		$f = $this->forms->find( $form );
		return str_replace( '<', '', Look::css( (array) $this->hooks->filter( 'bkb_style', (array) $f['style'], $f['id'] ), $f['id'] ) );
	}

	/**
	 * Adds the stylesheets of a look. The handle of the last one is always "bk-booking".
	 *
	 * @param string $theme classic, neutral or bare.
	 */
	public function enqueue_look( string $theme ): void {
		if ( 'classic' === $theme ) {
			wp_enqueue_style( 'bk-booking', BKB_URL . 'assets/booking.css', array(), BKB_VER );
			return;
		}
		if ( 'bare' === $theme ) {
			wp_enqueue_style( 'bk-booking', BKB_URL . 'assets/booking-base.css', array(), BKB_VER );
			return;
		}
		wp_enqueue_style( 'bk-booking-base', BKB_URL . 'assets/booking-base.css', array(), BKB_VER );
		wp_enqueue_style( 'bk-booking', BKB_URL . 'assets/booking-neutral.css', array( 'bk-booking-base' ), BKB_VER );
	}
}
