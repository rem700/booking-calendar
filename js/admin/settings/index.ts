/*
 * The settings editor: tabs built from window.BKB_ADMIN. Every field keeps the path of its value
 * in data-p; on "Save settings" the whole settings go to the server as JSON (SettingsScreen::save()).
 */
import { __ } from '@wordpress/i18n';
import { esc } from '../../shared/html';
import { Editor } from './editor';
import { fullHex } from './contrast';
import { CssEditor } from './css-editor';
import { copy, fromHm } from './path';
import { Preview } from './preview';
import { general } from './tabs/general';
import { schedule } from './tabs/schedule';
import { locations, options, packages, services } from './tabs/catalog';
import { rules } from './tabs/rules';
import { fields, forms, texts } from './tabs/form';
import { contrastNotes, css, cssSelector, style } from './tabs/look';
import { structure } from './tabs/structure';
import { io, replies } from './tabs/replies';
import type { AdminConfig, CustomField, Day } from './types';

type Tab = ( e: Editor ) => string;

const RENDER: Record< string, Tab > = {
	general,
	schedule,
	services,
	packages,
	locations,
	options,
	rules,
	forms,
	structure,
	fields,
	texts,
	style,
	css,
	replies,
	io,
};

function tabs(): Array< [ string, string ] > {
	return [
		[ 'general', __( 'General', 'shootbook' ) ],
		[ 'schedule', __( 'Schedule', 'shootbook' ) ],
		[ 'services', __( 'Services', 'shootbook' ) ],
		[ 'packages', __( 'Packages', 'shootbook' ) ],
		[ 'locations', __( 'Locations', 'shootbook' ) ],
		[ 'options', __( 'Options', 'shootbook' ) ],
		[ 'rules', __( 'Price rules', 'shootbook' ) ],
		[ 'forms', __( 'Forms', 'shootbook' ) ],
		[ 'structure', __( 'Form structure', 'shootbook' ) ],
		[ 'fields', __( 'Form fields', 'shootbook' ) ],
		[ 'texts', __( 'Texts', 'shootbook' ) ],
		[ 'style', __( 'Appearance', 'shootbook' ) ],
		[ 'css', __( 'Own CSS', 'shootbook' ) ],
		[ 'replies', __( 'Reply templates', 'shootbook' ) ],
		[ 'io', __( 'Import and export', 'shootbook' ) ],
	];
}

/** A new item of the list at path. */
export function blank( path: string ): Record< string, unknown > {
	// The language choices of an added form sit under "forms.N.".
	if ( /(^|\.)fields\.slang\.choices$/.test( path ) ) {
		path = 'fields.slang.choices';
	}
	// The own fields of a form; the choices of a list get the default below.
	if ( /(^|\.)fields\.custom$/.test( path ) ) {
		return {
			id: '',
			type: 'text',
			label: {},
			placeholder: {},
			help: {},
			required: false,
			choices: [],
			services: [],
			locations: [],
		};
	}
	switch ( path ) {
		case 'packages':
			return { id: '', label: {}, hours: 5, price: '', locations: [] };
		case 'locations':
			return { id: '', label: {}, address: '', days: {} };
		case 'options':
			return {
				id: '',
				type: 'yesno',
				label: {},
				note: {},
				default: '0',
				locations: [],
				choices: [],
			};
		case 'price_rules':
			return {
				name: '',
				target: 'service',
				option: '',
				choice: '',
				mode: 'percent',
				value: '',
				services: [],
				locations: [],
				days: [],
				from: null,
				to: null,
				date_from: '',
				date_to: '',
				min_hours: '',
			};
		case 'fields.slang.choices':
			return { id: '', label: {}, hide: [] };
		case 'replies':
			return { id: '', title: '', text: {} };
		default:
			return { id: '', label: {} };
	}
}

/** The value of a field by its data-t: bool, num, time, list (of hours) or id; text otherwise. */
export function fieldValue(
	type: string | null,
	el: HTMLInputElement
): unknown {
	const v = el.value;
	switch ( type ) {
		case 'bool':
			return el.checked;
		case 'num':
			return v === '' ? '' : parseFloat( v );
		case 'time':
			return fromHm( v );
		case 'list':
			return v
				.split( /[,;\s]+/ )
				.map( parseFloat )
				.filter( ( x ) => x > 0 );
		case 'id':
			return v.replace( /[^\w\- .]/g, '' );
		case 'formid':
			return v.toLowerCase().replace( /[^a-z0-9_\-]/g, '' );
		default:
			return v;
	}
}

/** The part of the WordPress media library the settings use. */
type MediaLibrary = ( options: unknown ) => {
	on: ( event: string, fn: () => void ) => void;
	open: () => void;
	state: () => {
		get: ( k: string ) => {
			first: () => {
				toJSON: () => {
					url: string;
					sizes?: Record< string, { url: string } >;
				};
			};
		};
	};
};

const formSel = ( id: string ): string => '[data-form="' + id + '"]';

function start(
	A: AdminConfig,
	root: HTMLElement,
	form: HTMLFormElement
): void {
	const e = new Editor( A );
	const TABS = tabs();
	let tab = 'general';
	try {
		tab = sessionStorage.getItem( 'bkb_tab' ) || 'general';
	} catch {}

	/* ---------- preview of the form being edited, next to the tabs about forms ---------- */
	const pv = new Preview( e, form );
	let editor: CssEditor | null = null;
	const preview = (): void => pv.show( tab );
	pv.onPick = ( list ) => {
		const box = root.querySelector< HTMLElement >( '.bkb-picked' );
		if ( ! box ) {
			return;
		}
		box.hidden = false;
		box.innerHTML =
			esc( __( 'Add a rule for:', 'shootbook' ) ) +
			' ' +
			list
				.map(
					( x ) =>
						'<button type="button" class="button" data-act="rule" data-sel="' +
						esc( x ) +
						'"><code>' +
						esc( x ) +
						'</code></button>'
				)
				.join( ' ' );
	};

	function render(): void {
		root.innerHTML =
			'<nav class="nav-tab-wrapper">' +
			TABS.map(
				( t ) =>
					'<a href="#" class="nav-tab' +
					( t[ 0 ] === tab ? ' nav-tab-active' : '' ) +
					'" data-tab="' +
					t[ 0 ] +
					'">' +
					esc( t[ 1 ] ) +
					'</a>'
			).join( '' ) +
			'</nav><div class="bkb-tab">' +
			RENDER[ tab ]( e ) +
			'</div>';
		const area = document.getElementById( 'bkb-css' );
		editor = area
			? new CssEditor( area as HTMLTextAreaElement, A.editor )
			: null;
		preview();
	}

	/** Lets the owner choose a picture from the media library. */
	function choosePicture( path: string ): void {
		const media = ( window as unknown as { wp?: { media?: MediaLibrary } } )
			.wp?.media;
		if ( ! media ) {
			return;
		}
		const frame = media( {
			title: __( 'Choose a picture', 'shootbook' ),
			library: { type: 'image' },
			multiple: false,
		} );
		frame.on( 'select', () => {
			const x = frame.state().get( 'selection' ).first().toJSON();
			e.set(
				path,
				( x.sizes && ( x.sizes.large || x.sizes.full ) )?.url || x.url
			);
			render();
		} );
		frame.open();
	}

	/** Moves a name in an order up or down. */
	function moveName( t: HTMLElement ): void {
		const path = t.getAttribute( 'data-path' )!;
		const list = e.order(
			path,
			t.getAttribute( 'data-known' )!.split( ',' )
		);
		const i = list.indexOf( t.getAttribute( 'data-name' )! );
		const to = i + parseInt( t.getAttribute( 'data-d' )!, 10 );
		if ( i < 0 || to < 0 || to >= list.length ) {
			return;
		}
		list.splice( to, 0, list.splice( i, 1 )[ 0 ] );
		e.set( path, list );
		render();
	}

	/** After a code is changed: the order and the CSS of the form name the field or the form by it. */
	function codeChanged( p: string, was: string, now: string ): void {
		const field = p.match( /^(.*?)fields\.custom\.\d+\.id$/ );
		if ( field ) {
			const order = e.get( field[ 1 ] + 'fields.order' ) as
				string[] | undefined;
			if ( order && order.length ) {
				e.set(
					field[ 1 ] + 'fields.order',
					order.map( ( x ) => ( x === 'x-' + was ? 'x-' + now : x ) )
				);
			}
			e.open.add( 'x-' + now );
		}
		const f = p.match( /^(forms\.\d+\.)id$/ );
		const own = f ? e.get( f[ 1 ] + 'style.css' ) : '';
		if ( f && own ) {
			e.set(
				f[ 1 ] + 'style.css',
				String( own ).split( formSel( was ) ).join( formSel( now ) )
			);
		}
	}

	function importSettings(): void {
		const msg = document.getElementById( 'bkb-import-msg' )!;
		try {
			const c = JSON.parse(
				(
					document.getElementById(
						'bkb-import'
					) as HTMLTextAreaElement
				 ).value
			);
			const ics = e.S.ics;
			e.S = c;
			e.S.ics = ics;
			msg.textContent = __(
				'Loaded. Check the tabs and press “Save settings”.',
				'shootbook'
			);
		} catch {
			msg.textContent = __( 'This is not JSON.', 'shootbook' );
		}
	}

	/** Add, delete and move the items of a list. */
	function listAction( act: string, t: HTMLElement ): void {
		const path = t.getAttribute( 'data-path' )!;
		let list = e.get( path ) as unknown[];
		if ( ! Array.isArray( list ) ) {
			list = [];
			e.set( path, list );
		}
		if (
			act === 'del' &&
			! window.confirm( __( 'Delete?', 'shootbook' ) )
		) {
			return;
		}
		const i = parseInt( t.getAttribute( 'data-i' )!, 10 );
		if ( act === 'add' && path === 'forms' ) {
			// A new form starts as a copy of the main one.
			const ids = list.map( ( f ) => ( f as { id: string } ).id );
			let n = list.length + 2;
			while ( ids.indexOf( 'form' + n ) >= 0 ) {
				n++;
			}
			list.push( {
				id: 'form' + n,
				name: __( 'Form', 'shootbook' ) + ' ' + n,
				fields: copy( e.S.fields ),
				style: {
					...copy( e.S.style || {} ),
					css: String( ( e.S.style || {} ).css || '' )
						.split( formSel( 'main' ) )
						.join( formSel( 'form' + n ) ),
				},
				layout: e.S.layout,
				sections: copy( e.S.sections || [] ),
				rows: copy( e.S.rows || [] ),
			} );
		} else if ( act === 'add' && /(^|\.)fields\.custom$/.test( path ) ) {
			const ids = ( list as CustomField[] ).map( ( f ) => f.id );
			let n = list.length + 1;
			while ( ids.indexOf( 'field' + n ) >= 0 ) {
				n++;
			}
			list.push( { ...blank( path ), id: 'field' + n } );
			e.open.add( 'x-field' + n );
		} else if ( act === 'add' ) {
			list.push( blank( path ) );
		}
		if ( act === 'del' ) {
			list.splice( i, 1 );
		}
		if ( act === 'up' && i > 0 ) {
			list.splice( i - 1, 0, list.splice( i, 1 )[ 0 ] );
		}
		if ( act === 'down' && i < list.length - 1 ) {
			list.splice( i + 1, 0, list.splice( i, 1 )[ 0 ] );
		}
		render();
	}

	root.addEventListener( 'click', ( ev ) => {
		const el = ev.target as HTMLElement;
		const t = el.closest< HTMLElement >( '[data-act]' ) || el;
		if ( t.getAttribute( 'data-tab' ) ) {
			ev.preventDefault();
			tab = t.getAttribute( 'data-tab' )!;
			try {
				sessionStorage.setItem( 'bkb_tab', tab );
			} catch {}
			render();
			return;
		}
		if ( t.getAttribute( 'data-textlang' ) ) {
			e.textLang = t.getAttribute( 'data-textlang' );
			render();
			return;
		}
		const act = t.getAttribute( 'data-act' );
		if ( ! act ) {
			return;
		}
		if ( act === 'replies-reset' ) {
			if (
				window.confirm(
					__(
						'Replace the replies with the default ones? Your edits to the replies will be lost after saving.',
						'shootbook'
					)
				)
			) {
				e.S.replies = copy( A.replies || [] );
				render();
			}
			return;
		}
		if ( act === 'import' ) {
			importSettings();
			return;
		}
		if ( act === 'order' ) {
			moveName( t );
			return;
		}
		if ( act === 'picture' ) {
			choosePicture( t.getAttribute( 'data-path' )! );
			return;
		}
		if ( act === 'colors-reset' ) {
			e.set( t.getAttribute( 'data-path' )!, {} );
			render();
			return;
		}
		if ( act === 'inspect' ) {
			const on = t.getAttribute( 'aria-pressed' ) !== 'true';
			t.setAttribute( 'aria-pressed', String( on ) );
			t.classList.toggle( 'button-primary', on );
			pv.inspect( on );
			return;
		}
		if ( act === 'rule' ) {
			const sel = t.closest( '[data-sel]' )!.getAttribute( 'data-sel' )!;
			editor?.add( sel + ' {\n\t\n}', 2 );
			return;
		}
		listAction( act, t );
	} );

	root.addEventListener(
		'toggle',
		( ev ) => {
			const d = ev.target as HTMLDetailsElement;
			const name = d.getAttribute ? d.getAttribute( 'data-field' ) : null;
			if ( name && d.open ) {
				e.open.add( name );
			} else if ( name ) {
				e.open.delete( name );
			}
		},
		true
	);

	/** The values of the checked boxes of one list. */
	function checkedValues( attr: string, path: string ): string[] {
		return Array.from(
			root.querySelectorAll< HTMLInputElement >(
				'[' + attr + '="' + path + '"]:checked'
			),
			( x ) => x.value
		);
	}

	/** A colour of the neutral look: the square and the code next to it change together. */
	function onColor( t: HTMLInputElement ): void {
		const path = t.getAttribute( 'data-color' )!;
		const scheme = t.getAttribute( 'data-scheme' )!;
		const v = fullHex( t.value );
		if ( ! v ) {
			return; // Still being typed.
		}
		// PHP sends an empty list as [], which would lose the names of the colours in JSON.
		const list = path.slice( 0, path.lastIndexOf( '.' ) );
		const all = path.slice( 0, path.lastIndexOf( '.', list.length - 1 ) );
		[ all, list ].forEach( ( x ) => {
			if ( ! e.get( x ) || Array.isArray( e.get( x ) ) ) {
				e.set( x, {} );
			}
		} );
		e.set( path, v );
		root.querySelectorAll< HTMLInputElement >(
			'[data-color="' + path + '"]'
		).forEach( ( x ) => {
			if ( x !== t ) {
				x.value = v;
			}
		} );
		root.querySelector( '[data-contrast="' + scheme + '"]' )!.innerHTML =
			contrastNotes( e, scheme );
	}

	function onField( ev: Event ): void {
		const t = ev.target as HTMLInputElement;
		if ( t.id === 'bkb-recipe' ) {
			if ( ev.type === 'change' && t.value ) {
				const x = A.recipes[ parseInt( t.value, 10 ) ];
				editor?.add(
					'/* ' +
						x.title +
						' */\n' +
						x.css.split( '%form%' ).join( cssSelector( e ) ),
					1
				);
				t.value = '';
			}
			return;
		}
		if ( t.hasAttribute( 'data-color' ) ) {
			onColor( t );
			return;
		}
		if ( t.hasAttribute( 'data-formpick' ) ) {
			e.form = parseInt( t.value, 10 );
			render();
			return;
		}
		if ( t.hasAttribute( 'data-lang' ) ) {
			const ls = Object.keys( A.langs ).filter(
				( l ) =>
					root.querySelector< HTMLInputElement >(
						'[data-lang="' + l + '"]'
					)!.checked
			);
			e.S.languages = ls.length ? ls : [ 'en' ];
			return;
		}
		if ( t.hasAttribute( 'data-day' ) ) {
			e.set(
				t.getAttribute( 'data-day' )!,
				t.checked ? [ 10, 18 ] : null
			);
			render();
			return;
		}
		if ( t.hasAttribute( 'data-locday' ) ) {
			const parts = t.getAttribute( 'data-locday' )!.split( '.' );
			const dayKey = parts.pop()!;
			let week = e.get( parts.join( '.' ) ) as
				Record< string, Day > | undefined;
			if ( ! week || Array.isArray( week ) ) {
				week = {};
				e.set( parts.join( '.' ), week );
			}
			if ( t.value === 'gen' ) {
				delete week[ dayKey ];
			} else {
				week[ dayKey ] = t.value === 'own' ? [ 10, 18 ] : null;
			}
			render();
			return;
		}
		if ( t.hasAttribute( 'data-optloc' ) ) {
			const op = t.getAttribute( 'data-optloc' )!;
			e.set( op + '.locations', checkedValues( 'data-optloc', op ) );
			return;
		}
		if ( t.hasAttribute( 'data-ruletarget' ) ) {
			// "service", "option:light" or "option:bg:chroma".
			const rp = t.getAttribute( 'data-ruletarget' )!;
			const v = t.value.split( ':' );
			e.set( rp + '.target', v[ 0 ] === 'option' ? 'option' : 'service' );
			e.set( rp + '.option', v[ 1 ] || '' );
			e.set( rp + '.choice', v[ 2 ] || '' );
			return;
		}
		if ( t.hasAttribute( 'data-only' ) ) {
			const op = t.getAttribute( 'data-only' )!;
			e.set( op, checkedValues( 'data-only', op ) );
			return;
		}
		if ( t.hasAttribute( 'data-hide' ) ) {
			const hp = t.getAttribute( 'data-hide' )!;
			e.set( hp + '.hide', checkedValues( 'data-hide', hp ) );
			return;
		}
		const p = t.getAttribute( 'data-p' );
		if ( ! p ) {
			return;
		}
		const ty = t.getAttribute( 'data-t' );
		const v = fieldValue( ty, t );
		// An empty text is removed, so the default text of that language is used.
		const tp = p.match( /^((?:forms\.\d+\.)?texts\.\w+)\.(\w+)$/ );
		if ( tp && v === '' ) {
			const own = e.get( tp[ 1 ] ) as
				Record< string, string > | undefined;
			if ( own ) {
				delete own[ tp[ 2 ] ];
			}
			return;
		}
		const was = String( e.get( p ) ?? '' );
		e.set( p, v );
		if ( ty === 'formid' && was !== v ) {
			codeChanged( p, was, String( v ) );
		}
		if (
			t.getAttribute( 'data-rerender' ) ||
			( ev.type === 'change' &&
				( ty === 'id' || /^forms\.\d+\.id$/.test( p ) ) )
		) {
			render();
		}
	}
	root.addEventListener( 'input', onField );
	root.addEventListener( 'change', onField );
	root.addEventListener( 'input', preview );

	form.addEventListener( 'submit', () => {
		(
			document.getElementById( 'bkb-config-json' ) as HTMLInputElement
		 ).value = JSON.stringify( e.S );
	} );

	render();
}

const config = window.BKB_ADMIN;
const editorRoot = document.getElementById( 'bkb-editor' );
const settingsForm = document.getElementById(
	'bkb-settings-form'
) as HTMLFormElement | null;
if ( config && editorRoot && settingsForm ) {
	start( config, editorRoot, settingsForm );
}
