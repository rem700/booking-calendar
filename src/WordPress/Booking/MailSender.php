<?php
/**
 * Who the e-mails of the site come from.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Booking;

use PHPMailer\PHPMailer\PHPMailer;
use Shootbook\Core\Settings;
use Shootbook\WordPress\SiteProfile;

/**
 * Site e-mails go out from the sender address in the settings instead of wordpress@…
 */
final class MailSender {

	/**
	 * Sets up the service.
	 *
	 * @param Settings    $settings The settings.
	 * @param SiteProfile $site     Name, addresses and languages of the site.
	 */
	public function __construct(
		private readonly Settings $settings,
		private readonly SiteProfile $site
	) {
	}

	/**
	 * The address, for the wp_mail_from filter.
	 *
	 * @param mixed $from The address WordPress chose.
	 */
	public function address( mixed $from ): mixed {
		$f = (string) $this->settings->get( 'from' );
		return ( is_email( $f ) && 0 === strpos( (string) $from, 'wordpress@' ) ) ? $f : $from;
	}

	/**
	 * The name, for the wp_mail_from_name filter.
	 *
	 * @param mixed $name The name WordPress chose.
	 */
	public function name( mixed $name ): mixed {
		return 'WordPress' === $name ? $this->site->name() : $name;
	}

	/**
	 * Bounces and SPF checks use the same domain as the sender.
	 *
	 * @param PHPMailer $m The mailer.
	 */
	public function bounces( object $m ): void {
		$f = (string) $this->settings->get( 'from' );
		// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- names of PHPMailer.
		if ( is_email( $f ) && $m->From === $f && '' === (string) $m->Sender ) {
			$m->Sender = $f;
		}
		// phpcs:enable
	}
}
