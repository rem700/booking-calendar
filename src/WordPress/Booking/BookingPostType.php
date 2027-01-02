<?php
/**
 * Requests as posts.
 *
 * @package Shootbook
 */

declare(strict_types=1);

namespace Shootbook\WordPress\Booking;

/**
 * The private post type of the requests and its counters for calendar apps.
 */
final class BookingPostType {

	/**
	 * Registers the post type.
	 */
	public static function register(): void {
		register_post_type(
			'bk_booking',
			array(
				'labels'          => array(
					'name'          => __( 'Requests', 'shootbook' ),
					'singular_name' => __( 'Request', 'shootbook' ),
					'menu_name'     => __( 'Requests', 'shootbook' ),
					'all_items'     => __( 'All requests', 'shootbook' ),
					'edit_item'     => __( 'Request', 'shootbook' ),
					'search_items'  => __( 'Find a request', 'shootbook' ),
					'not_found'     => __( 'No requests yet', 'shootbook' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'menu_position'   => 3,
				'menu_icon'       => 'dashicons-calendar-alt',
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'    => true,
				'show_in_rest'    => false,
			)
		);
	}

	/**
	 * Every change of time or status makes the booking newer for calendar apps.
	 *
	 * @param mixed  $mid Id of the meta row.
	 * @param int    $id  Booking id.
	 * @param string $key Meta key.
	 */
	public static function meta_updated( mixed $mid, int $id, string $key ): void {
		if ( in_array( $key, array( '_bkb_start', '_bkb_status' ), true ) && 'bk_booking' === get_post_type( $id ) ) {
			update_post_meta( $id, '_bkb_seq', (int) get_post_meta( $id, '_bkb_seq', true ) + 1 );
			update_post_meta( $id, '_bkb_moved', time() );
		}
	}
}
