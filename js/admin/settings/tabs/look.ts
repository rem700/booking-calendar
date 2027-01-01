/* The look of the form and its own CSS. */
import { __, sprintf } from '@wordpress/i18n';
import { esc } from '../../../shared/html';
import { contrast, fullHex } from '../contrast';
import { Editor, row } from '../editor';
import { formPicker } from './form';

/** The CSS selector of the form shown on the tab. */
export function cssSelector( e: Editor ): string {
	const f = e.form < 0 ? null : ( e.S.forms || [] )[ e.form ];
	return '.bkb[data-form="' + ( f ? f.id : 'main' ) + '"]';
}

function colorNames(): Record< string, string > {
	return {
		bg: __( 'Form background', 'shootbook' ),
		surface: __( 'Summary and free days', 'shootbook' ),
		text: __( 'Text', 'shootbook' ),
		muted: __( 'Secondary text', 'shootbook' ),
		line: __( 'Dividing lines', 'shootbook' ),
		control: __( 'Borders of buttons and fields', 'shootbook' ),
		primary: __( '“Send” button and what is chosen', 'shootbook' ),
		'on-primary': __( 'Text on that button', 'shootbook' ),
		error: __( 'Errors', 'shootbook' ),
	};
}

/** The colour of a scheme: the owner's or the one of the theme. */
function colorOf( e: Editor, scheme: string, k: string ): string {
	return (
		fullHex( e.get( e.base() + 'style.colors.' + scheme + '.' + k ) ) ||
		e.A.palettes[ scheme ][ k ]
	);
}

/** Warnings about texts that are hard to read in a scheme, or ''. */
export function contrastNotes( e: Editor, scheme: string ): string {
	const names = colorNames();
	return (
		[
			[ 'text', 'bg' ],
			[ 'text', 'surface' ],
			[ 'muted', 'bg' ],
			[ 'muted', 'surface' ],
			[ 'on-primary', 'primary' ],
			[ 'error', 'bg' ],
		] as Array< [ string, string ] >
	 )
		.map( ( [ a, b ] ): [ string, string, number ] => [
			a,
			b,
			contrast( colorOf( e, scheme, a ), colorOf( e, scheme, b ) ),
		] )
		.filter( ( x ) => x[ 2 ] < 4.5 )
		.map(
			( [ a, b, n ] ) =>
				'<p>' +
				esc(
					sprintf(
						/* translators: 1: a colour, 2: the colour behind it, 3: a number like 2.8 */
						__(
							'“%1$s” on “%2$s” is hard to read: contrast %3$s, at least 4.5 is needed.',
							'shootbook'
						),
						names[ a ],
						names[ b ],
						( Math.floor( n * 10 ) / 10 ).toFixed( 1 )
					)
				) +
				'</p>'
		)
		.join( '' );
}

function palette( e: Editor, scheme: string, title: string ): string {
	const names = colorNames();
	const path = e.base() + 'style.colors.' + scheme;
	return (
		'<div class="bkb-palette"><strong>' +
		esc( title ) +
		'</strong>' +
		Object.keys( names )
			.map( ( k ) => {
				const v = colorOf( e, scheme, k );
				const attrs =
					' data-color="' +
					path +
					'.' +
					k +
					'" data-scheme="' +
					scheme +
					'" value="' +
					v +
					'" aria-label="' +
					esc( title + ': ' + names[ k ] ) +
					'"';
				return (
					'<div class="bkb-color"><input type="color"' +
					attrs +
					'><input type="text" class="code" size="8" maxlength="7" spellcheck="false"' +
					attrs +
					'><span>' +
					esc( names[ k ] ) +
					'</span></div>'
				);
			} )
			.join( '' ) +
		'<div class="bkb-contrast" data-contrast="' +
		scheme +
		'" role="status">' +
		contrastNotes( e, scheme ) +
		'</div><button type="button" class="button-link" data-act="colors-reset" data-path="' +
		path +
		'">' +
		esc( __( 'Back to the colours of the theme', 'shootbook' ) ) +
		'</button></div>'
	);
}

/** The three colours of the classic look. */
function classicColors( e: Editor, b: string ): string {
	const color = ( path: string, label: string ) =>
		row(
			label,
			'<input type="color" data-p="' +
				path +
				'" value="' +
				esc( e.get( path ) ) +
				'"> <code>' +
				esc( e.get( path ) ) +
				'</code>'
		);
	return (
		color( b + 'style.paper', __( 'Form background', 'shootbook' ) ) +
		color(
			b + 'style.ink',
			__( 'Text and selected buttons', 'shootbook' )
		) +
		color(
			b + 'style.accent',
			__( 'Accent (the “Send” button)', 'shootbook' )
		)
	);
}

export function style( e: Editor ): string {
	const b = e.base();
	const theme = String( e.get( b + 'style.theme' ) || 'classic' );
	const themes: Array< [ string, string, string ] > = [
		[
			'neutral',
			__( 'Neutral', 'shootbook' ),
			__(
				'Calm, without decoration, light or dark. Every colour can be changed.',
				'shootbook'
			),
		],
		[
			'classic',
			__( 'Classic', 'shootbook' ),
			__(
				'The look from before version 2.12: a ticket with dotted lines and three colours.',
				'shootbook'
			),
		],
		[
			'bare',
			__( 'No styling', 'shootbook' ),
			__(
				'Only what the form needs to work. The look is made with own CSS.',
				'shootbook'
			),
		],
	];
	const neutral = theme === 'neutral';
	return (
		formPicker( e ) +
		'<table class="form-table">' +
		row(
			__( 'Theme', 'shootbook' ),
			'<div class="bkb-themes">' +
				themes
					.map(
						( [ k, name, text ] ) =>
							'<label><input type="radio" name="bkb-theme" data-p="' +
							b +
							'style.theme" data-rerender="1" value="' +
							k +
							'"' +
							( k === theme ? ' checked' : '' ) +
							'><span><strong>' +
							esc( name ) +
							'</strong><br>' +
							esc( text ) +
							'</span></label>'
					)
					.join( '' ) +
				'</div>'
		) +
		( theme === 'classic'
			? classicColors( e, b )
			: row(
					__( 'Light or dark', 'shootbook' ),
					e.radios( b + 'style.scheme', [
						[ 'light', __( 'Light', 'shootbook' ) ],
						[ 'dark', __( 'Dark', 'shootbook' ) ],
						[
							'auto',
							__( 'As on the visitor’s device', 'shootbook' ),
						],
					] )
				) +
				row(
					__( 'Colours', 'shootbook' ),
					'<div class="bkb-palettes">' +
						palette( e, 'light', __( 'Light', 'shootbook' ) ) +
						palette( e, 'dark', __( 'Dark', 'shootbook' ) ) +
						'</div>'
				) ) +
		row(
			__( 'Heading font', 'shootbook' ),
			e.text( b + 'style.heading_font' ),
			__(
				'A font already loaded on the site, for example “Unbounded, sans-serif”. Empty: same as the site.',
				'shootbook'
			)
		) +
		row(
			__( 'Text font', 'shootbook' ),
			e.text( b + 'style.body_font' ),
			__( 'Empty: same as the site.', 'shootbook' )
		) +
		( neutral
			? row(
					__( 'Text size', 'shootbook' ),
					e.num( b + 'style.size', 13, 20 ) + ' px',
					__(
						'From 13 to 20. The rest of the form grows with it. Empty: 16.',
						'shootbook'
					)
				) +
				row(
					__( 'Largest width', 'shootbook' ),
					e.num( b + 'style.width', 320, 1600, 10 ) + ' px',
					__( 'From 320 to 1600. Empty: 1100.', 'shootbook' )
				) +
				row(
					__( 'Spacing', 'shootbook' ),
					e.radios( b + 'style.density', [
						[ 'normal', __( 'Usual', 'shootbook' ) ],
						[ 'compact', __( 'Compact', 'shootbook' ) ],
						[ 'roomy', __( 'Roomy', 'shootbook' ) ],
					] )
				) +
				row(
					__( 'Frame of the form', 'shootbook' ),
					e.radios( b + 'style.frame', [
						[ 'line', __( 'Thin line', 'shootbook' ) ],
						[ 'shadow', __( 'Shadow', 'shootbook' ) ],
						[ 'none', __( 'None', 'shootbook' ) ],
					] )
				) +
				row(
					__( 'Fields', 'shootbook' ),
					e.radios( b + 'style.inputs', [
						[ 'box', __( 'With a border', 'shootbook' ) ],
						[ 'fill', __( 'Filled', 'shootbook' ) ],
						[ 'line', __( 'Only a line below', 'shootbook' ) ],
					] )
				)
			: '' ) +
		( theme === 'bare'
			? ''
			: row(
					__( 'Rounded corners', 'shootbook' ),
					e.num( b + 'style.radius', 0, 30 ) + ' px',
					neutral
						? __(
								'Buttons, days, fields and the form. 0: square. Empty: 10.',
								'shootbook'
							)
						: __(
								'Buttons, days and the summary. Empty: almost square, as now.',
								'shootbook'
							)
				) ) +
		row(
			__( 'Step numbers', 'shootbook' ),
			e.check(
				b + 'style.numbers',
				__( 'Show 01, 02, 03 next to the headings', 'shootbook' )
			)
		) +
		( theme === 'bare'
			? ''
			: row(
					__( 'Columns', 'shootbook' ),
					e.check(
						b + 'style.onecol',
						__(
							'Always one column, also on a wide screen',
							'shootbook'
						)
					)
				) ) +
		row(
			__( 'Button text', 'shootbook' ),
			e.labels( b + 'style.submit' ),
			__( 'Empty: the text from the Texts tab.', 'shootbook' )
		) +
		'</table>'
	);
}

export function css( e: Editor ): string {
	const sel = cssSelector( e );
	return (
		formPicker( e ) +
		'<p class="description">' +
		esc(
			__(
				'Own CSS changes anything the settings do not. Start every rule with the selector of the form, then it is stronger than the theme of the site:',
				'shootbook'
			)
		) +
		' <code>' +
		esc( sel ) +
		'</code></p><p class="bkb-css-tools"><button type="button" class="button" data-act="inspect" aria-pressed="false">' +
		esc( __( 'Pick an element in the preview', 'shootbook' ) ) +
		'</button> <select id="bkb-recipe" aria-label="' +
		esc( __( 'Examples', 'shootbook' ) ) +
		'"><option value="">' +
		esc( __( 'Examples…', 'shootbook' ) ) +
		'</option>' +
		e.A.recipes
			.map(
				( x, i ) =>
					'<option value="' + i + '">' + esc( x.title ) + '</option>'
			)
			.join( '' ) +
		'</select> <a href="' +
		esc( e.A.guideUrl ) +
		'#css" target="_blank">' +
		esc( __( 'Guide: all classes and variables', 'shootbook' ) ) +
		'</a></p><div class="bkb-picked" role="status" hidden></div>' +
		'<textarea class="large-text code" id="bkb-css" rows="16" data-p="' +
		e.base() +
		'style.css" spellcheck="false" placeholder="' +
		esc( sel + ' .bkb-submit { text-transform: uppercase; }' ) +
		'">' +
		esc( e.get( e.base() + 'style.css' ) ) +
		'</textarea>'
	);
}
