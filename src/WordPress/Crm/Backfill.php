<?php
/**
 * Clients of older requests.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Crm;

use Shootbook\Crm\CrmJournal;

/**
 * Makes clients for the requests that came before the client list: once, in the admin.
 */
final class Backfill {

	/**
	 * Sets up the service.
	 *
	 * @param CrmJournal $journal History of the clients.
	 */
	public function __construct(
		private readonly CrmJournal $journal
	) {
	}

	/**
	 * Runs once.
	 */
	public function run(): void {
		if ( get_option( 'bkb_crm_backfilled' ) ) {
			return;
		}
		update_option( 'bkb_crm_backfilled', time(), false );
		$ids = get_posts(
			array(
				'post_type'      => 'bk_booking',
				'post_status'    => 'any',
				'posts_per_page' => 1000, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- IDs only, once per site.
				'orderby'        => 'date',
				'order'          => 'ASC',
				'fields'         => 'ids',
				'lang'           => '',
			)
		);
		foreach ( $ids as $id ) {
			if ( ! get_post_meta( $id, '_bkb_client', true ) ) {
				$this->journal->from_booking( $id, true );
			}
		}
	}
}
