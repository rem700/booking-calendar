<?php
/**
 * The requests in the admin.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Admin;

use Shootbook\Admin\View;
use Shootbook\Booking\BookingRepository;
use Shootbook\Booking\BookingStatus;
use Shootbook\Booking\ChangeStatus;
use Shootbook\Booking\MoveBooking;
use Shootbook\Core\Settings;
use Shootbook\WordPress\Booking\BookingSummary;
use Shootbook\WordPress\OptionGoogleAccount;
use Shootbook\WordPress\SiteProfile;
use WP_Post;

/**
 * The list of requests, the number waiting in the menu, and one request: its details,
 * the answer buttons and another time.
 */
final class BookingsScreen implements Screen {

	/**
	 * Sets up the service.
	 *
	 * @param View                 $view Templates.
	 * @param FormActions          $forms Form handlers.
	 * @param ChangeStatus         $status Confirms or declines a request.
	 * @param MoveBooking          $move Moves a request to another time.
	 * @param BookingRepository    $bookings Requests.
	 * @param OptionGoogleAccount  $account The connected account.
	 * @param Settings             $settings The settings.
	 * @param BookingSummary       $summary A request as text.
	 * @param SiteProfile          $site Name, languages and addresses of the site.
	 * @param GoogleCalendarScreen $google_screen The line about Google Calendar.
	 */
	public function __construct(
		private readonly View $view,
		private readonly FormActions $forms,
		private readonly ChangeStatus $status,
		private readonly MoveBooking $move,
		private readonly BookingRepository $bookings,
		private readonly OptionGoogleAccount $account,
		private readonly Settings $settings,
		private readonly BookingSummary $summary,
		private readonly SiteProfile $site,
		private readonly GoogleCalendarScreen $google_screen
	) {
	}

	/** Adds the columns, the menu badge, the details box and the forms. */
	public function register(): void {
		add_filter( 'manage_bk_booking_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_bk_booking_posts_custom_column', array( $this, 'column' ), 10, 2 );
		add_action( 'admin_menu', array( $this, 'badge' ), 99 );
		add_action( 'add_meta_boxes_bk_booking', array( $this, 'boxes' ) );
		$this->forms->add(
			'bkb_status',
			static function (): bool {
				$id = self::request_id();
				$s  = (string) ( $_GET['s'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput -- compared with two words.
				return $id && current_user_can( 'edit_post', $id ) && in_array( $s, array( 'confirmed', 'declined' ), true );
			},
			static fn (): string => 'bkb_status_' . self::request_id(),
			$this->change_status( ... )
		);
		$this->forms->add(
			'bkb_move',
			static function (): bool {
				$id = self::request_id();
				return $id && 'bk_booking' === get_post_type( $id ) && current_user_can( 'edit_post', $id );
			},
			static fn (): string => 'bkb_move_' . self::request_id(),
			$this->move( ... )
		);
	}

	/**
	 * The request a form is about: id in the link, or in the posted form.
	 */
	private static function request_id(): int {
		return (int) ( $_GET['id'] ?? ( $_POST['id'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification,WordPress.Security.ValidatedSanitizedInput -- a number; the nonce is checked right after.
	}

	/**
	 * Columns of the list.
	 *
	 * @return array<string, string>
	 */
	public function columns(): array {
		return array(
			'cb'        => '<input type="checkbox">',
			'title'     => __( 'Request', 'shootbook' ),
			'bkb_when'  => __( 'When', 'shootbook' ),
			'bkb_who'   => __( 'Contact', 'shootbook' ),
			'bkb_state' => __( 'Status', 'shootbook' ),
			'date'      => __( 'Received', 'shootbook' ),
		);
	}

	/**
	 * One cell of the list.
	 *
	 * @param string $col Column.
	 * @param int    $id  Request ID.
	 */
	public function column( string $col, int $id ): void {
		$b = $this->bookings->get( (int) $id );
		if ( 'bkb_when' === $col ) {
			echo esc_html( BookingSummary::is_flex( $b ) ? wp_date( 'j.m.Y', (int) $b['start'], wp_timezone() ) . ', ' . __( 'time not set yet', 'shootbook' ) : wp_date( 'j.m.Y H:i', (int) $b['start'], wp_timezone() ) . '–' . wp_date( 'H:i', (int) $b['end'], wp_timezone() ) );
		} elseif ( 'bkb_who' === $col ) {
			echo esc_html( $b['name'] ) . '<br>' . ( $b['email'] ? '<a href="mailto:' . esc_attr( $b['email'] ) . '">' . esc_html( $b['email'] ) . '</a>' : esc_html( $b['phone'] ) );
		} elseif ( 'bkb_state' === $col ) {
			echo CrmMarkup::status( (string) $b['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bkb_status_label() escapes.
		}
	}

	/** The number of requests waiting for an answer, next to Bookings in the menu. */
	public function badge(): void {
		global $menu;
		$n = count(
			get_posts(
				array(
					'post_type'      => 'bk_booking',
					'posts_per_page' => 50,
					'fields'         => 'ids',
					'meta_key'       => '_bkb_status', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value'     => 'pending', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				)
			)
		);
		if ( ! $n ) {
			return;
		}
		foreach ( $menu as $i => $item ) {
			if ( isset( $item[2] ) && 'edit.php?post_type=bk_booking' === $item[2] ) {
				$menu[ $i ][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . (int) $n . '</span></span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			}
		}
	}

	/** The details box instead of the usual Publish box. */
	public function boxes(): void {
		add_meta_box( 'bkb_details', __( 'Request details', 'shootbook' ), 'bkb_details_box', 'bk_booking', 'normal', 'high' );
		remove_meta_box( 'submitdiv', 'bk_booking', 'side' );
	}

	/**
	 * The details box of one request.
	 *
	 * @param WP_Post $post The request.
	 */
	public function details( WP_Post $post ): void {
		$id      = (int) $post->ID;
		$b       = $this->bookings->get( (int) $id );
		$tz      = wp_timezone();
		$actions = array();
		$answer  = static fn ( string $s, string $label, string $css ): array => array(
			'url'   => wp_nonce_url( admin_url( 'admin-post.php?action=bkb_status&id=' . $id . '&s=' . $s ), 'bkb_status_' . $id ),
			'label' => $label,
			'class' => $css,
		);
		// A request without a time is confirmed after its time is set below.
		if ( 'confirmed' !== $b['status'] && ! BookingSummary::is_flex( $b ) ) {
			$actions[] = $answer( 'confirmed', $b['email'] ? __( 'Confirm and e-mail the client', 'shootbook' ) : __( 'Confirm', 'shootbook' ), 'button-primary' );
		}
		if ( 'declined' !== $b['status'] ) {
			$actions[] = $answer( 'declined', $b['email'] ? __( 'Decline and e-mail the client', 'shootbook' ) : __( 'Decline', 'shootbook' ), '' );
		}
		$connected = $this->account->connected();
		$move      = 'declined' !== $b['status'] ? $this->move_fields( $id, $b ) : null;
		$this->view->render(
			'admin/booking/details',
			array(
				'status_html'    => CrmMarkup::status( (string) $b['status'] ),
				'when'           => BookingSummary::is_flex( $b ) ? wp_date( 'l, j F Y', (int) $b['start'], $tz ) . ', ' . __( 'time not set yet', 'shootbook' ) : wp_date( 'l, j F Y', (int) $b['start'], $tz ) . ', ' . wp_date( 'H:i', (int) $b['start'], $tz ) . '–' . wp_date( 'H:i', (int) $b['end'], $tz ),
				'flex'           => BookingSummary::is_flex( $b ),
				'prep'           => (bool) (int) $this->settings->get( 'schedule' )['prep'],
				'lines'          => array_slice( $this->summary->lines( (array) $b, (string) $this->site->admin_language(), (bool) true ), 1 ),
				'msg'            => (string) $b['msg'],
				'actions'        => $actions,
				'gcal_connected' => $connected,
				'gcal_line'      => $connected ? $this->google_screen->request_line( (int) $id ) : '',
				'gcal_link'      => $connected ? '' : $this->summary->team_link( (array) $b ),
				'gcal_page'      => admin_url( 'edit.php?post_type=bk_booking&page=bkb-gcal' ),
				'move'           => $move,
				'notices'        => $this->notices(),
			)
		);
	}

	/**
	 * Only the "Change the time" part of a request.
	 *
	 * @param int                  $id Request ID.
	 * @param array<string, mixed> $b  The request (bkb_get()).
	 */
	public function move_part( int $id, array $b ): void {
		$this->view->render( 'admin/booking/move', array( 'move' => $this->move_fields( $id, $b ) ) );
	}

	/**
	 * The current date and start of a request for the move fields, and the form they belong to,
	 * printed in the footer after the request screen's own form.
	 *
	 * @param int                  $id Request ID.
	 * @param array<string, mixed> $b  The request (bkb_get()).
	 * @return array{date: string, time: string}
	 */
	private function move_fields( int $id, array $b ): array {
		add_action(
			'admin_footer',
			fn () => $this->view->render(
				'admin/booking/move-form',
				array(
					'post_url' => admin_url( 'admin-post.php' ),
					'id'       => $id,
				)
			)
		);
		$tz = wp_timezone();
		return array(
			'date' => (string) wp_date( 'Y-m-d', (int) $b['start'], $tz ),
			'time' => (string) wp_date( 'H:i', (int) $b['start'], $tz ),
		);
	}

	/**
	 * Notices after moving a request or changing its status.
	 *
	 * @return list<array{0: string, 1: string}>
	 */
	private function notices(): array {
		$out   = array();
		$moved = sanitize_key( wp_unslash( $_GET['bkb_moved'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks a notice.
		if ( 'ok' === $moved ) {
			$out[] = array( 'success', __( 'The time is changed. The client did not get an e-mail about it, please tell them yourself.', 'shootbook' ) );
		} elseif ( 'busy' === $moved ) {
			$out[] = array( 'error', __( 'This time is busy. Choose another one or tick “even if the time is busy”.', 'shootbook' ) );
		} elseif ( 'flex' === $moved ) {
			$out[] = array( 'error', __( 'Set the time first, then confirm.', 'shootbook' ) );
		} elseif ( 'bad' === $moved ) {
			$out[] = array( 'error', __( 'Check the date and the time.', 'shootbook' ) );
		}
		if ( isset( $_GET['bkb_mail'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$m = (string) $_GET['bkb_mail']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput -- compared with fixed values.
			if ( '2' === $m ) {
				$out[] = array( 'success', __( 'Status changed. The client has no e-mail, please contact them yourself.', 'shootbook' ) );
			} elseif ( '1' === $m ) {
				$out[] = array( 'success', __( 'The e-mail to the client has been sent.', 'shootbook' ) );
			} else {
				$out[] = array( 'error', __( 'Status changed, but the e-mail could not be sent. Please write to the client yourself.', 'shootbook' ) );
			}
		}
		return $out;
	}

	/** Confirms or declines a request and e-mails the client. */
	public function change_status(): never {
		$id = self::request_id();
		$s  = (string) ( $_GET['s'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput -- checked in register().
		if ( 'confirmed' === $s && BookingSummary::is_flex( $this->bookings->get( (int) $id ) ) ) {
			FormActions::back( 'post.php?post=' . $id . '&action=edit&bkb_moved=flex' );
		}
		$sent = $this->status->change( $id, BookingStatus::from( $s ) );
		$mail = null === $sent ? '2' : ( true === $sent ? '1' : '0' );
		FormActions::back( 'post.php?post=' . $id . '&action=edit&bkb_mail=' . $mail );
	}

	/** Moves a request to another start; the length stays. */
	public function move(): never {
		$id = self::request_id();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in FormActions.
		$r = $this->move->move( $id, sanitize_text_field( wp_unslash( $_POST['date'] ?? '' ) ), sanitize_text_field( wp_unslash( $_POST['time'] ?? '' ) ), ! empty( $_POST['force'] ) );
		// phpcs:enable
		FormActions::back( 'post.php?post=' . $id . '&action=edit&bkb_moved=' . $r->value );
	}
}
