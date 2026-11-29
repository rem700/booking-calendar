<?php
/**
 * E-mails through WordPress.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress;

use Shootbook\Core\Mail\Email;
use Shootbook\Core\Mail\Mailer;

/**
 * Sends with wp_mail(), so the site's mail plugins and the "wp_mail" filters see every e-mail.
 */
final class WordPressMailer implements Mailer {

	/**
	 * Sends the e-mail.
	 *
	 * @param Email $email The e-mail.
	 */
	public function send( Email $email ): bool {
		return (bool) wp_mail( $email->to, $email->subject, $email->body, $email->headers, $email->attachments );
	}
}
