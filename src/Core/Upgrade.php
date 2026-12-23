<?php
/**
 * Upgrades from older versions.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core;

/**
 * Runs once after the plugin is updated, then saves the new version in the bkb_version option.
 */
final class Upgrade {

	/**
	 * Sets up the upgrade.
	 *
	 * @param string $version Version of the running code.
	 */
	public function __construct( private readonly string $version ) {
	}

	/**
	 * Settings from before 2.4.0 keep working as they did: the admin stays in Russian and
	 * the IPAR source, which used to be built in, moves to the site's own sources.
	 *
	 * @param array<string, mixed> $cfg Saved settings.
	 * @return array<string, mixed>
	 */
	public static function from_before_2_4( array $cfg ): array {
		if ( ! isset( $cfg['admin_lang'] ) ) {
			$cfg['admin_lang'] = 'ru';
		}
		$cfg['crm'] = (array) ( $cfg['crm'] ?? array() );
		if ( '' === trim( (string) ( $cfg['crm']['sources'] ?? '' ) ) ) {
			$cfg['crm']['sources'] = 'IPAR';
		}
		return $cfg;
	}

	/**
	 * Brings the saved data up to the running version.
	 */
	public function run(): void {
		$was = get_option( 'bkb_version' );
		if ( $this->version === $was ) {
			return;
		}
		$cfg = get_option( 'bkb_config' );
		if ( false === $was && is_array( $cfg ) ) {
			update_option( 'bkb_config', bkb_sanitize_config( self::from_before_2_4( $cfg ) ) );
			bkb_cfg_reset();
		}
		delete_option( 'bkb_embed' ); // The list of sites of the widget for other sites, which is gone.
		update_option( 'bkb_version', $this->version );
	}
}
