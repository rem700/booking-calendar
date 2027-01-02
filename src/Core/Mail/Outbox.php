<?php
/**
 * Sending of e-mails.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core\Mail;

/**
 * A short way to the Mailer for the code that has the address, the subject and the text at hand.
 */
final class Outbox {

	/**
	 * Sets up the service.
	 *
	 * @param Mailer $mailer Sends the e-mails.
	 */
	public function __construct(
		private readonly Mailer $mailer
	) {
	}

	/**
	 * Sends an e-mail.
	 *
	 * @param string|list<string> $to          One address or several.
	 * @param string              $subject     Subject.
	 * @param string              $body        Text.
	 * @param list<string>        $headers     Extra headers, such as Reply-To.
	 * @param list<string>        $attachments Full paths of the files.
	 */
	public function send( string|array $to, string $subject, string $body, array $headers = array(), array $attachments = array() ): bool {
		return $this->mailer->send( new Email( $to, $subject, $body, $headers, $attachments ) );
	}
}
