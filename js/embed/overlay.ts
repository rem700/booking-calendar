import { BUTTON_LABELS } from '../shared/labels';

/**
 * A button on the page; the form opens over the page and scrolls with it.
 * Returns the layer that scrolls, so the page can show the top of the form after sending.
 *
 * @param el   The block of the widget.
 * @param f    The frame with the form.
 * @param d    The attributes of the block.
 * @param lang The form language.
 * @param p    The colours taken from the page.
 */
export function overlay(
	el: HTMLElement,
	f: HTMLIFrameElement,
	d: DOMStringMap,
	lang: string,
	p: Record< string, string >
): HTMLElement {
	const b = document.createElement( 'button' );
	b.type = 'button';
	b.textContent = d.label || BUTTON_LABELS[ lang ] || BUTTON_LABELS.en;
	b.className = 'shootbook-button';
	b.style.cssText =
		'font:inherit;font-weight:700;padding:14px 28px;border:0;border-radius:2px;cursor:pointer;background:' +
		( d.ink || p.ink || '#151517' ) +
		';color:' +
		( d.paper || ( d.theme === 'inherit' ? p.paper : '' ) || '#F4F1EA' );
	el.appendChild( b );
	const wrap = document.createElement( 'div' );
	wrap.setAttribute( 'role', 'dialog' );
	wrap.setAttribute( 'aria-modal', 'true' );
	wrap.setAttribute( 'aria-label', b.textContent );
	wrap.style.cssText =
		'position:fixed;inset:0;z-index:2147483000;background:rgba(0,0,0,.55);overflow:auto;display:none;padding:48px 16px;box-sizing:border-box;-webkit-overflow-scrolling:touch';
	const panel = document.createElement( 'div' );
	panel.style.cssText = 'position:relative;max-width:1100px;margin:0 auto';
	const x = document.createElement( 'button' );
	x.type = 'button';
	x.setAttribute( 'aria-label', '×' );
	x.textContent = '×';
	x.style.cssText =
		'position:absolute;right:0;top:-44px;width:40px;height:40px;border:0;background:transparent;color:#fff;font:400 32px/1 sans-serif;cursor:pointer';
	panel.appendChild( x );
	panel.appendChild( f );
	wrap.appendChild( panel );
	let overflow = '';
	function close(): void {
		wrap.style.display = 'none';
		document.documentElement.style.overflow = overflow;
		b.focus();
	}
	b.addEventListener( 'click', () => {
		if ( ! wrap.parentNode ) {
			document.body.appendChild( wrap );
		}
		overflow = document.documentElement.style.overflow;
		document.documentElement.style.overflow = 'hidden';
		wrap.style.display = 'block';
		wrap.scrollTop = 0;
		x.focus();
	} );
	x.addEventListener( 'click', close );
	wrap.addEventListener( 'click', ( e ) => {
		if ( e.target === wrap ) {
			close();
		}
	} );
	document.addEventListener( 'keydown', ( e ) => {
		if ( e.key === 'Escape' && wrap.style.display === 'block' ) {
			close();
		}
	} );
	return wrap;
}
