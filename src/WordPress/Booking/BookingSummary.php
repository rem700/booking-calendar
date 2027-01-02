<?php
/**
 * Bookings as text.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Booking;

use Shootbook\Catalog\Catalog;
use Shootbook\Core\Hooks;
use Shootbook\Core\Labels;
use Shootbook\Core\Settings;
use Shootbook\Form\FieldTypes;
use Shootbook\Texts\FormTexts;
use Shootbook\WordPress\Form\FormConfig;
use Shootbook\WordPress\Form\Forms;
use Shootbook\WordPress\SiteProfile;

/**
 * The lines of a booking for the e-mails, the admin and the calendars, and links that add it to Google Calendar.
 */
final class BookingSummary {

	/**
	 * Sets up the service.
	 *
	 * @param Settings    $settings The settings.
	 * @param Catalog     $catalog  Services, locations, packages and options.
	 * @param FormTexts   $texts    Texts of the form and the e-mails.
	 * @param Forms       $forms    The forms.
	 * @param SiteProfile $site     Name, addresses and languages of the site.
	 * @param Hooks       $hooks    The public hooks.
	 */
	public function __construct(
		private readonly Settings $settings,
		private readonly Catalog $catalog,
		private readonly FormTexts $texts,
		private readonly Forms $forms,
		private readonly SiteProfile $site,
		private readonly Hooks $hooks
	) {
	}

	/**
	 * Lines describing the booking, in a language: array( array( label, value ), … ).
	 *
	 * @param array<string, mixed> $b            The booking.
	 * @param string               $lang         Language code.
	 * @param bool                 $with_contact Whether to add the contacts.
	 * @return array<int, array{0: string, 1: string}>
	 */
	public function lines( array $b, string $lang, bool $with_contact = false ): array {
		$t       = $this->texts->in( $lang );
		$tz      = wp_timezone();
		$prep    = (int) ( (array) $this->settings->get( 'schedule' ) )['prep'];
		$lines   = array();
		$lines[] = array( $t['f_date'], self::is_flex( $b ) ? wp_date( 'd.m.Y', (int) $b['start'], $tz ) . ', ' . $t['time_open'] : wp_date( 'd.m.Y', (int) $b['start'], $tz ) . ', ' . wp_date( 'H:i', (int) $b['start'], $tz ) . '–' . wp_date( 'H:i', (int) $b['end'], $tz ) );
		if ( '' !== (string) $b['service'] ) {
			$lines[] = array( $t['service'], $this->catalog->service_label( $b['service'], $lang ) );
		}
		if ( '' !== (string) $b['location'] ) {
			$lines[] = array( $t['location'], $this->catalog->location_label( $b['location'], $lang ) );
		}
		$dur = FormTexts::hours( $b['hours'], $t );
		if ( $prep ) {
			$dur .= ' (' . FormTexts::fill( $t['prep_short'], array( 'prep' => FormTexts::minutes( $prep, $t ) ) ) . ')';
		}
		if ( '' !== (string) ( $b['pack'] ?? '' ) ) {
			$lines[] = array( $t['package'], $this->catalog->package_label( $b['pack'], $lang ) );
		}
		$lines[] = array( $t['duration'], $dur );
		$yes     = array();
		foreach ( (array) $this->settings->get( 'options' ) as $o ) {
			if ( ! isset( $b['opts'][ $o['id'] ] ) ) {
				continue;
			}
			$v = $b['opts'][ $o['id'] ];
			if ( 'choice' === $o['type'] ) {
				$ch = Labels::find( $o['choices'], $v );
				if ( $ch ) {
					$lines[] = array( Labels::pick( $o['label'], $lang, $o['id'] ), Labels::pick( $ch['label'], $lang, $ch['id'] ) );
				}
			} elseif ( '1' === (string) $v ) {
				$yes[] = Labels::pick( $o['label'], $lang, $o['id'] );
			}
		}
		if ( $yes ) {
			$lines[] = array( $t['options'], implode( ', ', $yes ) );
		}
		if ( '' !== (string) $b['price'] ) {
			$lines[] = array( $t['price'], $b['price'] );
		}
		if ( $with_contact ) {
			$own     = (array) $this->forms->find( (string) ( $b['form'] ?? '' ) )['fields'];
			$lines[] = array( $t['name'], $b['name'] );
			$lines[] = array( $t['email'], $b['email'] );
			if ( $b['phone'] ) {
				$lines[] = array( FormConfig::label( $own, 'phone', $lang, $t['phone'] ), $b['phone'] );
			}
			if ( $b['slang'] ) {
				$lines[] = array( FormConfig::label( $own, 'slang', $lang, $t['session_lang'] ), $this->session_language( $b['slang'], $lang, (string) ( $b['form'] ?? '' ) ) );
			}
			if ( $b['details'] ) {
				$lines[] = array( FormConfig::label( $own, 'details', $lang, $t['details'] ), $b['details'] );
			}
			$extra = (array) ( $b['extra'] ?? array() );
			foreach ( (array) ( $own['custom'] ?? array() ) as $f ) {
				$v = (string) ( $extra[ $f['id'] ] ?? '' );
				if ( '' === $v ) {
					continue;
				}
				if ( 'check' === $f['type'] ) {
					$v = $t['yes'];
				} elseif ( in_array( $f['type'], FieldTypes::with_choices(), true ) ) {
					$names = array();
					foreach ( 'multi' === $f['type'] ? explode( ',', $v ) : array( $v ) as $id ) {
						$ch      = Labels::find( $f['choices'], $id );
						$names[] = $ch ? Labels::pick( $ch['label'], $lang, $id ) : $id;
					}
					$v = implode( ', ', $names );
				} elseif ( 'date' === $f['type'] ) {
					$v = implode( '.', array_reverse( explode( '-', $v ) ) );
				}
				$lines[] = array( Labels::pick( $f['label'], $lang, (string) $f['id'] ), $v );
			}
		}
		return (array) $this->hooks->filter( 'bkb_summary_lines', $lines, $b, $lang, $with_contact );
	}

	/**
	 * The same lines as one text.
	 *
	 * @param array<string, mixed> $b            The booking.
	 * @param string               $lang         Language code.
	 * @param bool                 $with_contact Whether to add the contacts.
	 */
	public function text( array $b, string $lang, bool $with_contact = false ): string {
		return implode( "\n", array_map( fn( $l ) => $l[0] . ': ' . $l[1], $this->lines( $b, $lang, $with_contact ) ) );
	}

	/**
	 * A request sent without a time (layout "request"), whose time the owner has not set yet.
	 *
	 * @param mixed $b The booking.
	 */
	public static function is_flex( mixed $b ): bool {
		return is_array( $b ) && ! empty( $b['flex'] ) && '' === (string) ( $b['time'] ?? '' );
	}

	/**
	 * The name of a session language in a language of the site.
	 *
	 * @param mixed  $id   Id.
	 * @param string $lang Language code.
	 * @param mixed  $form Code of the form of the booking.
	 */
	public function session_language( mixed $id, string $lang, mixed $form = '' ): string {
		$c = Labels::find( $this->forms->find( $form )['fields']['slang']['choices'] ?? array(), $id );
		return $c ? Labels::pick( $c['label'], $lang, (string) $id ) : (string) $id;
	}

	/**
	 * A link that adds the booking to Google Calendar.
	 *
	 * @param string               $title   Title of the event.
	 * @param array<string, mixed> $b       The booking.
	 * @param string               $details Text of the event.
	 */
	public function google_link( string $title, array $b, string $details ): string {
		$fmt = fn( $ts ) => gmdate( 'Ymd\THis\Z', (int) $ts );
		$loc = $this->catalog->location( $b['location'] );
		return 'https://calendar.google.com/calendar/render?action=TEMPLATE&text=' . rawurlencode( $title ) . '&dates=' . $fmt( $b['start'] ) . '/' . $fmt( $b['end'] ) . '&details=' . rawurlencode( $details ) . '&location=' . rawurlencode( (string) ( $loc['address'] ?? '' ) );
	}

	/**
	 * The link for the client.
	 *
	 * @param array<string, mixed> $b    The booking.
	 * @param string               $lang Language code.
	 */
	public function client_link( array $b, string $lang ): string {
		$svc = $b['service'] ? ' — ' . $this->catalog->service_label( $b['service'], $lang ) : '';
		$c   = trim( $this->settings->get( 'contact' ) . "\n" . $this->site->reply_to() );
		return $this->google_link( $this->site->name() . $svc, $b, $this->text( $b, $lang ) . "\n\n" . $c );
	}

	/**
	 * The title of a booking in the team's calendar.
	 *
	 * @param array<string, mixed> $b The booking.
	 */
	public function team_title( array $b ): string {
		$svc = $b['service'] ? $this->catalog->service_label( $b['service'], $this->site->admin_language() ) . ' — ' : '';
		return $this->site->name() . ': ' . $svc . $b['name'];
	}

	/**
	 * The text of a booking in the team's calendar: the details, the message and a link to the request.
	 *
	 * @param array<string, mixed> $b The booking.
	 */
	public function team_text( array $b ): string {
		return $this->text( $b, $this->site->admin_language(), true )
			. ( '' !== (string) $b['msg'] ? "\n\n" . __( 'Message:', 'shootbook' ) . "\n" . $b['msg'] : '' )
			. "\n\n" . admin_url( 'post.php?post=' . (int) $b['id'] . '&action=edit' );
	}

	/**
	 * The link for the team.
	 *
	 * @param array<string, mixed> $b The booking.
	 */
	public function team_link( array $b ): string {
		return $this->google_link( $this->team_title( $b ), $b, $this->text( $b, $this->site->admin_language(), true ) );
	}
}
