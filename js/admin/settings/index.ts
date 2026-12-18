/*
 * The settings editor: tabs built from window.BKB_ADMIN. Every field keeps the path of its value
 * in data-p; on "Save settings" the whole settings go to the server as JSON (SettingsScreen::save()).
 */
import { __ } from '@wordpress/i18n';
import { esc } from '../../shared/html';
import { Editor } from './editor';
import { copy, fromHm } from './path';
import { general } from './tabs/general';
import { schedule } from './tabs/schedule';
import { locations, options, packages, services } from './tabs/catalog';
import { rules } from './tabs/rules';
import { fields, forms, style, texts } from './tabs/form';
import { io, replies } from './tabs/replies';
import type { AdminConfig, Day } from './types';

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
	fields,
	texts,
	replies,
	style,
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
		[ 'fields', __( 'Form fields', 'shootbook' ) ],
		[ 'texts', __( 'Texts', 'shootbook' ) ],
		[ 'replies', __( 'Reply templates', 'shootbook' ) ],
		[ 'style', __( 'Appearance', 'shootbook' ) ],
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
			required: false,
			choices: [],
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

	/* ---------- preview of the form being edited, next to Forms, Form fields and Appearance ---------- */
	const PREVIEW_TABS = [ 'forms', 'fields', 'style' ];
	const pv = document.createElement( 'div' );
	pv.className = 'bkb-preview';
	pv.hidden = true;
	pv.innerHTML =
		'<h2>' +
		esc( __( 'Preview', 'shootbook' ) ) +
		' <span class="bkb-preview-name"></span></h2><p class="description">' +
		esc(
			__(
				'Shows the changes before saving. Nothing is sent from it.',
				'shootbook'
			)
		) +
		'</p><iframe name="bkb-preview-frame" title="' +
		esc( __( 'Preview', 'shootbook' ) ) +
		'"></iframe>';
	const pvForm = document.createElement( 'form' );
	pvForm.method = 'post';
	pvForm.target = 'bkb-preview-frame';
	pvForm.hidden = true;
	pvForm.innerHTML =
		'<input type="hidden" name="bkb_preview"><input type="hidden" name="_wpnonce">';
	form.after( pv, pvForm );
	const pvFrame = pv.querySelector( 'iframe' )!;
	window.addEventListener( 'message', ( m ) => {
		if (
			m.source === pvFrame.contentWindow &&
			m.data &&
			m.data.shootbook &&
			m.data.type === 'height'
		) {
			pvFrame.style.height = Math.max( 200, m.data.h ) + 'px';
		}
	} );
	let pvTimer = 0;
	/** The admin language when the form speaks it, otherwise the first form language. */
	function previewLang(): string {
		const ls = e.langs();
		const al = String(
			e.S.admin_lang || document.documentElement.lang || ''
		)
			.slice( 0, 2 )
			.toLowerCase();
		return ls.indexOf( al ) >= 0 ? al : ls[ 0 ];
	}
	function preview(): void {
		const on = !! A.preview && PREVIEW_TABS.indexOf( tab ) >= 0;
		pv.hidden = ! on;
		if ( ! on ) {
			return;
		}
		clearTimeout( pvTimer );
		pvTimer = window.setTimeout( () => {
			e.base();
			const f = e.form < 0 ? null : ( e.S.forms || [] )[ e.form ];
			pv.querySelector( '.bkb-preview-name' )!.textContent =
				'· ' + ( f ? f.name || f.id : __( 'Main', 'shootbook' ) );
			pvForm.action =
				A.preview!.url +
				'&lang=' +
				encodeURIComponent( previewLang() ) +
				'&form=' +
				encodeURIComponent( f ? f.id : '' );
			(
				pvForm.elements.namedItem( 'bkb_preview' ) as HTMLInputElement
			 ).value = JSON.stringify( e.S );
			(
				pvForm.elements.namedItem( '_wpnonce' ) as HTMLInputElement
			 ).value = A.preview!.nonce;
			pvForm.submit();
		}, 500 );
	}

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
		preview();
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
				style: copy( e.S.style || {} ),
			} );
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
		const t = ev.target as HTMLElement;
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
		listAction( act, t );
	} );

	/** The values of the checked boxes of one list. */
	function checkedValues( attr: string, path: string ): string[] {
		return Array.from(
			root.querySelectorAll< HTMLInputElement >(
				'[' + attr + '="' + path + '"]:checked'
			),
			( x ) => x.value
		);
	}

	function onField( ev: Event ): void {
		const t = ev.target as HTMLInputElement;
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
		if ( /^texts\./.test( p ) && v === '' ) {
			const tp = p.split( '.' );
			if ( e.S.texts && e.S.texts[ tp[ 1 ] ] ) {
				delete e.S.texts[ tp[ 1 ] ][ tp[ 2 ] ];
			}
			return;
		}
		e.set( p, v );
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
