<?php
/**
 * Who the site is.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Core\Hooks;
use Shootbook\Core\Settings;
use Shootbook\WordPress\Settings\Clean;
use Shootbook\Texts\FormTexts;

/**
 * The studio's name, where the e-mails go and come from, and the languages of the page and of the team.
 */
final class SiteProfile {

	/**
	 * Sets up the service.
	 *
	 * @param Settings $settings The settings.
	 * @param Hooks    $hooks    The public hooks.
	 */
	public function __construct(
		private readonly Settings $settings,
		private readonly Hooks $hooks
	) {
	}

	/**
	 * The name from the settings, otherwise the title of the site.
	 */
	public function name(): string {
		$n = (string) $this->settings->get( 'site_name' );
		return '' !== $n ? $n : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	}

	/**
	 * All addresses that get new requests (the setting may hold several, separated by commas).
	 *
	 * @return non-empty-list<string>
	 */
	public function notify_emails(): array {
		$list = array_values( array_filter( Clean::words( (string) $this->settings->get( 'notify' ) ), static fn ( string $a ): bool => (bool) is_email( $a ) ) );
		return $list ? $list : array( (string) get_option( 'admin_email' ) );
	}

	/**
	 * The main address: the first one.
	 */
	public function notify_email(): string {
		return $this->notify_emails()[0];
	}

	/**
	 * Where clients' answers go: the sender address if set, otherwise the first notification address.
	 */
	public function reply_to(): string {
		$f = (string) $this->settings->get( 'from' );
		return is_email( $f ) ? $f : $this->notify_email();
	}

	/**
	 * Languages the form speaks on this site.
	 *
	 * @return non-empty-list<string>
	 */
	public function languages(): array {
		$l = array_values( array_intersect( (array) $this->settings->get( 'languages' ), FormTexts::languages() ) );
		return $l ? $l : array( 'en' );
	}

	/**
	 * Language for the team: the admin's own language in WP admin, otherwise the site language, if the form
	 * knows it; English otherwise. Request details for the team (screens, e-mails, calendar links) use it.
	 */
	public function admin_language(): string {
		$l = (string) $this->settings->get( 'admin_lang' );
		if ( '' !== $l ) {
			return (string) $this->hooks->filter( 'bkb_admin_lang', $l );
		}
		$l = strtolower( substr( is_admin() ? get_user_locale() : get_locale(), 0, 2 ) );
		$l = 'ua' === $l ? 'uk' : $l;
		return (string) $this->hooks->filter( 'bkb_admin_lang', in_array( $l, FormTexts::languages(), true ) ? $l : 'en' );
	}

	/**
	 * Language of the current page: shortcode attribute, Polylang, WPML or the site locale.
	 *
	 * @param string $forced A language given in the shortcode or the block.
	 */
	public function page_language( string $forced = '' ): string {
		$cands = array();
		if ( $forced ) {
			$cands[] = $forced;
		}
		if ( function_exists( 'pll_current_language' ) ) {
			$cands[] = substr( (string) pll_current_language( 'locale' ), 0, 2 );
			$cands[] = (string) pll_current_language( 'slug' );
		}
		if ( defined( 'ICL_LANGUAGE_CODE' ) ) {
			$cands[] = ICL_LANGUAGE_CODE;
		}
		$cands[] = substr( determine_locale(), 0, 2 );
		foreach ( $cands as $c ) {
			$c = strtolower( (string) $c );
			if ( 'ua' === $c ) {
				$c = 'uk';
			}
			if ( in_array( $c, $this->languages(), true ) ) {
				return $c;
			}
		}
		return $this->languages()[0];
	}

	/**
	 * The privacy page in a language: the one from the settings, otherwise the page of the site.
	 *
	 * @param string $lang Language code.
	 */
	public function privacy_url( string $lang ): string {
		$own = (string) ( ( (array) $this->settings->get( 'privacy' ) )[ $lang ] ?? '' );
		if ( '' !== $own ) {
			return $own;
		}
		$pid = (int) get_option( 'wp_page_for_privacy_policy' );
		if ( $pid && function_exists( 'pll_get_post' ) && function_exists( 'pll_current_language' ) ) {
			$tr = pll_get_post( $pid, pll_current_language( 'slug' ) );
			if ( $tr ) {
				return (string) get_permalink( $tr );
			}
		}
		return get_privacy_policy_url();
	}
}
