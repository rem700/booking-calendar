/* The preview of the form being edited, below the settings: the form page in a frame (includes/preview.php). */
import { __ } from '@wordpress/i18n';
import { esc } from '../../shared/html';
import type { Editor } from './editor';
import { cssSelector } from './tabs/look';

const TABS = [ 'forms', 'structure', 'fields', 'texts', 'style', 'css' ];

interface Message {
	shootbook?: number;
	type?: string;
	h?: number;
	selectors?: string[];
}

export class Preview {
	/** Called with the selectors of the element the owner clicked. */
	onPick: ( selectors: string[] ) => void = () => {};

	private readonly box = document.createElement( 'div' );
	private readonly post = document.createElement( 'form' );
	private readonly frame: HTMLIFrameElement;
	private timer = 0;
	private picking = false;
	private done = false;

	constructor(
		private readonly e: Editor,
		after: HTMLElement
	) {
		this.box.className = 'bkb-preview';
		this.box.hidden = true;
		const tool = ( k: string, label: string, on: boolean ) =>
			'<button type="button" class="button" data-pv="' +
			k +
			'" aria-pressed="' +
			on +
			'">' +
			esc( label ) +
			'</button>';
		this.box.innerHTML =
			'<h2>' +
			esc( __( 'Preview', 'shootbook' ) ) +
			' <span class="bkb-preview-name"></span></h2><p class="description">' +
			esc(
				__(
					'Shows the changes before saving. Nothing is sent from it.',
					'shootbook'
				)
			) +
			'</p><p class="bkb-preview-tools">' +
			tool( 'wide', __( 'Wide', 'shootbook' ), true ) +
			tool( 'phone', __( 'Phone', 'shootbook' ), false ) +
			tool( 'done', __( 'After sending', 'shootbook' ), false ) +
			'</p><iframe name="bkb-preview-frame" title="' +
			esc( __( 'Preview', 'shootbook' ) ) +
			'"></iframe>';
		this.post.method = 'post';
		this.post.target = 'bkb-preview-frame';
		this.post.hidden = true;
		this.post.innerHTML =
			'<input type="hidden" name="bkb_preview"><input type="hidden" name="_wpnonce">';
		after.after( this.box, this.post );
		this.frame = this.box.querySelector( 'iframe' )!;
		this.frame.addEventListener( 'load', () => this.tell() );
		window.addEventListener( 'message', ( m ) => this.hear( m ) );
		this.box.addEventListener( 'click', ( ev ) => this.click( ev ) );
	}

	/** Shows the preview on the tabs about forms, with the settings as they are now. */
	show( tab: string ): void {
		const on = !! this.e.A.preview && TABS.indexOf( tab ) >= 0;
		this.box.hidden = ! on;
		if ( tab !== 'css' ) {
			this.picking = false;
		}
		clearTimeout( this.timer );
		if ( on ) {
			this.timer = window.setTimeout( () => this.load(), 500 );
		}
	}

	/** Turns choosing an element with a click on or off. */
	inspect( on: boolean ): void {
		this.picking = on;
		this.tell();
		if ( on ) {
			this.box.scrollIntoView( { behavior: 'smooth', block: 'nearest' } );
		}
	}

	private hear( m: MessageEvent ): void {
		const d: Message = m.data || {};
		if ( m.source !== this.frame.contentWindow || ! d.shootbook ) {
			return;
		}
		if ( d.type === 'height' ) {
			this.frame.style.height = Math.max( 200, d.h || 0 ) + 'px';
		}
		if ( d.type === 'pick' && d.selectors ) {
			const sel = cssSelector( this.e );
			this.onPick( d.selectors.map( ( x ) => ( sel + ' ' + x ).trim() ) );
		}
	}

	/** Tells the page in the frame what to show. */
	private tell(): void {
		this.frame.contentWindow?.postMessage(
			{
				shootbook: 1,
				type: 'view',
				pick: this.picking,
				done: this.done,
			},
			location.origin
		);
	}

	private click( ev: Event ): void {
		const k = ( ev.target as HTMLElement ).getAttribute( 'data-pv' );
		if ( ! k ) {
			return;
		}
		if ( k === 'done' ) {
			this.done = ! this.done;
			this.press( 'done', this.done );
			if ( this.done ) {
				this.tell();
			} else {
				this.load();
			}
			return;
		}
		this.frame.classList.toggle( 'is-phone', k === 'phone' );
		this.press( 'phone', k === 'phone' );
		this.press( 'wide', k === 'wide' );
	}

	private press( k: string, on: boolean ): void {
		this.box
			.querySelector( '[data-pv="' + k + '"]' )!
			.setAttribute( 'aria-pressed', String( on ) );
	}

	/** The admin language when the form speaks it, otherwise the first form language. */
	private lang(): string {
		const ls = this.e.langs();
		const al = String(
			this.e.S.admin_lang || document.documentElement.lang || ''
		)
			.slice( 0, 2 )
			.toLowerCase();
		return ls.indexOf( al ) >= 0 ? al : ls[ 0 ];
	}

	private load(): void {
		const e = this.e;
		e.base();
		const f = e.form < 0 ? null : ( e.S.forms || [] )[ e.form ];
		this.box.querySelector( '.bkb-preview-name' )!.textContent =
			'· ' + ( f ? f.name || f.id : __( 'Main', 'shootbook' ) );
		this.post.action =
			e.A.preview!.url +
			'&lang=' +
			encodeURIComponent( e.textLang || this.lang() ) +
			'&form=' +
			encodeURIComponent( f ? f.id : '' );
		const input = ( name: string ) =>
			this.post.elements.namedItem( name ) as HTMLInputElement;
		input( 'bkb_preview' ).value = JSON.stringify( e.S );
		input( '_wpnonce' ).value = e.A.preview!.nonce;
		this.post.submit();
	}
}
