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
use Shootbook\WordPress\CrmQueries;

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
	 * @param View       $view    Templates.
	 * @param CrmQueries $queries Lists and counts of the CRM.
	 */
	public function __construct(
		private readonly View $view,
		private readonly CrmQueries $queries
	) {
	}

	/** Adds the menu items and the styles. */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ), 5 );
		add_action( 'admin_enqueue_scripts', array( $this, 'styles' ) );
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
			bkb_crm_new_form( absint( wp_unslash( $_GET['client'] ?? 0 ) ) );
			return;
		}
		if ( ! empty( $_GET['client'] ) ) {
			bkb_crm_card( absint( wp_unslash( $_GET['client'] ) ) );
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
}
