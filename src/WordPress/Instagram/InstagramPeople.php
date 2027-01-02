<?php
/**
 * Who wrote on Instagram.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Instagram;

/**
 * Two tables: people with their clients, and the messages already saved.
 */
final class InstagramPeople {

	public const DB_VERSION = '1';

	/**
	 * Name of a table: people or messages.
	 *
	 * @param string $name people or messages.
	 */
	public static function table( string $name ): string {
		global $wpdb;
		return $wpdb->prefix . 'bkb_ig_' . $name;
	}

	/**
	 * Makes the tables or brings them up to date.
	 */
	public static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$cs = $wpdb->get_charset_collate();
		dbDelta(
			'CREATE TABLE ' . self::table( 'people' ) . " (
				igsid varchar(40) NOT NULL,
				client_id bigint(20) unsigned NOT NULL DEFAULT 0,
				username varchar(100) NOT NULL DEFAULT '',
				last_in datetime NULL DEFAULT NULL,
				PRIMARY KEY  (igsid),
				KEY client_id (client_id)
			) $cs;"
		);
		dbDelta(
			'CREATE TABLE ' . self::table( 'messages' ) . " (
				mid varchar(190) NOT NULL,
				igsid varchar(40) NOT NULL DEFAULT '',
				event_id bigint(20) unsigned NOT NULL DEFAULT 0,
				created datetime NOT NULL,
				PRIMARY KEY  (mid)
			) $cs;"
		);
		update_option( 'bkb_ig_db', self::DB_VERSION, false );
	}

	/**
	 * A person by the Instagram id, or null.
	 *
	 * @param string $igsid Instagram id of the person.
	 * @return array<string, mixed>|null
	 */
	public function find( string $igsid ): ?array {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'people' ) . ' WHERE igsid = %s', $igsid ), ARRAY_A ); // phpcs:ignore WordPress.DB
	}

	/**
	 * The Instagram account of a client that wrote last, or null.
	 *
	 * @param int $client_id Client id.
	 * @return array<string, mixed>|null
	 */
	public function find_by_client( int $client_id ): ?array {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'people' ) . ' WHERE client_id = %d ORDER BY last_in DESC LIMIT 1', $client_id ), ARRAY_A ); // phpcs:ignore WordPress.DB
	}
}
