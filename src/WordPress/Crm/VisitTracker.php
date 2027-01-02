<?php
/**
 * Where the visitor came from.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Crm;

use Shootbook\Core\Settings;
use Shootbook\Crm\VisitSource;

/**
 * A tiny script on public pages remembers the first visit that came from somewhere; the request saves it.
 */
final class VisitTracker {

	/**
	 * Sets up the service.
	 *
	 * @param Settings $settings The settings.
	 */
	public function __construct(
		private readonly Settings $settings
	) {
	}

	/**
	 * Adds the script when the settings allow it.
	 */
	public function enqueue(): void {
		if ( empty( ( (array) $this->settings->get( 'crm' ) )['source'] ) ) {
			return;
		}
		wp_register_script( 'bkb-source', false, array(), BKB_VER, true );
		wp_enqueue_script( 'bkb-source' );
		wp_add_inline_script( 'bkb-source', "(function(){try{var k='bkb_src',o=JSON.parse(localStorage.getItem(k)||'null');if(o&&Date.now()-o.t<7776e6)return;var q=new URLSearchParams(location.search),r='';try{r=document.referrer?new URL(document.referrer).hostname:''}catch(e){}if(r===location.hostname)r='';var v={s:q.get('utm_source')||'',m:q.get('utm_medium')||'',c:q.get('utm_campaign')||'',r:r,g:q.get('gclid')?1:'',f:q.get('fbclid')?1:'',l:location.pathname,t:Date.now()};if(v.s||v.r||v.g||v.f)localStorage.setItem(k,JSON.stringify(v))}catch(e){}})();" );
	}

	/**
	 * Saves the first visit with the request (filter bkb_request_data).
	 *
	 * @param array<string, mixed> $d The request.
	 * @param mixed                $p What the form sent.
	 * @return array<string, mixed>
	 */
	public static function add_to_request( array $d, mixed $p ): array {
		$p        = (array) $p;
		$d['src'] = wp_json_encode( VisitSource::clean( (string) ( $p['src'] ?? '' ), 'sanitize_text_field' ) );
		return $d;
	}
}
