<?php
/**
 * Sending e-mails.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\Core\Mail;

/**
 * Sends the plugin's e-mails: on WordPress with wp_mail(), on Shootbook Server with its own SMTP.
 */
interface Mailer {

	/**
	 * Sends the e-mail. True when the mail server took it.
	 *
	 * @param Email $email The e-mail.
	 */
	public function send( Email $email ): bool;
}
