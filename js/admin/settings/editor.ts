/* The settings being edited, and the small builders of the fields that change them. */
import { __ } from '@wordpress/i18n';
import { esc } from '../../shared/html';
import { getPath, setPath } from './path';
import type { AdminConfig, Settings } from './types';

export class Editor {
	/** The settings as they will be saved. Replaced as a whole by an import. */
	S: Settings;
	/** The language shown on the Texts tab. */
	textLang: string | null = null;
	/** The form shown on the Form fields and Appearance tabs: -1 is the main one, otherwise its place in "forms". */
	form = -1;

	constructor( readonly A: AdminConfig ) {
		this.S = JSON.parse( JSON.stringify( A.config ) );
	}

	get( path: string ): unknown {
		return getPath( this.S, path );
	}

	set( path: string, val: unknown ): void {
		setPath( this.S as unknown as Record< string, unknown >, path, val );
	}

	/** Where the fields and the look of the shown form are kept: "" for the main form, "forms.N." otherwise. */
	base(): string {
		const n = ( this.S.forms || [] ).length;
		if ( this.form >= n ) {
			this.form = -1;
		}
		return this.form < 0 ? '' : 'forms.' + this.form + '.';
	}

	/** The form languages; English when none is chosen. */
	langs(): string[] {
		return ( this.S.languages || [] ).length
			? ( this.S.languages as string[] )
			: [ 'en' ];
	}

	/* ---------- fields: each one keeps its path in data-p ---------- */

	text( path: string, attrs?: string ): string {
		return (
			'<input type="text" class="regular-text" data-p="' +
			path +
			'" value="' +
			esc( this.get( path ) ) +
			'"' +
			( attrs || '' ) +
			'>'
		);
	}

	area( path: string, rows?: number, ph?: string ): string {
		return (
			'<textarea class="large-text" rows="' +
			( rows || 3 ) +
			'" data-p="' +
			path +
			'"' +
			( ph ? ' placeholder="' + esc( ph ) + '"' : '' ) +
			'>' +
			esc( this.get( path ) ) +
			'</textarea>'
		);
	}

	num( path: string, min: number, max: number, step?: number ): string {
		return (
			'<input type="number" class="small-text" data-p="' +
			path +
			'" data-t="num" min="' +
			min +
			'" max="' +
			max +
			'" step="' +
			( step || 1 ) +
			'" value="' +
			esc( this.get( path ) ) +
			'">'
		);
	}

	money( path: string ): string {
		return (
			'<input type="number" class="small-text" style="width:8em" data-p="' +
			path +
			'" data-t="num" min="0" step="0.01" value="' +
			esc( this.get( path ) || '' ) +
			'" placeholder="0">' +
			( this.S.price && this.S.price.currency
				? ' ' + esc( this.S.price.currency )
				: '' )
		);
	}

	check( path: string, label: string ): string {
		return (
			'<label><input type="checkbox" data-p="' +
			path +
			'" data-t="bool"' +
			( this.get( path ) ? ' checked' : '' ) +
			'> ' +
			esc( label ) +
			'</label>'
		);
	}

	/** One field per form language. */
	labels( path: string, ph?: string ): string {
		return (
			'<div class="bkb-labels">' +
			this.langs()
				.map(
					( l ) =>
						'<label><span>' +
						l.toUpperCase() +
						'</span><input type="text" data-p="' +
						path +
						'.' +
						l +
						'" value="' +
						esc( this.get( path + '.' + l ) ) +
						'"' +
						( ph ? ' placeholder="' + esc( ph ) + '"' : '' ) +
						'></label>'
				)
				.join( '' ) +
			'</div>'
		);
	}

	idInput( path: string ): string {
		return (
			'<label class="bkb-id"><span>' +
			__( 'Code', 'shootbook' ) +
			'</span><input type="text" data-p="' +
			path +
			'" data-t="id" value="' +
			esc( this.get( path ) ) +
			'" placeholder="' +
			__( 'Latin letters, no spaces', 'shootbook' ) +
			'"></label>'
		);
	}
}

/* ---------- builders that do not read the settings ---------- */

export function row( label: string, control: string, help?: string ): string {
	return (
		'<tr><th scope="row">' +
		esc( label ) +
		'</th><td>' +
		control +
		( help ? '<p class="description">' + help + '</p>' : '' ) +
		'</td></tr>'
	);
}

/** Up, down and delete for item i of n in the list at path. */
export function listTools( path: string, i: number, n: number ): string {
	return (
		'<span class="bkb-tools">' +
		'<button type="button" class="button-link" data-act="up" data-path="' +
		path +
		'" data-i="' +
		i +
		'"' +
		( i === 0 ? ' disabled' : '' ) +
		' title="' +
		__( 'Move up', 'shootbook' ) +
		'">↑</button>' +
		'<button type="button" class="button-link" data-act="down" data-path="' +
		path +
		'" data-i="' +
		i +
		'"' +
		( i === n - 1 ? ' disabled' : '' ) +
		' title="' +
		__( 'Move down', 'shootbook' ) +
		'">↓</button>' +
		'<button type="button" class="button-link bkb-del" data-act="del" data-path="' +
		path +
		'" data-i="' +
		i +
		'">' +
		__( 'Delete', 'shootbook' ) +
		'</button></span>'
	);
}

export function addBtn( path: string, label: string ): string {
	return (
		'<p><button type="button" class="button" data-act="add" data-path="' +
		path +
		'">' +
		esc( label ) +
		'</button></p>'
	);
}

/** Checkboxes "available at" for the locations, or nothing when there are none. */
export function locationChecks(
	path: string,
	locs: string[],
	only: string[],
	title: string
): string {
	if ( ! locs.length ) {
		return '';
	}
	return (
		'<div class="bkb-sub">' +
		title +
		'</div>' +
		locs
			.map(
				( l ) =>
					'<label class="bkb-inline"><input type="checkbox" data-optloc="' +
					path +
					'" value="' +
					esc( l ) +
					'"' +
					( only.indexOf( l ) >= 0 ? ' checked' : '' ) +
					'> ' +
					esc( l ) +
					'</label>'
			)
			.join( '' ) +
		'<p class="description">' +
		__( 'Nothing checked: everywhere.', 'shootbook' ) +
		'</p>'
	);
}

export function days(): string[] {
	return [
		__( 'Mon', 'shootbook' ),
		__( 'Tue', 'shootbook' ),
		__( 'Wed', 'shootbook' ),
		__( 'Thu', 'shootbook' ),
		__( 'Fri', 'shootbook' ),
		__( 'Sat', 'shootbook' ),
		__( 'Sun', 'shootbook' ),
	];
}
