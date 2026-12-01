/*
 * The widget page in the admin: builds the code from the choices and shows a preview.
 * The HTML is templates/admin/embed.php.
 */
import { copyField } from '../shared/clipboard';
import { BUTTON_LABELS } from '../shared/labels';
import { sixDigits } from '../embed/colors';

const COLORS = [ 'ink', 'paper', 'accent' ] as const;

function $< T extends HTMLElement = HTMLInputElement >( id: string ): T {
	return document.getElementById( id ) as T;
}

function radio( name: string ): string {
	const r = document.querySelector< HTMLInputElement >(
		'input[name="' + name + '"]:checked'
	);
	return r ? r.value : '';
}

function attr( k: string, v: string ): string {
	return v
		? ' data-' +
				k +
				'="' +
				String( v ).replace(
					/[&"<>]/g,
					( c ) =>
						( {
							'&': '&amp;',
							'"': '&quot;',
							'<': '&lt;',
							'>': '&gt;',
						} )[ c ] as string
				) +
				'"'
		: '';
}

function init(): void {
	const E = window.BKB_EMBED;
	if ( ! E ) {
		return;
	}
	COLORS.forEach( ( k ) => {
		$( 'bkb-e-' + k ).value = sixDigits( E.style[ k ] );
	} );

	let timer = 0;
	function preview( code: string ): void {
		clearTimeout( timer );
		timer = window.setTimeout( () => {
			$< HTMLElement >( 'bkb-e-preview' ).innerHTML =
				code.split( '\n' )[ 0 ];
			if ( window.Shootbook ) {
				window.Shootbook.scan();
				return;
			}
			const s = document.createElement( 'script' );
			s.src = E!.script;
			document.body.appendChild( s );
		}, 300 );
	}

	function build(): void {
		const mode = radio( 'bkb-e-mode' );
		const theme = radio( 'bkb-e-theme' );
		const lang = $< HTMLSelectElement >( 'bkb-e-lang' ).value;
		const formSel = document.getElementById(
			'bkb-e-form'
		) as HTMLSelectElement | null;
		const form = formSel ? formSel.value : '';
		document.querySelector< HTMLElement >( '.bkb-e-label' )!.hidden =
			mode !== 'button';
		document.querySelector< HTMLElement >( '.bkb-e-colors' )!.hidden =
			theme !== 'own';
		document.querySelector< HTMLElement >( '.bkb-e-inherit' )!.hidden =
			theme !== 'inherit';
		if ( mode === 'button' && ! $( 'bkb-e-label' ).value ) {
			$( 'bkb-e-label' ).placeholder =
				BUTTON_LABELS[ lang || E!.lang ] || BUTTON_LABELS.en;
		}
		let a =
			attr( 'shootbook', E!.form ) +
			attr( 'form', form ) +
			attr( 'lang', lang );
		if ( theme === 'inherit' ) {
			a += attr( 'theme', 'inherit' );
		}
		if ( theme === 'own' ) {
			a +=
				attr( 'ink', $( 'bkb-e-ink' ).value ) +
				attr( 'paper', $( 'bkb-e-paper' ).value ) +
				attr( 'accent', $( 'bkb-e-accent' ).value );
		}
		const font = $( 'bkb-e-font' )
			.value.replace( /[^\w\s,'\-]/g, '' )
			.trim();
		const gf = $( 'bkb-e-gf' ).checked;
		a +=
			attr( 'font', font ) + attr( 'google-font', font && gf ? '1' : '' );
		if ( mode === 'button' ) {
			a +=
				attr( 'mode', 'button' ) +
				attr( 'label', $( 'bkb-e-label' ).value.trim() );
		}
		const code =
			'<div' +
			a +
			'></div>\n<script src="' +
			E!.script +
			'" async></' +
			'script>';
		$< HTMLTextAreaElement >( 'bkb-e-code' ).value = code;
		let u =
			E!.form +
			( form ? '&form=' + encodeURIComponent( form ) : '' ) +
			( lang ? '&lang=' + lang : '' );
		if ( theme === 'own' ) {
			COLORS.forEach( ( k ) => {
				u +=
					'&' +
					k +
					'=' +
					encodeURIComponent( $( 'bkb-e-' + k ).value );
			} );
		}
		if ( font ) {
			u += '&font=' + encodeURIComponent( font ) + ( gf ? '&gf=1' : '' );
		}
		$( 'bkb-e-url' ).value = u;
		preview( code );
	}

	document
		.querySelectorAll< HTMLInputElement >(
			'.bkb-embed-admin input, .bkb-embed-admin select'
		)
		.forEach( ( el ) => {
			if ( el.closest( 'form' ) ) {
				return;
			}
			el.addEventListener( 'input', build );
			el.addEventListener( 'change', build );
		} );
	$( 'bkb-e-copy' ).addEventListener( 'click', () => {
		copyField( $< HTMLTextAreaElement >( 'bkb-e-code' ), () => {
			document.querySelector( '.bkb-e-done' )!.textContent = E.copied;
		} );
	} );
	build();
}

init();
