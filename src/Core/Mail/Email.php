<?php
/**
 * An e-mail of the plugin.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core\Mail;

/**
 * Who it goes to, the subject, the text, extra headers such as Reply-To, and files.
 */
final class Email {

	/**
	 * The e-mail.
	 *
	 * @param string|list<string> $to          One address, or several.
	 * @param string              $subject     The subject.
	 * @param string              $body        The text.
	 * @param list<string>        $headers     Extra headers, such as "Reply-To: Name <a@b.c>".
	 * @param list<string>        $attachments Full paths of the files.
	 */
	public function __construct(
		public readonly string|array $to,
		public readonly string $subject,
		public readonly string $body,
		public readonly array $headers = array(),
		public readonly array $attachments = array()
	) {
	}

	/**
	 * The addresses as a list.
	 *
	 * @return list<string>
	 */
	public function recipients(): array {
		$list = is_array( $this->to ) ? $this->to : explode( ',', $this->to );
		return array_values( array_filter( array_map( 'trim', $list ), static fn ( string $a ): bool => '' !== $a ) );
	}
}
