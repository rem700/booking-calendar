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
use Shootbook\Catalog\Catalog;
use Shootbook\Core\Labels;
use Shootbook\Core\Settings;
use Shootbook\Crm\ClientRepository;
use Shootbook\Crm\CrmJournal;
use Shootbook\Crm\InstagramHandle;
use Shootbook\Crm\StageLabels;
use Shootbook\Schedule\Slots;
use Shootbook\WordPress\Crm\Digest;
use Shootbook\WordPress\CrmQueries;
use Shootbook\WordPress\ManualRequest;
use Shootbook\WordPress\SiteProfile;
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
	 * Sets up the service.
	 *
	 * @param View             $view Templates.
	 * @param FormActions      $forms Form handlers.
	 * @param CrmQueries       $queries Lists and counts of the CRM.
	 * @param ClientRepository $clients Clients and their history.
	 * @param ManualRequest    $manual Requests added by hand.
	 * @param StageLabels      $stages Names of the stages.
	 * @param CrmMarkup        $markup Parts of the client pages.
	 * @param RepliesBox       $replies_box The box with replies.
	 * @param Settings         $settings The settings.
	 * @param Slots            $slots Free times.
	 * @param SiteProfile      $site Name, languages and addresses of the site.
	 * @param Catalog          $catalog Services, locations, packages and options.
	 * @param CrmJournal       $journal The history of the clients.
	 */
	public function __construct(
		private readonly View $view,
		private readonly FormActions $forms,
		private readonly CrmQueries $queries,
		private readonly ClientRepository $clients,
		private readonly ManualRequest $manual,
		private readonly StageLabels $stages,
		private readonly CrmMarkup $markup,
		private readonly RepliesBox $replies_box,
		private readonly Settings $settings,
		private readonly Slots $slots,
		private readonly SiteProfile $site,
		private readonly Catalog $catalog,
		private readonly CrmJournal $journal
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
		$stages = $this->stages->all();
		$found  = $this->queries->clients( $stage && isset( $stages[ $stage ] ) ? $stage : '', $search, $paged, self::PER_PAGE );
		$counts = $this->queries->stage_counts();
		$base   = admin_url( 'edit.php?post_type=bk_booking&page=' . self::SLUG );
		$today  = ( new DateTime( 'today', wp_timezone() ) )->getTimestamp();
		$tasks  = array();
		foreach ( $this->queries->open_tasks( gmdate( 'Y-m-d H:i:s', ( new DateTime( 'tomorrow', wp_timezone() ) )->getTimestamp() ) ) as $t ) {
			$tasks[] = array(
				'late'       => $t['due'] && strtotime( $t['due'] . ' UTC' ) < $today,
				'due'        => $t['due'] ? Digest::time( $t['due'], 'j.m' ) : '',
				'body'       => (string) $t['body'],
				'client_url' => $t['client_id'] ? Digest::client_url( (int) $t['client_id'] ) : '',
				'name'       => (string) $t['name'],
				'done_url'   => CrmMarkup::action_url(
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
				'url'           => Digest::client_url( (int) $c['id'] ),
				'title'         => $c['name'] ? $c['name'] : ( $c['email'] ? $c['email'] : '@' . $c['instagram'] ),
				'contacts_html' => CrmMarkup::contacts( (array) $c ),
				'stage_html'    => $this->markup->stage_badge( (string) $c['stage'] ),
				'source'        => (string) $c['source'],
				'requests'      => (int) $c['requests'],
				'last'          => Digest::time( $c['last_contact'] ),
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
		foreach ( array_keys( $this->stages->all() ) as $k ) {
			$stages[] = array(
				'html'  => $this->markup->stage_badge( (string) $k ),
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
		wp_safe_redirect( add_query_arg( 'bkb_msg', $msg, $id ? Digest::client_url( (int) $id ) : admin_url( 'edit.php?post_type=bk_booking&page=' . self::SLUG ) ) );
		exit;
	}

	/**
	 * The client card.
	 *
	 * @param int $id Client id.
	 */
	public function card( int $id ): void {
		$c = $this->clients->find( (int) $id );
		if ( ! $c ) {
			$this->view->render( 'admin/crm/not-found' );
			return;
		}
		ob_start();
		/** Fires under the form for adding to the history in the client card. */
		do_action( 'bkb_crm_card_history', $c ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- a public hook of the plugin.
		$history = (string) ob_get_clean();
		$events  = array();
		foreach ( $this->clients->events( (int) $id ) as $e ) {
			$events[] = array(
				'type'        => (string) $e['type'],
				'done'        => (bool) $e['done'],
				'label'       => (string) $this->markup->event_label( (string) $e['type'] ),
				'created'     => Digest::time( $e['created'] ),
				'source'      => (string) $e['source'],
				'due'         => $e['due'] ? Digest::time( $e['due'], 'j.m.Y' ) : '',
				'done_url'    => CrmMarkup::action_url( 'bkb_crm_task_done', array( 'event' => $e['id'] ) ),
				'booking_url' => $e['booking_id'] && get_post( $e['booking_id'] ) ? admin_url( 'post.php?post=' . (int) $e['booking_id'] . '&action=edit' ) : '',
				'body'        => (string) $e['body'],
			);
		}
		ob_start();
		$b = $this->queries->latest_booking( $id );
		$this->replies_box->render( $b ? $b : null, $c );
		$replies = (string) ob_get_clean();
		$this->view->render(
			'admin/crm/card',
			array(
				'id'            => $id,
				'client'        => $c,
				'list_url'      => admin_url( 'edit.php?post_type=bk_booking&page=' . self::SLUG ),
				'title'         => $c['name'] ? $c['name'] : ( $c['email'] ? $c['email'] : '@' . $c['instagram'] ),
				'stage_html'    => $this->markup->stage_badge( (string) $c['stage'] ),
				'new_url'       => admin_url( 'edit.php?post_type=bk_booking&page=' . self::SLUG . '&new=1&client=' . $id ),
				'contacts_html' => CrmMarkup::contacts( (array) $c ),
				'notice'        => self::notice(),
				'post_url'      => admin_url( 'admin-post.php' ),
				'stages'        => $this->stages->all(),
				'delete_url'    => CrmMarkup::action_url( 'bkb_crm_delete', array( 'client' => $id ) ),
				'since'         => Digest::time( $c['created'], 'j.m.Y' ),
				'last'          => Digest::time( $c['last_contact'] ),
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
		$c      = $client_id ? $this->clients->find( (int) $client_id ) : null;
		$cfg    = $this->settings->all();
		$hours  = $this->slots->schedule()->durations();
		$admin  = $this->site->admin_language();
		$slangs = (array) ( $cfg['fields']['slang']['choices'] ?? array() );
		$langs  = array();
		foreach ( $slangs ? $slangs : array_map(
			fn( $l ) => array(
				'id'    => $l,
				'label' => array(),
			),
			$this->site->languages()
		) as $l ) {
			$langs[ $l['id'] ] = Labels::pick( $l['label'], (string) $admin, (string) $l['id'] );
		}
		$services = array();
		foreach ( (array) $cfg['services'] as $sv ) {
			$services[ $sv['id'] ] = $this->catalog->service_label( $sv['id'], (string) $admin );
		}
		$locations = array();
		foreach ( (array) $cfg['locations'] as $l ) {
			$locations[ $l['id'] ] = $this->catalog->location_label( $l['id'], (string) $admin );
		}
		$packages = array();
		foreach ( (array) $cfg['packages'] as $pk ) {
			$packages[] = array(
				'id'    => $pk['id'],
				'label' => $this->catalog->package_label( $pk['id'], (string) $admin ),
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
				'back_url'      => $c ? Digest::client_url( (int) $client_id ) : admin_url( 'edit.php?post_type=bk_booking&page=' . self::SLUG ),
				'error'         => isset( $_GET['bkb_err'] ) ? sanitize_key( $_GET['bkb_err'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks a notice.
				'post_url'      => admin_url( 'admin-post.php' ),
				'sources'       => $this->markup->manual_sources(),
				'langs'         => $langs,
				'services'      => $services,
				'locations'     => $locations,
				'hours'         => $hours,
				'default_hours' => $this->slots->schedule()->valid_duration( $cfg['schedule']['default_duration'] ) ?? $hours[0],
				'packages'      => $packages,
				'stages'        => $this->stages->all(),
			)
		);
	}

	/** Saves the card of a client. */
	public function save(): never {
		// phpcs:disable WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput -- nonce checked in FormActions; each field is cleaned below.
		$id = (int) ( $_POST['client'] ?? 0 );
		$c  = $this->clients->find( (int) $id );
		if ( ! $c ) {
			wp_die( 'Not found' );
		}
		$p = wp_unslash( $_POST );
		// phpcs:enable
		$email = sanitize_email( (string) ( $p['email'] ?? '' ) );
		$this->clients->update(
			(int) $id,
			array(
				'name'      => sanitize_text_field( (string) ( $p['name'] ?? '' ) ),
				'email'     => $email ? strtolower( $email ) : ( '' === trim( (string) ( $p['email'] ?? '' ) ) ? '' : $c['email'] ),
				'instagram' => InstagramHandle::normalize( (string) ( $p['instagram'] ?? '' ) ),
				'phone'     => sanitize_text_field( (string) ( $p['phone'] ?? '' ) ),
				'lang'      => sanitize_key( (string) ( $p['lang'] ?? '' ) ),
				'source'    => sanitize_text_field( (string) ( $p['source'] ?? '' ) ),
				'notes'     => sanitize_textarea_field( (string) ( $p['notes'] ?? '' ) ),
			)
		);
		$stage = sanitize_key( (string) ( $p['stage'] ?? '' ) );
		$this->journal->set_stage( (int) $id, (string) $stage, (string) ( 'lost' === $stage ? sanitize_text_field( (string) ( $p['lost_reason'] ?? '' ) ) : '' ) );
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
		if ( ! $this->clients->find( (int) $id ) || '' === trim( $body ) ) {
			self::back( $id, '' );
		}
		$extra = array();
		$due   = self::due( (string) ( $p['due'] ?? '' ) );
		if ( 'task' === $type && '' !== $due ) {
			$extra['due'] = $due;
		}
		$this->journal->add_event( (int) $id, (string) $type, (string) $body, (array) $extra );
		if ( ! empty( $p['touch'] ) && 'task' !== $type ) {
			$this->clients->update( (int) $id, array( 'last_contact' => $this->journal->now() ) );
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
		$c   = $cid ? $this->clients->find( (int) $cid ) : null;
		if ( $c ) {
			echo '<a href="' . esc_url( Digest::client_url( (int) $cid ) ) . '">' . esc_html__( 'card', 'shootbook' ) . '</a><br>' . $this->markup->stage_badge( (string) $c['stage'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bkb_crm_stage_badge() escapes.
		}
	}

	/**
	 * The Client box on the request screen.
	 *
	 * @param WP_Post $post The request.
	 */
	public function request_box( WP_Post $post ): void {
		$cid = (int) get_post_meta( $post->ID, '_bkb_client', true );
		if ( ! $cid || ! $this->clients->find( (int) $cid ) ) {
			return;
		}
		add_meta_box(
			'bkb_client',
			__( 'Client', 'shootbook' ),
			function () use ( $cid ): void {
				$c = $this->clients->find( (int) $cid );
				if ( ! $c ) {
					return;
				}
				echo '<p><b>' . esc_html( $c['name'] ) . '</b><br>' . $this->markup->stage_badge( (string) $c['stage'] ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bkb_crm_stage_badge() escapes.
				echo '<p>' . esc_html__( 'Source:', 'shootbook' ) . ' ' . esc_html( $c['source'] ? $c['source'] : '—' ) . '</p>';
				echo '<p><a class="button" href="' . esc_url( Digest::client_url( (int) $cid ) ) . '">' . esc_html__( 'Open the card', 'shootbook' ) . '</a></p>';
			},
			'bk_booking',
			'side'
		);
	}
}
