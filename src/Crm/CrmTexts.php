<?php
/**
 * Texts of the client history.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Crm;

/**
 * Translated texts the history needs, and a request written out for it.
 */
interface CrmTexts {

	/**
	 * Name of a stage.
	 *
	 * @param Stage $stage The stage.
	 */
	public function stage( Stage $stage ): string;

	/**
	 * One of the fixed texts: direct_visit, declined, confirmed_event, declined_event, client_mailed.
	 *
	 * @param string $key Text key.
	 */
	public function text( string $key ): string;

	/**
	 * A request written out for the history: the summary with contacts and the client's message.
	 *
	 * @param array<string, mixed> $booking The request.
	 */
	public function request( array $booking ): string;
}
