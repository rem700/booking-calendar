<?php
/**
 * Event read from a calendar.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Calendar;

/**
 * The properties of one VEVENT that matter for busy time. Times are array( Unix time, whole day ).
 *
 * @internal Used by IcsReader.
 */
final class IcsEvent {

	/**
	 * DTSTART.
	 *
	 * @var array{0: int, 1: bool}|null
	 */
	public ?array $start = null;

	/**
	 * DTEND.
	 *
	 * @var array{0: int, 1: bool}|null
	 */
	public ?array $end = null;

	/**
	 * RECURRENCE-ID: this event replaces one occurrence of a series.
	 *
	 * @var array{0: int, 1: bool}|null
	 */
	public ?array $recurrence_id = null;

	/**
	 * DURATION in seconds.
	 *
	 * @var int
	 */
	public int $duration = 0;

	/**
	 * RRULE.
	 *
	 * @var string
	 */
	public string $rrule = '';

	/**
	 * EXDATE: starts left out of a series.
	 *
	 * @var list<int>
	 */
	public array $exdate = array();

	/**
	 * UID.
	 *
	 * @var string
	 */
	public string $uid = '';

	/**
	 * STATUS in capitals.
	 *
	 * @var string
	 */
	public string $status = '';

	/**
	 * TRANSP in capitals.
	 *
	 * @var string
	 */
	public string $transp = '';
}
