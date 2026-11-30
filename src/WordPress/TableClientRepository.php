<?php
/**
 * Clients in database tables.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Crm\ClientRepository;
use Shootbook\Crm\InstagramHandle;

/**
 * Keeps clients in {prefix}bkb_clients and their history in {prefix}bkb_events.
 */
final class TableClientRepository implements ClientRepository {

	/**
	 * Version of the tables; a different saved bkb_crm_db makes install() run.
	 */
	public const DB_VERSION = '2';

	/**
	 * Full name of a table of the plugin.
	 *
	 * @param string $name clients or events.
	 */
	public static function table( string $name ): string {
		global $wpdb;
		return $wpdb->prefix . 'bkb_' . $name;
	}

	/**
	 * Creates or updates the tables.
	 */
	public static function install(): void {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$cs = $wpdb->get_charset_collate();
		dbDelta(
			'CREATE TABLE ' . self::table( 'clients' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			email varchar(190) NOT NULL DEFAULT '',
			instagram varchar(100) NOT NULL DEFAULT '',
			name varchar(190) NOT NULL DEFAULT '',
			phone varchar(100) NOT NULL DEFAULT '',
			lang varchar(10) NOT NULL DEFAULT '',
			source varchar(190) NOT NULL DEFAULT '',
			stage varchar(20) NOT NULL DEFAULT 'new',
			lost_reason varchar(190) NOT NULL DEFAULT '',
			notes longtext NOT NULL,
			created datetime NOT NULL,
			last_contact datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY email (email),
			KEY instagram (instagram),
			KEY stage (stage),
			KEY last_contact (last_contact)
		) $cs;"
		);
		dbDelta(
			'CREATE TABLE ' . self::table( 'events' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			client_id bigint(20) unsigned NOT NULL DEFAULT 0,
			booking_id bigint(20) unsigned NOT NULL DEFAULT 0,
			type varchar(20) NOT NULL DEFAULT 'note',
			body text NOT NULL,
			source varchar(190) NOT NULL DEFAULT '',
			due datetime NULL DEFAULT NULL,
			done tinyint(1) NOT NULL DEFAULT 0,
			created datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY client_id (client_id),
			KEY booking_id (booking_id),
			KEY type_created (type,created),
			KEY tasks (type,done,due)
		) $cs;"
		);
		update_option( 'bkb_crm_db', self::DB_VERSION, false );
	}

	/**
	 * A client, or null.
	 *
	 * @param int $id Client id.
	 * @return array<string, mixed>|null
	 */
	public function find( int $id ): ?array {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'clients' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
	}

	/**
	 * The first client with this e-mail address, or null.
	 *
	 * @param string $email E-mail address.
	 * @return array<string, mixed>|null
	 */
	public function find_by_email( string $email ): ?array {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'clients' ) . ' WHERE email = %s ORDER BY id LIMIT 1', strtolower( trim( $email ) ) ), ARRAY_A ); // phpcs:ignore WordPress.DB
	}

	/**
	 * The first client with this Instagram handle, or null.
	 *
	 * @param string $handle Handle, @name or a link.
	 * @return array<string, mixed>|null
	 */
	public function find_by_instagram( string $handle ): ?array {
		global $wpdb;
		$handle = InstagramHandle::normalize( $handle );
		return '' === $handle ? null : $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'clients' ) . ' WHERE instagram = %s ORDER BY id LIMIT 1', $handle ), ARRAY_A ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Adds a client.
	 *
	 * @param array<string, mixed> $row Columns.
	 */
	public function insert( array $row ): int {
		global $wpdb;
		$wpdb->insert( self::table( 'clients' ), $row ); // phpcs:ignore WordPress.DB
		return (int) $wpdb->insert_id;
	}

	/**
	 * Changes columns of a client.
	 *
	 * @param int                  $id  Client id.
	 * @param array<string, mixed> $row Columns.
	 */
	public function update( int $id, array $row ): void {
		global $wpdb;
		$wpdb->update( self::table( 'clients' ), $row, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Adds an event.
	 *
	 * @param array<string, mixed> $row Columns.
	 */
	public function add_event( array $row ): int {
		global $wpdb;
		$wpdb->insert( self::table( 'events' ), $row ); // phpcs:ignore WordPress.DB
		return (int) $wpdb->insert_id;
	}

	/**
	 * A client's history, newest first.
	 *
	 * @param int $client_id Client id.
	 * @return list<array<string, mixed>>
	 */
	public function events( int $client_id ): array {
		global $wpdb;
		return array_values( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table( 'events' ) . ' WHERE client_id = %d ORDER BY created DESC, id DESC', $client_id ), ARRAY_A ) ); // phpcs:ignore WordPress.DB
	}

	/**
	 * Marks a task as done.
	 *
	 * @param int $event_id Event id of the task.
	 */
	public function finish_task( int $event_id ): int {
		global $wpdb;
		$cid = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT client_id FROM ' . self::table( 'events' ) . ' WHERE id = %d', $event_id ) ); // phpcs:ignore WordPress.DB
		$wpdb->update( self::table( 'events' ), array( 'done' => 1 ), array( 'id' => $event_id ) ); // phpcs:ignore WordPress.DB
		return $cid;
	}

	/**
	 * Removes a client, their whole history and the links from their requests; the requests stay.
	 *
	 * @param int $id Client id.
	 */
	public function delete( int $id ): void {
		global $wpdb;
		$wpdb->delete( self::table( 'events' ), array( 'client_id' => $id ) ); // phpcs:ignore WordPress.DB
		$wpdb->delete( self::table( 'clients' ), array( 'id' => $id ) ); // phpcs:ignore WordPress.DB
		$wpdb->delete( // phpcs:ignore WordPress.DB
			$wpdb->postmeta,
			array(
				'meta_key'   => '_bkb_client', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value' => (string) $id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
	}
}
