<?php
/**
 * Storage of requests.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Booking;

/**
 * Keeps the requests. A request is given as the array the plugin's hooks get
 * (see bkb_get()): id, date, time, service, location, hours, pack, opts, price, name,
 * email, phone, details, slang, msg, ui, page, start, end, status and the fields of version 1.
 */
interface BookingRepository {

	/**
	 * A request as an array; the fields are empty for an unknown id.
	 *
	 * @param int $id Request id.
	 * @return array<string, mixed>
	 */
	public function get( int $id ): array;

	/**
	 * Requests that take time (waiting or confirmed) starting from a day before $from to $to,
	 * as busy intervals array( start, end, 'loc' => location ).
	 *
	 * @param int $from Start, Unix time.
	 * @param int $to   End, Unix time.
	 * @return list<array<int|string, mixed>>
	 */
	public function busy_between( int $from, int $to ): array;

	/**
	 * Saves a new request waiting for an answer.
	 *
	 * @param array<string, mixed> $data    The request's fields, saved as they are.
	 * @param int                  $start   Start, Unix time.
	 * @param int                  $end     End with preparation, Unix time.
	 * @param string               $service Service id for the title, as chosen in the form.
	 * @return int|null The new id, or null when it could not be saved.
	 */
	public function create( array $data, int $start, int $end, string $service ): ?int;

	/**
	 * Sets the status.
	 *
	 * @param int           $id     Request id.
	 * @param BookingStatus $status New status.
	 */
	public function set_status( int $id, BookingStatus $status ): void;

	/**
	 * Gives the request another time and clears its reminder; the title follows the new time.
	 *
	 * @param int    $id    Request id.
	 * @param string $date  New date, Y-m-d.
	 * @param string $time  New start, H:i.
	 * @param int    $start New start, Unix time.
	 * @param int    $end   New end, Unix time.
	 */
	public function reschedule( int $id, string $date, string $time, int $start, int $end ): void;

	/**
	 * The client the request belongs to, or 0.
	 *
	 * @param int $id Request id.
	 */
	public function client( int $id ): int;

	/**
	 * Links the request to a client.
	 *
	 * @param int $id        Request id.
	 * @param int $client_id Client id.
	 */
	public function set_client( int $id, int $client_id ): void;

	/**
	 * Where the visitor came from, as saved with the request (see VisitSource), cleaned.
	 *
	 * @param int $id Request id.
	 * @return array<string, string>
	 */
	public function source( int $id ): array;

	/**
	 * When the request was made, UTC as Y-m-d H:i:s, or null.
	 *
	 * @param int $id Request id.
	 */
	public function created( int $id ): ?string;
}
