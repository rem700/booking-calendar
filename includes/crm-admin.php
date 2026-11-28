<?php
/**
 * Clients screens in WP admin: list with stages and tasks, client card, report by source.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/*
 * The pages are Shootbook\WordPress\Admin\ClientsScreen, their HTML is in templates/admin/crm/.
 * The functions below stay for add-ons.
 */

function bkb_crm_stage_badge( $s ) {
	return '<span class="bkb-stage bkb-stage-' . esc_attr( $s ) . '">' . esc_html( bkb_crm_stage_label( $s ) ) . '</span>';
}

function bkb_crm_action_url( $action, $args = array() ) {
	return wp_nonce_url( add_query_arg( array_merge( array( 'action' => $action ), $args ), admin_url( 'admin-post.php' ) ), $action );
}

/* ---------- list ---------- */

function bkb_crm_page() {
	bkb_service_of( Shootbook\WordPress\Admin\ClientsScreen::class )->page();
}

function bkb_crm_notice() {
	$m = Shootbook\WordPress\Admin\ClientsScreen::notice();
	if ( '' !== $m ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $m ) . '</p></div>';
	}
}

/* ---------- client card ---------- */

function bkb_crm_event_label( $type ) {
	$m = array(
		'request' => __( 'Request', 'shootbook' ),
		'status'  => __( 'Answer to the request', 'shootbook' ),
		'stage'   => __( 'Stage', 'shootbook' ),
		'note'    => __( 'Note', 'shootbook' ),
		'task'    => __( 'Task', 'shootbook' ),
		'mail'    => __( 'E-mail', 'shootbook' ),
		'message' => __( 'Message', 'shootbook' ),
	);
	/** Filters the name of a history entry type, for types added by other plugins. */
	return apply_filters( 'bkb_crm_event_label', $m[ $type ] ?? $type, $type );
}

function bkb_crm_card( $id ) {
	bkb_service_of( Shootbook\WordPress\Admin\ClientsScreen::class )->card( (int) $id );
}

/* ---------- actions ---------- */

function bkb_crm_back( $id, $msg ) {
	Shootbook\WordPress\Admin\ClientsScreen::back( (int) $id, (string) $msg );
}

/* ---------- report ---------- */

function bkb_crm_report_page() {
	bkb_service_of( Shootbook\WordPress\Admin\ClientsScreen::class )->report();
}

/* ---------- contacts and manual requests (Instagram, phone, in person) ---------- */

function bkb_crm_contacts_html( $c ) {
	$out = array();
	if ( $c['instagram'] ) {
		$out[] = '<a href="' . esc_url( 'https://instagram.com/' . $c['instagram'] ) . '" target="_blank" rel="noopener">@' . esc_html( $c['instagram'] ) . '</a>';
	}
	if ( $c['email'] ) {
		$out[] = '<a href="mailto:' . esc_attr( $c['email'] ) . '">' . esc_html( $c['email'] ) . '</a>';
	}
	if ( $c['phone'] ) {
		$out[] = esc_html( $c['phone'] );
	}
	return implode( '<br>', $out );
}

/** Sources to pick from when a client is added by hand: the standard ones, then the studio's own from the settings. */
function bkb_crm_manual_sources() {
	$list   = array( 'Instagram', 'Facebook', 'WhatsApp', 'Telegram', __( 'Phone', 'shootbook' ), 'E-mail', __( 'In person', 'shootbook' ), __( 'Recommendation', 'shootbook' ) );
	$crm    = (array) bkb_cfg( 'crm' );
	$own    = preg_split( '/\R/', (string) ( $crm['sources'] ?? '' ) );
	$list   = array_merge( $list, array_filter( array_map( 'trim', $own ), 'strlen' ) );
	$list[] = __( 'Other', 'shootbook' );
	return array_values( array_unique( $list ) );
}

function bkb_crm_new_form( $client_id ) {
	bkb_service_of( Shootbook\WordPress\Admin\ClientsScreen::class )->new_form( (int) $client_id );
}
