<?php
/**
 * Instagram in the admin: the connection page, the Direct box in the client card
 * and the "Send to Direct" button under ready-made replies.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- history entries ---------- */

add_filter(
	'bkb_crm_event_label',
	function ( $label, $type ) {
		if ( 'ig_in' === $type ) {
			return __( 'Instagram, from the client', 'shootbook' );
		}
		if ( 'ig_out' === $type ) {
			return __( 'Instagram, to the client', 'shootbook' );
		}
		return $label;
	},
	10,
	2
);

/*
 * The connection page is Shootbook\WordPress\Admin\InstagramScreen, its HTML is
 * templates/admin/instagram.php. The functions below stay for add-ons.
 */

function bkb_ig_page() {
	bkb_service_of( Shootbook\WordPress\Admin\InstagramScreen::class )->page();
}

function bkb_ig_back( $args ) {
	Shootbook\WordPress\Admin\InstagramScreen::back( (array) $args );
}

/* ---------- the Direct box in the client card ---------- */

add_action(
	'bkb_crm_card_history',
	function ( $c ) {
		if ( ! bkb_ig_connected() ) {
			return;
		}
		$p = bkb_ig_person_by_client( (int) $c['id'] );
		if ( ! $p ) {
			return;
		}
		$until = bkb_ig_window( $p );
		echo '<div class="bkb-ig-box" data-client="' . (int) $c['id'] . '" style="margin:12px 0;padding:10px 12px;border:1px solid #dcdcde;border-radius:6px;background:#f6f7f7">';
		echo '<p style="margin-top:0"><b>' . esc_html__( 'Answer in Instagram Direct', 'shootbook' ) . '</b><br>';
		if ( $until ) {
			/* translators: %s: date and time */
			echo esc_html( sprintf( __( 'You can write until %s, 24 hours after the client’s last message.', 'shootbook' ), wp_date( 'j.m.Y H:i', $until ) ) );
		} else {
			esc_html_e( 'More than 24 hours have passed since the client’s last message. Instagram lets you write only after the client writes again.', 'shootbook' );
		}
		echo '</p>';
		if ( $until ) {
			echo '<textarea class="widefat" rows="3" data-ig-text></textarea>';
			echo '<p style="margin-bottom:0"><button type="button" class="button button-primary" data-ig-send>' . esc_html__( 'Send to Direct', 'shootbook' ) . '</button> <span data-ig-result></span></p>';
		}
		echo '</div>';
		bkb_ig_enqueue();
	}
);

/* ---------- the button under ready-made replies ---------- */

add_action(
	'bkb_reply_actions',
	function ( $client ) {
		if ( ! $client || ! bkb_ig_connected() ) {
			return;
		}
		$p = bkb_ig_person_by_client( (int) $client['id'] );
		if ( ! $p || ! bkb_ig_window( $p ) ) {
			return;
		}
		echo '<button type="button" class="button" data-ig-reply="' . (int) $client['id'] . '">' . esc_html__( 'Send to Direct', 'shootbook' ) . '</button> ';
		bkb_ig_enqueue();
	}
);

function bkb_ig_enqueue() {
	wp_enqueue_script( 'bkb-ig', BKB_URL . 'assets/instagram.js', array( 'wp-i18n' ), BKB_VER, true );
	wp_set_script_translations( 'bkb-ig', 'shootbook', BKB_DIR . 'languages' );
	wp_localize_script(
		'bkb-ig',
		'bkbIg',
		array(
			'ajax'  => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'bkb_ig_send' ),
		)
	);
}

add_action(
	'wp_ajax_bkb_ig_send',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'not allowed', 'shootbook' ) );
		}
		check_ajax_referer( 'bkb_ig_send' );
		$cid  = (int) ( $_POST['client'] ?? 0 );
		$text = trim( sanitize_textarea_field( wp_unslash( $_POST['text'] ?? '' ) ) );
		if ( ! $cid || '' === $text ) {
			wp_send_json_error( __( 'no text', 'shootbook' ) );
		}
		$r = bkb_ig_send( $cid, $text );
		if ( is_wp_error( $r ) ) {
			wp_send_json_error( $r->get_error_message() );
		}
		wp_send_json_success();
	}
);
