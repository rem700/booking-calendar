<?php
/**
 * Ready pieces of CSS for the forms.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Form;

/**
 * The examples offered next to the CSS editor and shown in the guide.
 */
final class Recipes {

	/** Stands for the selector of the form in the CSS of an example. */
	public const FORM = '%form%';

	/**
	 * All the examples: the title and the CSS with FORM in place of the form's selector.
	 *
	 * @return array<string, array{title: string, css: string}>
	 */
	public static function all(): array {
		return array(
			'colour'    => array(
				'title' => __( 'Own colour of the buttons and the chosen day', 'shootbook' ),
				'css'   => "%form% {\n\t--bkb-primary: #8a4b2a;\n\t--bkb-on-primary: #ffffff;\n}",
			),
			'pills'     => array(
				'title' => __( 'Round buttons, like pills', 'shootbook' ),
				'css'   => "%form% .bkb-seg button:not(.bkb-card),\n%form% .bkb-time,\n%form% .bkb-submit,\n%form% .bkb-stepnav button {\n\tborder-radius: 999px;\n}",
			),
			'caps'      => array(
				'title' => __( '“Send” button in capital letters', 'shootbook' ),
				'css'   => "%form% .bkb-submit {\n\ttext-transform: uppercase;\n\tletter-spacing: 0.08em;\n}",
			),
			'gradient'  => array(
				'title' => __( '“Send” button with a gradient', 'shootbook' ),
				'css'   => "%form% .bkb-submit {\n\tcolor: #ffffff;\n\tbackground: linear-gradient(90deg, #6b3fa0, #c2447a);\n\tborder-color: transparent;\n}",
			),
			'headings'  => array(
				'title' => __( 'Large headings of the steps', 'shootbook' ),
				'css'   => "%form% .bkb-h {\n\tfont-size: 1.7em;\n\tfont-weight: 400;\n}",
			),
			'circles'   => array(
				'title' => __( 'Step numbers in circles', 'shootbook' ),
				'css'   => "%form% .bkb-n {\n\tdisplay: inline-flex;\n\talign-items: center;\n\tjustify-content: center;\n\twidth: 2.4em;\n\theight: 2.4em;\n\tcolor: var(--bkb-on-primary);\n\tbackground: var(--bkb-primary);\n\tborder-radius: 50%;\n}",
			),
			'calendar'  => array(
				'title' => __( 'Calendar with lines instead of filled days', 'shootbook' ),
				'css'   => "%form% button.bkb-day:not([aria-pressed=\"true\"]) {\n\tbackground: transparent;\n\tborder-color: var(--bkb-line);\n}\n%form% .bkb-day.is-off {\n\ttext-decoration: line-through;\n}",
			),
			'cards'     => array(
				'title' => __( 'Cards one under another, picture on the left', 'shootbook' ),
				'css'   => "%form% .bkb-cards {\n\tgrid-template-columns: 1fr;\n}\n%form% .bkb-cards .bkb-card {\n\tflex-direction: row;\n}\n%form% .bkb-card-img {\n\twidth: 40%;\n\tmax-width: 220px;\n\taspect-ratio: 4 / 3;\n}",
			),
			'summary'   => array(
				'title' => __( 'Summary in the colour of the buttons', 'shootbook' ),
				'css'   => "%form% .bkb-stub {\n\tcolor: var(--bkb-on-primary);\n\tbackground: var(--bkb-primary);\n}\n%form% .bkb-stub :is(.bkb-lbl, .bkb-recap-when, .bkb-recap-opts) {\n\tcolor: inherit;\n\topacity: 0.8;\n}\n%form% .bkb-submit {\n\tcolor: var(--bkb-primary);\n\tbackground: var(--bkb-on-primary);\n}",
			),
			'seamless'  => array(
				'title' => __( 'Form without its own background, straight on the page', 'shootbook' ),
				'css'   => "%form% .bkb-form,\n%form% .bkb-ok {\n\tpadding: 0;\n\tbackground: transparent;\n\tborder: 0;\n\tbox-shadow: none;\n}",
			),
			'hide'      => array(
				'title' => __( 'Hide the notes about the time zone and below the button', 'shootbook' ),
				'css'   => "%form% .bkb-tz,\n%form% .bkb-note {\n\tdisplay: none;\n}",
			),
			'one-field' => array(
				'title' => __( 'Change one field only, here the e-mail', 'shootbook' ),
				'css'   => "%form% [data-f=\"email\"] .bkb-input {\n\tborder-width: 2px;\n}",
			),
			'phone'     => array(
				'title' => __( 'Rules only for a narrow form, as on a phone', 'shootbook' ),
				'css'   => "@container bkb (max-width: 559px) {\n\t%form% .bkb-h {\n\t\tfont-size: 1.1em;\n\t}\n\t%form% .bkb-submit {\n\t\tfont-size: 1.1em;\n\t}\n}",
			),
			'dark-site' => array(
				'title' => __( 'Dark colours when the site has the “dark” class on the page', 'shootbook' ),
				'css'   => ".dark %form% {\n\tcolor-scheme: dark;\n\t--bkb-bg: #17181b;\n\t--bkb-surface: #222428;\n\t--bkb-text: #f2f2f3;\n\t--bkb-muted: #a9adb5;\n\t--bkb-line: #35383d;\n\t--bkb-control: #7a7f88;\n\t--bkb-primary: #f2f2f3;\n\t--bkb-on-primary: #17181b;\n\t--bkb-error: #ff8a80;\n}",
			),
		);
	}

	/**
	 * The CSS of an example for a form.
	 *
	 * @param string $css  The CSS with FORM.
	 * @param string $form The code of the form.
	 */
	public static function for_form( string $css, string $form = 'main' ): string {
		return str_replace( self::FORM, '.bkb[data-form="' . $form . '"]', $css );
	}
}
