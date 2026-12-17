<?php
/**
 * The CRM in the admin.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Admin;

use DateTime;
use Shootbook\Admin\View;
use Shootbook\Crm\ClientRepository;
use Shootbook\WordPress\CrmQueries;
use Shootbook\WordPress\ManualRequest;
use WP_Post;

/**
 * Clients: the list with stages and tasks, the client card, a request added by hand,
 * and the requests report.
 */
final class ClientsScreen implements Screen {

	public const SLUG = 'bkb-clients';

	public const REPORT = 'bkb-report';

	private const PER_PAGE = 50;

	/**
	 * Sets up the screen.
	 *
	 * @param View             $view    Templates.
	 * @param FormActions      $forms   Form handlers.
	 * @param CrmQueries       $queries Lists and counts of the CRM.
	 * @param ClientRepository $clients Clients and their history.
	 * @param ManualRequest    $manual  Requests added by hand.
	 */
	public function __construct(
		private readonly View $view,
		private readonly FormActions $forms,
		private readonly CrmQueries $queries,
		private readonly ClientRepository $clients,
		private readonly ManualRequest $manual
	) {
	}

	/** Adds the menu items, the styles, the forms and the client links in the requests. */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ), 5 );
		add_action( 'admin_enqueue_scripts', array( $this, 'styles' ) );
		$this->forms->admin( 'bkb_crm_save', $this->save( ... ) );
		$this->forms->admin( 'bkb_crm_add', $this->add( ... ) );
		$this->forms->admin( 'bkb_crm_task_done', $this->task_done( ... ) );
		$this->forms->admin( 'bkb_crm_new', $this->add_request( ... ) );
		$this->forms->admin( 'bkb_crm_delete', $this->delete( ... ) );
		add_filter( 'manage_bk_booking_posts_columns', array( $this, 'request_columns' ), 20 );
		add_action( 'manage_bk_booking_posts_custom_column', array( $this, 'request_column' ), 10, 2 );
		add_action( 'add_meta_boxes_bk_booking', array( $this, 'request_box' ) );
	}

	/** The Clients and Report items under Bookings. */
	public function menu(): void {
		add_submenu_page( 'edit.php?post_type=bk_booking', __( 'Clients', 'shootbook' ), __( 'Clients', 'shootbook' ), 'manage_options', self::SLUG, 'bkb_crm_page' );
		add_submenu_page( 'edit.php?post_type=bk_booking', __( 'Requests report', 'shootbook' ), __( 'Report', 'shootbook' ), 'manage_options', self::REPORT, 'bkb_crm_report_page' );
	}

	/**
	 * Styles of the CRM pages.
	 *
	 * @param string $hook The admin page.
	 */
	public function styles( string $hook ): void {
		if ( in_array( $hook, array( 'bk_booking_page_' . self::SLUG, 'bk_booking_page_' . self::REPORT ), true ) ) {
			wp_enqueue_style( 'bkb-admin', BKB_URL . 'assets/admin.css', array(), BKB_VER );
		}
	}

	/** The Clients page: a new request, one client, or the list. */
	public function page(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only picks what to show.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( isset( $_GET['new'] ) ) {
			$this->new_form( absint( wp_unslash( $_GET['client'] ?? 0 ) ) );
			return;
		}
		if ( ! empty( $_GET['client'] ) ) {
			$this->card( absint( wp_unslash( $_GET['client'] ) ) );
			return;
		}
		$stage  = isset( $_GET['stage'] ) ? sanitize_key( $_GET['stage'] ) : '';
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$paged  = max( 1, absint( wp_unslash( $_GET['paged'] ?? 1 ) ) );
		// phpcs:enable
		$stages = bkb_crm_stages();
		$found  = $this->queries->clients( $stage && isset( $stages[ $stage ] ) ? $stage : '', $search, $paged, self::PER_PAGE );
		$counts = $this->queries->stage_counts();
		$base   = admin_url( 'edit.php?post_type=bk_booking&page=' . self::SLUG );
		$today  = ( new DateTime( 'today', wp_timezone() ) )->getTimestamp();
		$tasks  = array();
		foreach ( $this->queries->open_tasks( gmdate( 'Y-m-d H:i:s', ( new DateTime( 'tomorrow', wp_timezone() ) )->getTimestamp() ) ) as $t ) {
			$tasks[] = array(
				'late'       => $t['due'] && strtotime( $t['due'] . ' UTC' ) < $today,
				'due'        => $t['due'] ? bkb_crm_time( $t['due'], 'j.m' ) : '',
				'body'       => (string) $t['body'],
				'client_url' => $t['client_id'] ? bkb_crm_client_url( $t['client_id'] ) : '',
				'name'       => (string) $t['name'],
				'done_url'   => bkb_crm_action_url(
					'bkb_crm_task_done',
					array(
						'event' => $t['id'],
						'back'  => 'list',
					)
				),
			);
		}
		$tabs = array();
		foreach ( $stages as $k => $label ) {
			$tabs[ $k ] = array(
				'label' => $label,
				'url'   => add_query_arg( 'stage', $k, $base ),
				'count' => $counts[ $k ] ?? 0,
			);
		}
		$rows = array();
		foreach ( $found['rows'] as $c ) {
			$rows[] = array(
				'url'           => bkb_crm_client_url( $c['id'] ),
				'title'         => $c['name'] ? $c['name'] : ( $c['email'] ? $c['email'] : '@' . $c['instagram'] ),
				'contacts_html' => bkb_crm_contacts_html( $c ),
				'stage_html'    => bkb_crm_stage_badge( $c['stage'] ),
				'source'        => (string) $c['source'],
				'requests'      => (int) $c['requests'],
				'last'          => bkb_crm_time( $c['last_contact'] ),
			);
		}
		$pages = (int) ceil( $found['total'] / self::PER_PAGE );
		$this->view->render(
			'admin/crm/list',
			array(
				'new_url'    => admin_url( 'edit.php?post_type=bk_booking&page=' . self::SLUG . '&new=1' ),
				'notice'     => self::notice(),
				'tasks'      => $tasks,
				'base'       => $base,
				'stage'      => $stage,
				'all'        => array_sum( $counts ),
				'stages'     => $tabs,
				'search'     => $search,
				'rows'       => $rows,
				'pages_html' => $pages > 1 ? (string) paginate_links(
					array(
						'base'    => add_query_arg( 'paged', '%#%' ),
						'format'  => '',
						'current' => $paged,
						'total'   => $pages,
					)
				) : '',
			)
		);
	}

	/**
	 * The notice after an action in the CRM, or ''.
	 */
	public static function notice(): string {
		$m = isset( $_GET['bkb_msg'] ) ? sanitize_key( $_GET['bkb_msg'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks a notice.
		$t = array(
			'saved'   => __( 'Saved.', 'shootbook' ),
			'added'   => __( 'Added to the history.', 'shootbook' ),
			'done'    => __( 'Task marked as done.', 'shootbook' ),
			'deleted' => __( 'Client removed from the CRM.', 'shootbook' ),
		);
		return $t[ $m ] ?? '';
	}

	/** The requests report. */
	public function report(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$days    = absint( wp_unslash( $_GET['days'] ?? 90 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks a period.
		$days    = in_array( $days, array( 30, 90, 365, 0 ), true ) ? $days : 90;
		$since   = $days ? gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) : '1970-01-01 00:00:00';
		$base    = admin_url( 'edit.php?post_type=bk_booking&page=' . self::REPORT );
		$periods = array();
		foreach ( array(
			30  => __( '30 days', 'shootbook' ),
			90  => __( '90 days', 'shootbook' ),
			365 => __( 'Year', 'shootbook' ),
			0   => __( 'All time', 'shootbook' ),
		) as $k => $label ) {
			$periods[ $k ] = array(
				'label' => $label,
				'url'   => add_query_arg( 'days', $k, $base ),
			);
		}
		$counts = $this->queries->stage_counts( $since );
		$stages = array();
		foreach ( array_keys( bkb_crm_stages() ) as $k ) {
			$stages[] = array(
				'html'  => bkb_crm_stage_badge( $k ),
				'count' => $counts[ $k ] ?? 0,
			);
		}
		$this->view->render(
			'admin/crm/report',
			array(
				'days'    => $days,
				'periods' => $periods,
				'sources' => $this->queries->sources( $since, __( 'Unknown', 'shootbook' ), __( 'Request confirmed', 'shootbook' ) ),
				'stages'  => $stages,
				'lost'    => $this->queries->lost_reasons( $since, __( 'No reason', 'shootbook' ) ),
			)
		);
	}

	/**
	 * Back to a client card, or to the list, with a notice; ends the request.
	 *
	 * @param int    $id  Client id, or 0 for the list.
	 * @param string $msg Notice: saved, added, done, deleted or ''.
	 */
	public static function back( int $id, string $msg ): never {
		wp_safe_redirect( add_query_arg( 'bkb_msg', $msg, $id ? bkb_crm_client_url( $id ) : admin_url( 'edit.php?post_type=bk_booking&page=' . self::SLUG ) ) );
		exit;
	}

	/**
	 * The client card.
	 *
	 * @param int $id Client id.
	 */
	public function card( int $id ): void {
		$c = bkb_crm_client( $id );
		if ( ! $c ) {
			$this->view->render( 'admin/crm/not-found' );
			return;
		}
		ob_start();
		/** Fires under the form for adding to the history in the client card. */
		do_action( 'bkb_crm_card_history', $c ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- a public hook of the plugin.
		$history = (string) ob_get_clean();
		$events  = array();
		foreach ( bkb_crm_events( $id ) as $e ) {
			$events[] = array(
				'type'        => (string) $e['type'],
				'done'        => (bool) $e['done'],
				'label'       => (string) bkb_crm_event_label( $e['type'] ),
				'created'     => bkb_crm_time( $e['created'] ),
				'source'      => (string) $e['source'],
				'due'         => $e['due'] ? bkb_crm_time( $e['due'], 'j.m.Y' ) : '',
				'done_url'    => bkb_crm_action_url( 'bkb_crm_task_done', array( 'event' => $e['id'] ) ),
				'booking_url' => $e['booking_id'] && get_post( $e['booking_id'] ) ? admin_url( 'post.php?post=' . (int) $e['booking_id'] . '&action=edit' ) : '',
				'body'        => (string) $e['body'],
			);
		}
		ob_start();
		bkb_replies_box( bkb_replies_latest_booking( $id ), $c );
		$replies = (string) ob_get_clean();
		$this->view->render(
			'admin/crm/card',
			array(
				'id'            => $id,
				'client'        => $c,
				'list_url'      => admin_url( 'edit.php?post_type=bk_booking&page=' . self::SLUG ),
				'title'         => $c['name'] ? $c['name'] : ( $c['email'] ? $c['email'] : '@' . $c['instagram'] ),
				'stage_html'    => bkb_crm_stage_badge( $c['stage'] ),
				'new_url'       => admin_url( 'edit.php?post_type=bk_booking&page=' . self::SLUG . '&new=1&client=' . $id ),
				'contacts_html' => bkb_crm_contacts_html( $c ),
				'notice'        => self::notice(),
				'post_url'      => admin_url( 'admin-post.php' ),
				'stages'        => bkb_crm_stages(),
				'delete_url'    => bkb_crm_action_url( 'bkb_crm_delete', array( 'client' => $id ) ),
				'since'         => bkb_crm_time( $c['created'], 'j.m.Y' ),
				'last'          => bkb_crm_time( $c['last_contact'] ),
				'today'         => ( new DateTime( 'today', wp_timezone() ) )->format( 'Y-m-d' ),
				'history_html'  => $history,
				'events'        => $events,
				'replies_html'  => $replies,
			)
		);
	}

	/**
	 * The form for a request added by hand.
	 *
	 * @param int $client_id The client it is for, or 0 for a new or unknown client.
	 */
	public function new_form( int $client_id ): void {
		$c      = $client_id ? bkb_crm_client( $client_id ) : null;
		$cfg    = bkb_cfg();
		$hours  = bkb_durations();
		$admin  = bkb_admin_lang();
		$slangs = (array) ( $cfg['fields']['slang']['choices'] ?? array() );
		$langs  = array();
		foreach ( $slangs ? $slangs : array_map(
			fn( $l ) => array(
				'id'    => $l,
				'label' => array(),
			),
			bkb_langs()
		) as $l ) {
			$langs[ $l['id'] ] = bkb_l( $l['label'], $admin, $l['id'] );
		}
		$services = array();
		foreach ( (array) $cfg['services'] as $sv ) {
			$services[ $sv['id'] ] = bkb_service_label( $sv['id'], $admin );
		}
		$locations = array();
		foreach ( (array) $cfg['locations'] as $l ) {
			$locations[ $l['id'] ] = bkb_location_label( $l['id'], $admin );
		}
		$packages = array();
		foreach ( (array) $cfg['packages'] as $pk ) {
			$packages[] = array(
				'id'    => $pk['id'],
				'label' => bkb_package_label( $pk['id'], $admin ),
				'hours' => $pk['hours'],
			);
		}
		ob_start();
		/** Fires above the form of a request added by hand. */
		do_action( 'bkb_crm_new_form', $c ? (array) $c : null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- a public hook of the plugin.
		$above = (string) ob_get_clean();
		$this->view->render(
			'admin/crm/new',
			array(
				'above_html'    => $above,
				'client'        => $c,
				'client_id'     => $client_id,
				'back_url'      => $c ? bkb_crm_client_url( $client_id ) : admin_url( 'edit.php?post_type=bk_booking&page=' . self::SLUG ),
				'error'         => isset( $_GET['bkb_err'] ) ? sanitize_key( $_GET['bkb_err'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks a notice.
				'post_url'      => admin_url( 'admin-post.php' ),
				'sources'       => bkb_crm_manual_sources(),
				'langs'         => $langs,
				'services'      => $services,
				'locations'     => $locations,
				'hours'         => $hours,
				'default_hours' => bkb_valid_duration( $cfg['schedule']['default_duration'] ) ?? $hours[0],
				'packages'      => $packages,
				'stages'        => bkb_crm_stages(),
			)
		);
	}

	/** Saves the card of a client. */
	public function save(): never {
		// phpcs:disable WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput -- nonce checked in FormActions; each field is cleaned below.
		$id = (int) ( $_POST['client'] ?? 0 );
		$c  = bkb_crm_client( $id );
		if ( ! $c ) {
			wp_die( 'Not found' );
		}
		$p = wp_unslash( $_POST );
		// phpcs:enable
		$email = sanitize_email( (string) ( $p['email'] ?? '' ) );
		bkb_crm_update_client(
			$id,
			array(
				'name'      => sanitize_text_field( (string) ( $p['name'] ?? '' ) ),
				'email'     => $email ? strtolower( $email ) : ( '' === trim( (string) ( $p['email'] ?? '' ) ) ? '' : $c['email'] ),
				'instagram' => bkb_crm_ig_handle( $p['instagram'] ?? '' ),
				'phone'     => sanitize_text_field( (string) ( $p['phone'] ?? '' ) ),
				'lang'      => sanitize_key( (string) ( $p['lang'] ?? '' ) ),
				'source'    => sanitize_text_field( (string) ( $p['source'] ?? '' ) ),
				'notes'     => sanitize_textarea_field( (string) ( $p['notes'] ?? '' ) ),
			)
		);
		$stage = sanitize_key( (string) ( $p['stage'] ?? '' ) );
		bkb_crm_set_stage( $id, $stage, 'lost' === $stage ? sanitize_text_field( (string) ( $p['lost_reason'] ?? '' ) ) : '' );
		self::back( $id, 'saved' );
	}

	/** Adds a note, a message or a task to the history. */
	public function add(): never {
		// phpcs:disable WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput -- nonce checked in FormActions; each field is cleaned below.
		$id = (int) ( $_POST['client'] ?? 0 );
		$p  = wp_unslash( $_POST );
		// phpcs:enable
		$type = in_array( $p['type'] ?? '', array( 'note', 'message', 'task' ), true ) ? $p['type'] : 'note';
		$body = sanitize_textarea_field( (string) ( $p['body'] ?? '' ) );
		if ( ! bkb_crm_client( $id ) || '' === trim( $body ) ) {
			self::back( $id, '' );
		}
		$extra = array();
		$due   = self::due( (string) ( $p['due'] ?? '' ) );
		if ( 'task' === $type && '' !== $due ) {
			$extra['due'] = $due;
		}
		bkb_crm_add_event( $id, $type, $body, $extra );
		if ( ! empty( $p['touch'] ) && 'task' !== $type ) {
			bkb_crm_update_client( $id, array( 'last_contact' => bkb_crm_now() ) );
		}
		self::back( $id, 'added' );
	}

	/**
	 * 9:00 on a day in the site's time zone as UTC for the database, or '' for a value that is not a day.
	 *
	 * @param string $day Like 2026-12-03.
	 */
	public static function due( string $day ): string {
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $day ) ) {
			return '';
		}
		$d = DateTime::createFromFormat( '!Y-m-d', $day, wp_timezone() );
		return $d ? gmdate( 'Y-m-d H:i:s', $d->setTime( 9, 0 )->getTimestamp() ) : '';
	}

	/** Marks a task as done. */
	public function task_done(): never {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput -- nonce checked in FormActions; a number and a fixed word.
		$cid = $this->clients->finish_task( (int) ( $_GET['event'] ?? 0 ) );
		self::back( 'list' === ( $_GET['back'] ?? '' ) ? 0 : $cid, 'done' );
		// phpcs:enable
	}

	/** Removes a client and the history (test entries, or when a client asks to delete their data). */
	public function delete(): never {
		$id = (int) ( $_GET['client'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput -- nonce checked in FormActions; a number.
		if ( $id ) {
			$this->clients->delete( $id );
		}
		FormActions::back( 'edit.php?post_type=bk_booking&page=' . self::SLUG . '&bkb_msg=deleted' );
	}

	/** Saves a request added by hand; back to the form when something is missing, else to the client card. */
	public function add_request(): never {
		$form              = (array) wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput -- nonce checked in FormActions; each field is cleaned in ManualRequest.
		[ $cid, $problem ] = $this->manual->add( $form );
		if ( '' !== $problem ) {
			$from = (int) ( $form['client'] ?? 0 );
			wp_safe_redirect( add_query_arg( 'bkb_err', $problem, admin_url( 'edit.php?post_type=bk_booking&page=' . self::SLUG . '&new=1' . ( $from ? '&client=' . $from : '' ) ) ) );
			exit;
		}
		self::back( $cid, 'added' );
	}

	/**
	 * A Client column after Contact in the list of requests.
	 *
	 * @param array<string, string> $cols Columns.
	 * @return array<string, string>
	 */
	public function request_columns( array $cols ): array {
		$out = array();
		foreach ( $cols as $k => $label ) {
			$out[ $k ] = $label;
			if ( 'bkb_who' === $k ) {
				$out['bkb_client'] = __( 'Client', 'shootbook' );
			}
		}
		return $out;
	}

	/**
	 * The client of a request in the list: a link to the card and the stage.
	 *
	 * @param string $col Column.
	 * @param int    $id  Request ID.
	 */
	public function request_column( string $col, int $id ): void {
		if ( 'bkb_client' !== $col ) {
			return;
		}
		$cid = (int) get_post_meta( $id, '_bkb_client', true );
		$c   = $cid ? bkb_crm_client( $cid ) : null;
		if ( $c ) {
			echo '<a href="' . esc_url( bkb_crm_client_url( $cid ) ) . '">' . esc_html__( 'card', 'shootbook' ) . '</a><br>' . bkb_crm_stage_badge( $c['stage'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bkb_crm_stage_badge() escapes.
		}
	}

	/**
	 * The Client box on the request screen.
	 *
	 * @param WP_Post $post The request.
	 */
	public function request_box( WP_Post $post ): void {
		$cid = (int) get_post_meta( $post->ID, '_bkb_client', true );
		if ( ! $cid || ! bkb_crm_client( $cid ) ) {
			return;
		}
		add_meta_box(
			'bkb_client',
			__( 'Client', 'shootbook' ),
			function () use ( $cid ): void {
				$c = bkb_crm_client( $cid );
				echo '<p><b>' . esc_html( $c['name'] ) . '</b><br>' . bkb_crm_stage_badge( $c['stage'] ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bkb_crm_stage_badge() escapes.
				echo '<p>' . esc_html__( 'Source:', 'shootbook' ) . ' ' . esc_html( $c['source'] ? $c['source'] : '—' ) . '</p>';
				echo '<p><a class="button" href="' . esc_url( bkb_crm_client_url( $cid ) ) . '">' . esc_html__( 'Open the card', 'shootbook' ) . '</a></p>';
			},
			'bk_booking',
			'side'
		);
	}
}
