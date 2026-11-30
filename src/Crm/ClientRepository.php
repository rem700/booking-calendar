<?php
/**
 * Storage of clients.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Crm;

/**
 * Clients (one row per e-mail or Instagram account) and their history of events.
 * Rows are the arrays of the bkb_clients and bkb_events tables; times are UTC, Y-m-d H:i:s.
 */
interface ClientRepository {

	/**
	 * A client, or null.
	 *
	 * @param int $id Client id.
	 * @return array<string, mixed>|null
	 */
	public function find( int $id ): ?array;

	/**
	 * The first client with this e-mail address, or null.
	 *
	 * @param string $email E-mail address.
	 * @return array<string, mixed>|null
	 */
	public function find_by_email( string $email ): ?array;

	/**
	 * The first client with this Instagram handle, or null.
	 *
	 * @param string $handle Bare handle.
	 * @return array<string, mixed>|null
	 */
	public function find_by_instagram( string $handle ): ?array;

	/**
	 * Adds a client.
	 *
	 * @param array<string, mixed> $row Columns.
	 * @return int The new id, or 0.
	 */
	public function insert( array $row ): int;

	/**
	 * Changes columns of a client.
	 *
	 * @param int                  $id  Client id.
	 * @param array<string, mixed> $row Columns to change.
	 */
	public function update( int $id, array $row ): void;

	/**
	 * Adds an event to a client's history.
	 *
	 * @param array<string, mixed> $row Columns: client_id, booking_id, type, body, source, created, due, done.
	 * @return int The new event id.
	 */
	public function add_event( array $row ): int;

	/**
	 * A client's history, newest first.
	 *
	 * @param int $client_id Client id.
	 * @return list<array<string, mixed>>
	 */
	public function events( int $client_id ): array;

	/**
	 * Marks a task as done.
	 *
	 * @param int $event_id Event id of the task.
	 * @return int The client of the task, or 0.
	 */
	public function finish_task( int $event_id ): int;

	/**
	 * Removes a client, their whole history and the links from their requests.
	 *
	 * @param int $id Client id.
	 */
	public function delete( int $id ): void;
}
