<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- requests storage (private post type) ---------- */

add_action(
	'init',
	function () {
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
);

/** Confirmed requests from a day before $from to $to, as busy intervals array( start, end, 'loc' => location ). */
function bkb_requests_in( $from, $to ) {
	return bkb_service_of( Shootbook\Booking\BookingRepository::class )->busy_between( (int) $from, (int) $to );
}

/* ---------- availability ---------- */

function bkb_ics_urls() {
	return array_filter( array_map( 'trim', explode( "\n", (string) bkb_cfg( 'ics' ) ) ) );
}

function bkb_busy( $from, $to ) {
	$busy = array();
	foreach ( bkb_ics_urls() as $url ) {
		if ( apply_filters( 'bkb_skip_ics', false, $url ) ) {
			continue;
		}
		$busy = array_merge( $busy, bkb_ics_busy( bkb_ics_fetch( $url ), $from, $to ) );
	}
	// The site's own bookings may come back through a calendar that shows them: they are counted as requests below.
	$busy = array_values( array_filter( $busy, fn( $b ) => ! bkb_is_own_event( $b['uid'] ?? '' ) ) );
	return apply_filters( 'bkb_busy', array_merge( $busy, bkb_requests_in( $from, $to ) ), $from, $to );
}

/**
 * Whether [$s, $e) can take one more booking.
 *
 * Calendar events and intervals added through the bkb_busy filter block every location.
 * Requests block every location too, unless locations are booked separately: then only
 * requests in $loc count (and requests without a location), up to the location's capacity.
 */
function bkb_is_free( $s, $e, $busy, $loc = '' ) {
	return bkb_service_of( Shootbook\Schedule\Slots::class )->is_free( (int) $s, (int) $e, array_values( (array) $busy ), (string) $loc );
}

/** The largest number of intervals that overlap at one moment. */
function bkb_max_overlap( $list ) {
	return Shootbook\Schedule\Availability::max_overlap( Shootbook\Schedule\Slots::intervals( array_values( (array) $list ) ) );
}

function bkb_at( DateTime $d, $hours ) {
	return Shootbook\Schedule\SlotFinder::at( DateTimeImmutable::createFromMutable( $d ), (float) $hours );
}

/** Free start times for a month: array( 'Y-m-d' => array( 'H:i', … ) ). */
function bkb_month_slots( $ym, $hours, $loc = '' ) {
	return bkb_service_of( Shootbook\Schedule\Slots::class )->month( (string) $ym, (float) $hours, (string) $loc );
}

/* ---------- price ---------- */

/**
 * The price of a booking from the prices in the settings, or null when neither the package nor the chosen service has one.
 * A package with a price replaces the price per hour; options are added on top in both cases.
 * Price rules change the price by the day, the time, the location and the length (PriceCalculator).
 * Then the price shown in the form, if any, comes from a script on the site (bkb.setPrice).
 *
 * @param string $date     The day, YYYY-MM-DD, or ''.
 * @param string $time     The start, HH:MM, or '' when the request has no time.
 * @param string $location Location id, or ''.
 */
function bkb_price_amount( $service, $hours, $opts, $pack = '', $date = '', $time = '', $location = '' ) {
	$amount = Shootbook\Pricing\PriceCalculator::from_config( (array) bkb_cfg() )->amount( (string) $service, (float) $hours, (array) $opts, (string) $pack, (string) $date, (string) $time, (string) $location );
	return apply_filters( 'bkb_price', $amount, $service, $hours, $opts, (string) $pack, (string) $date, (string) $time, (string) $location );
}

/** 1 234 €, € 1 234 or 1 234.50 €, with the site's number format. */
function bkb_format_price( $amount ) {
	$p   = (array) bkb_cfg( 'price' );
	$num = number_format_i18n( $amount, floor( $amount ) == $amount ? 0 : 2 ); // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
	$cur = (string) ( $p['currency'] ?? '' );
	if ( '' === $cur ) {
		return $num;
	}
	return ! empty( $p['before'] ) ? $cur . "\u{00A0}" . $num : $num . "\u{00A0}" . $cur;
}

/* ---------- sending a request (REST routes: Shootbook\\Http) ---------- */

/** A database lock shared by all PHP processes of the site; waits up to 10 seconds. */
function bkb_lock() {
	return bkb_service_of( Shootbook\Booking\Lock::class )->acquire();
}

function bkb_unlock() {
	bkb_service_of( Shootbook\Booking\Lock::class )->release();
}

function bkb_clean( $v, $max = 200 ) {
	return mb_substr( trim( sanitize_text_field( (string) $v ) ), 0, $max );
}

/** POST /bk-booking/v1/request. */
function bkb_handle_request( WP_REST_Request $r ) {
	return Shootbook\WordPress\WordPressRoutes::answer( bkb_service_of( Shootbook\Http\RequestController::class )->handle( Shootbook\WordPress\WordPressRoutes::request( $r ) ) );
}

/**
 * Adds an address of the plugin's API under /bk-booking/v1/ (Shootbook\Core\Api\Routes). Call it on "rest_api_init".
 *
 * @param string   $method     GET or POST.
 * @param string   $path       Like "/feed".
 * @param callable $handler    Gets a Shootbook\Core\Api\ApiRequest, returns a Shootbook\Core\Api\ApiResponse.
 * @param string   $capability The capability the user needs; '' for everybody.
 */
function bkb_api_route( $method, $path, $handler, $capability = '' ): void {
	bkb_service_of( Shootbook\Core\Api\Routes::class )->add( (string) $method, (string) $path, $handler, (string) $capability );
}

/* ---------- a request as an array (also reads requests saved by version 1) ---------- */

function bkb_get( $id ) {
	return bkb_service_of( Shootbook\Booking\BookingRepository::class )->get( (int) $id );
}

/** Lines describing the booking, in a language: array( array( label, value ), … ). */
function bkb_summary_lines( $b, $lang, $with_contact = false ) {
	$t       = bkb_t( $lang );
	$tz      = wp_timezone();
	$prep    = (int) bkb_cfg( 'schedule' )['prep'];
	$lines   = array();
	$lines[] = array( $t['f_date'], bkb_is_flex( $b ) ? wp_date( 'd.m.Y', (int) $b['start'], $tz ) . ', ' . $t['time_open'] : wp_date( 'd.m.Y', (int) $b['start'], $tz ) . ', ' . wp_date( 'H:i', (int) $b['start'], $tz ) . '–' . wp_date( 'H:i', (int) $b['end'], $tz ) );
	if ( '' !== (string) $b['service'] ) {
		$lines[] = array( $t['service'], bkb_service_label( $b['service'], $lang ) );
	}
	if ( '' !== (string) $b['location'] ) {
		$lines[] = array( $t['location'], bkb_location_label( $b['location'], $lang ) );
	}
	$dur = bkb_fmt_hours( $b['hours'], $t );
	if ( $prep ) {
		$dur .= ' (' . bkb_fill( $t['prep_short'], array( 'prep' => bkb_fmt_minutes( $prep, $t ) ) ) . ')';
	}
	if ( '' !== (string) ( $b['pack'] ?? '' ) ) {
		$lines[] = array( $t['package'], bkb_package_label( $b['pack'], $lang ) );
	}
	$lines[] = array( $t['duration'], $dur );
	$yes     = array();
	foreach ( (array) bkb_cfg( 'options' ) as $o ) {
		if ( ! isset( $b['opts'][ $o['id'] ] ) ) {
			continue;
		}
		$v = $b['opts'][ $o['id'] ];
		if ( 'choice' === $o['type'] ) {
			$ch = bkb_find( $o['choices'], $v );
			if ( $ch ) {
				$lines[] = array( bkb_l( $o['label'], $lang, $o['id'] ), bkb_l( $ch['label'], $lang, $ch['id'] ) );
			}
		} elseif ( '1' === (string) $v ) {
			$yes[] = bkb_l( $o['label'], $lang, $o['id'] );
		}
	}
	if ( $yes ) {
		$lines[] = array( $t['options'], implode( ', ', $yes ) );
	}
	if ( '' !== (string) $b['price'] ) {
		$lines[] = array( $t['price'], $b['price'] );
	}
	if ( $with_contact ) {
		$own     = (array) bkb_form( (string) ( $b['form'] ?? '' ) )['fields'];
		$lines[] = array( $t['name'], $b['name'] );
		$lines[] = array( $t['email'], $b['email'] );
		if ( $b['phone'] ) {
			$lines[] = array( bkb_field_label( $own, 'phone', $lang, $t['phone'] ), $b['phone'] );
		}
		if ( $b['slang'] ) {
			$lines[] = array( bkb_field_label( $own, 'slang', $lang, $t['session_lang'] ), bkb_slang_label( $b['slang'], $lang, (string) ( $b['form'] ?? '' ) ) );
		}
		if ( $b['details'] ) {
			$lines[] = array( bkb_field_label( $own, 'details', $lang, $t['details'] ), $b['details'] );
		}
		$extra = (array) ( $b['extra'] ?? array() );
		foreach ( (array) ( $own['custom'] ?? array() ) as $f ) {
			$v = (string) ( $extra[ $f['id'] ] ?? '' );
			if ( '' === $v ) {
				continue;
			}
			if ( 'check' === $f['type'] ) {
				$v = $t['yes'];
			} elseif ( in_array( $f['type'], bkb_choice_types(), true ) ) {
				$names = array();
				foreach ( 'multi' === $f['type'] ? explode( ',', $v ) : array( $v ) as $id ) {
					$ch      = bkb_find( $f['choices'], $id );
					$names[] = $ch ? bkb_l( $ch['label'], $lang, $id ) : $id;
				}
				$v = implode( ', ', $names );
			} elseif ( 'date' === $f['type'] ) {
				$v = implode( '.', array_reverse( explode( '-', $v ) ) );
			}
			$lines[] = array( bkb_l( $f['label'], $lang, (string) $f['id'] ), $v );
		}
	}
	return apply_filters( 'bkb_summary_lines', $lines, $b, $lang, $with_contact );
}

/**
 * The name of a field in a language: the form's own one, or the usual text.
 *
 * @param array<string, mixed> $fields  The fields of the form.
 * @param string               $name    phone, slang, details…
 * @param string               $lang    The language.
 * @param string               $usual   The usual text.
 */
function bkb_field_label( $fields, $name, $lang, $usual ): string {
	$own = bkb_l( $fields[ $name ]['label'] ?? array(), $lang );
	if ( '' !== $own ) {
		return $own;
	}
	// "Phone (optional)" without the brackets when the form requires it.
	return empty( $fields[ $name ]['required'] ) || 'details' === $name ? $usual : (string) preg_replace( '/\s*\([^)]*\)\s*$/u', '', $usual );
}

/**
 * The fields of a form in their order, as its script draws them.
 *
 * @param array<string, mixed> $f    The fields of the form.
 * @param array<string, mixed> $t    The texts of the form.
 * @param string               $lang The language.
 * @return list<array<string, mixed>>
 */
function bkb_front_fields( $f, $t, $lang ): array {
	$usual = array(
		'name'    => $t['name'],
		'email'   => $t['email'],
		'phone'   => $t['phone'],
		'slang'   => $t['session_lang'],
		'details' => $t['details'],
		'message' => $t['msg'],
	);
	$own   = array();
	foreach ( (array) ( $f['custom'] ?? array() ) as $x ) {
		$own[ 'x-' . $x['id'] ] = $x;
	}
	$out = array();
	foreach ( Shootbook\Form\Layout::fields( $f ) as $name ) {
		$x     = (array) ( $own[ $name ] ?? $f[ $name ] ?? array() );
		$out[] = array(
			'name'        => $name,
			'label'       => isset( $own[ $name ] ) ? bkb_l( $x['label'], $lang, 'note' === $x['type'] ? '' : (string) $x['id'] ) : bkb_field_label( $f, $name, $lang, $usual[ $name ] ),
			'placeholder' => bkb_l( $x['placeholder'] ?? array(), $lang ),
			'help'        => bkb_l( $x['help'] ?? array(), $lang ),
			'width'       => Shootbook\Form\Layout::width( $x['width'] ?? '', $name ),
			'required'    => in_array( $name, array( 'name', 'email' ), true ) || ! empty( $x['required'] ),
		);
	}
	return $out;
}

/**
 * The first and the last day a request may ask for, YYYY-MM-DD, by the lead and horizon days.
 *
 * @return array{0: string, 1: string}
 */
function bkb_request_days(): array {
	$sch   = (array) bkb_cfg( 'schedule' );
	$today = new DateTimeImmutable( 'today', wp_timezone() );
	return array(
		$today->modify( '+' . (int) $sch['lead_days'] . ' days' )->format( 'Y-m-d' ),
		$today->modify( '+' . (int) $sch['horizon_days'] . ' days' )->format( 'Y-m-d' ),
	);
}

/**
 * A request sent without a time (layout "request"), whose time the owner has not set yet.
 *
 * @param mixed $b The booking.
 */
function bkb_is_flex( $b ): bool {
	return is_array( $b ) && ! empty( $b['flex'] ) && '' === (string) ( $b['time'] ?? '' );
}

/**
 * The name of a session language in a language of the site.
 *
 * @param mixed $form The code of the booking's form.
 */
function bkb_slang_label( $id, $lang, $form = '' ) {
	$c = bkb_find( bkb_form( $form )['fields']['slang']['choices'] ?? array(), $id );
	return $c ? bkb_l( $c['label'], $lang, $id ) : $id;
}

function bkb_summary( $b, $lang, $with_contact = false ) {
	return implode( "\n", array_map( fn( $l ) => $l[0] . ': ' . $l[1], bkb_summary_lines( $b, $lang, $with_contact ) ) );
}

/* ---------- calendar links ---------- */

function bkb_gcal_url( $title, $b, $details ) {
	$fmt = fn( $ts ) => gmdate( 'Ymd\THis\Z', (int) $ts );
	$loc = bkb_location( $b['location'] );
	return 'https://calendar.google.com/calendar/render?action=TEMPLATE&text=' . rawurlencode( $title ) . '&dates=' . $fmt( $b['start'] ) . '/' . $fmt( $b['end'] ) . '&details=' . rawurlencode( $details ) . '&location=' . rawurlencode( $loc['address'] ?? '' );
}

function bkb_gcal_client( $b, $lang ) {
	$svc = $b['service'] ? ' — ' . bkb_service_label( $b['service'], $lang ) : '';
	$c   = trim( bkb_cfg( 'contact' ) . "\n" . bkb_reply_to() );
	return bkb_gcal_url( bkb_site_name() . $svc, $b, bkb_summary( $b, $lang ) . "\n\n" . $c );
}

/** The title of a booking in the team's calendar. */
function bkb_gcal_title( $b ) {
	$svc = $b['service'] ? bkb_service_label( $b['service'], bkb_admin_lang() ) . ' — ' : '';
	return bkb_site_name() . ': ' . $svc . $b['name'];
}

/** The text of a booking in the team's calendar: the details, the message and a link to the request. */
function bkb_gcal_text( $b ) {
	return bkb_summary( $b, bkb_admin_lang(), true )
		. ( '' !== (string) $b['msg'] ? "\n\n" . __( 'Message:', 'shootbook' ) . "\n" . $b['msg'] : '' )
		. "\n\n" . admin_url( 'post.php?post=' . (int) $b['id'] . '&action=edit' );
}

function bkb_gcal_link( $b ) {
	return bkb_gcal_url( bkb_gcal_title( $b ), $b, bkb_summary( $b, bkb_admin_lang(), true ) );
}

/* ---------- emails ---------- */

/**
 * Sends an e-mail of the plugin through Shootbook\Core\Mail\Mailer: wp_mail() on WordPress.
 *
 * @param string|string[] $to          One address or several.
 * @param string          $subject     Subject.
 * @param string          $body        Text.
 * @param string[]        $headers     Extra headers, such as Reply-To.
 * @param string[]        $attachments Full paths of the files.
 */
function bkb_send_mail( $to, $subject, $body, $headers = array(), $attachments = array() ): bool {
	return bkb_service_of( Shootbook\Core\Mail\Mailer::class )->send( new Shootbook\Core\Mail\Email( is_array( $to ) ? array_values( array_map( 'strval', $to ) ) : (string) $to, (string) $subject, (string) $body, array_values( (array) $headers ), array_values( (array) $attachments ) ) );
}

/**
 * A request to another server through Shootbook\Core\Http\HttpClient: wp_remote_request() on WordPress.
 *
 * @param Shootbook\Core\Http\HttpRequest $request The request.
 * @return Shootbook\Core\Http\HttpResponse|WP_Error The answer, or WP_Error when there is none.
 */
function bkb_http( Shootbook\Core\Http\HttpRequest $request ) {
	try {
		return bkb_service_of( Shootbook\Core\Http\HttpClient::class )->send( $request );
	} catch ( Shootbook\Core\Http\HttpError $e ) {
		return new WP_Error( $e->reason, $e->getMessage() );
	}
}

/**
 * Keeps a recurring task scheduled while it is needed (Shootbook\Core\Tasks\RecurringTasks).
 *
 * @param string $hook       The task's action.
 * @param string $recurrence hourly or daily.
 * @param int    $delay      Seconds from now to the first run.
 * @param bool   $needed     Whether the task should run.
 */
function bkb_task_keep( $hook, $recurrence, $delay, $needed = true ): void {
	bkb_service_of( Shootbook\Core\Tasks\RecurringTasks::class )->keep( (string) $hook, (string) $recurrence, (int) $delay, (bool) $needed );
}

function bkb_mail_team( $id ) {
	$b    = bkb_get( $id );
	$tz   = wp_timezone();
	$body = __( 'New request', 'shootbook' ) . "\n\n"
		. bkb_summary( $b, bkb_admin_lang(), true ) . "\n\n"
		. ( $b['msg'] ? __( 'Message:', 'shootbook' ) . "\n" . $b['msg'] . "\n\n" : '' )
		. __( 'Confirm or decline:', 'shootbook' ) . ' ' . admin_url( 'post.php?post=' . $id . '&action=edit' ) . "\n"
		. __( 'Add to Google Calendar:', 'shootbook' ) . ' ' . bkb_gcal_link( $b ) . "\n\n"
		. __( 'The time is shown as busy on the site until the request is declined.', 'shootbook' ) . "\n";
	$svc  = $b['service'] ? bkb_service_label( $b['service'], bkb_admin_lang() ) . ', ' : '';
	return bkb_send_mail(
		bkb_notify_emails(),
		__( 'New request:', 'shootbook' ) . ' ' . $svc . wp_date( 'j.m H:i', (int) $b['start'], $tz ) . ' — ' . $b['name'],
		$body,
		array( 'Reply-To: ' . $b['name'] . ' <' . $b['email'] . '>' )
	);
}

function bkb_mail_client( $id, $type ) {
	$b    = bkb_get( $id );
	$lang = in_array( $b['ui'], bkb_langs(), true ) ? $b['ui'] : bkb_langs()[0];
	$t    = bkb_t( $lang );
	$loc  = bkb_location( $b['location'] );
	$vars = array(
		'name'      => $b['name'],
		'summary'   => bkb_summary( $b, $lang ),
		'where'     => ! empty( $loc['address'] ) ? bkb_fill( $t['m_where'], array( 'address' => $loc['address'] ) ) : '',
		'calendar'  => bkb_fill( $t['m_gcal'], array( 'url' => bkb_gcal_client( $b, $lang ) ) ),
		'book_url'  => $b['page'] ? $b['page'] : home_url( '/' ),
		'site'      => bkb_site_name(),
		'signature' => '' !== trim( (string) bkb_cfg( 'signature' ) ) ? (string) bkb_cfg( 'signature' ) : bkb_site_name(),
	);
	$map  = array(
		'ack'       => 'm_ack',
		'confirmed' => 'm_conf',
		'declined'  => 'm_decl',
		'reminder'  => 'm_rem',
	);
	$k    = $map[ $type ] ?? 'm_ack';
	$subj = bkb_fill( $t[ $k . '_subj' ], $vars );
	$body = bkb_fill( $t[ $k ], $vars );
	$file = bkb_client_ics_file( $id, $type, $lang );
	$ok   = bkb_send_mail( $b['email'], $subj, $body, array( 'Reply-To: ' . bkb_site_name() . ' <' . bkb_reply_to() . '>' ), $file ? array( $file ) : array() );
	bkb_client_ics_cleanup( $file );
	return $ok;
}

/* Site e-mails go out from the sender address in the settings instead of wordpress@… */
add_filter(
	'wp_mail_from',
	function ( $from ) {
		$f = (string) bkb_cfg( 'from' );
		return ( is_email( $f ) && 0 === strpos( (string) $from, 'wordpress@' ) ) ? $f : $from;
	}
);

add_action(
	'phpmailer_init',
	function ( $m ) {
		$f = (string) bkb_cfg( 'from' );
		if ( is_email( $f ) && $m->From === $f && '' === (string) $m->Sender ) {
			$m->Sender = $f; // Bounces and SPF checks use the same domain as the sender.
		}
	}
);

add_filter(
	'wp_mail_from_name',
	function ( $name ) {
		return 'WordPress' === $name ? bkb_site_name() : $name;
	}
);

/* ---------- front end ---------- */

function bkb_privacy_url( $lang ) {
	$own = (string) ( bkb_cfg( 'privacy' )[ $lang ] ?? '' );
	if ( '' !== $own ) {
		return $own;
	}
	$pid = (int) get_option( 'wp_page_for_privacy_policy' );
	if ( $pid && function_exists( 'pll_get_post' ) && function_exists( 'pll_current_language' ) ) {
		$tr = pll_get_post( $pid, pll_current_language( 'slug' ) );
		if ( $tr ) {
			return get_permalink( $tr );
		}
	}
	return get_privacy_policy_url();
}

/**
 * Everything the form needs, in the page language.
 *
 * @param mixed $form The code of the form, '' for the main one.
 */
function bkb_front_config( $lang, $form = '' ) {
	$t  = bkb_t( $lang );
	$c  = bkb_cfg();
	$fm = bkb_form( $form );
	// The texts only this form has.
	$t = array_merge( $t, array_filter( (array) ( $fm['texts'][ $lang ] ?? array() ), 'is_string' ) );
	// The form's own button text, if it has one in this language.
	$own_submit = trim( (string) ( $fm['style']['submit'][ $lang ] ?? '' ) );
	if ( '' !== $own_submit ) {
		$t['submit'] = $own_submit;
	}
	$lab  = fn( $x ) => array(
		'id'     => (string) $x['id'],
		'label'  => bkb_l( $x['label'] ?? array(), $lang, (string) $x['id'] ),
		'labels' => (array) ( $x['label'] ?? array() ),
	);
	// A service or a location with what its card shows.
	$card = fn( $x ) => $lab( $x ) + array(
		'desc'  => bkb_l( $x['desc'] ?? array(), $lang ),
		'image' => (string) ( $x['image'] ?? '' ),
	);
	$look = Shootbook\Form\Look::clean( (array) $fm['style'] );
	$opts = array();
	foreach ( bkb_form_items( $fm, 'options', $c['options'] ) as $o ) {
		$opts[] = array_merge(
			$lab( $o ),
			array(
				'type'      => $o['type'],
				'note'      => bkb_l( $o['note'] ?? array(), $lang ),
				'default'   => (string) $o['default'],
				'locations' => array_values( (array) $o['locations'] ),
				'choices'   => array_map(
					fn( $ch ) => $lab( $ch ) + array( 'price' => (float) ( $ch['price'] ?? 0 ) ),
					(array) $o['choices']
				),
				'price'     => (float) ( $o['price'] ?? 0 ),
				'per_hour'  => ! empty( $o['per_hour'] ),
			)
		);
	}
	$f      = (array) $fm['fields'];
	$slangs = array();
	foreach ( (array) ( $f['slang']['choices'] ?? array() ) as $ch ) {
		if ( ! in_array( $lang, (array) ( $ch['hide'] ?? array() ), true ) ) {
			$slangs[] = $lab( $ch );
		}
	}
	$ids = array_column( $slangs, 'id' );
	return array(
		'lang'      => $lang,
		'form'      => $fm['id'],
		'layout'    => $fm['layout'],
		'theme'     => $look['theme'],
		'sections'  => $fm['sections'],
		'rows'      => $fm['rows'],
		'choices'   => $look['choices'],
		'showPrice' => $look['price'],
		'thanks'    => (string) ( $fm['thanks'][ $lang ] ?? '' ),
		'days'      => 'request' === $fm['layout'] ? bkb_request_days() : null,
		'api'       => esc_url_raw( rest_url( 'bk-booking/v1/' ) ),
		't'         => $t,
		'privacy'   => bkb_privacy_url( $lang ),
		'services'  => array_map( fn( $s ) => $card( $s ) + array( 'price' => (float) ( $s['price'] ?? 0 ) ), bkb_form_items( $fm, 'services', $c['services'] ) ),
		'money'     => array(
			'currency' => (string) ( $c['price']['currency'] ?? '' ),
			'before'   => ! empty( $c['price']['before'] ),
			'dec'      => $GLOBALS['wp_locale']->number_format['decimal_point'] ?? '.',
			'thou'     => $GLOBALS['wp_locale']->number_format['thousands_sep'] ?? ' ',
		),
		'locations' => array_map( $card, bkb_form_items( $fm, 'locations', $c['locations'] ) ),
		'packages'  => array_map(
			fn( $x ) => $lab( $x ) + array(
				'hours'     => (float) $x['hours'],
				'price'     => (float) ( $x['price'] ?? 0 ),
				'locations' => array_values( (array) ( $x['locations'] ?? array() ) ),
			),
			bkb_form_items( $fm, 'packages', $c['packages'] )
		),
		'options'   => $opts,
		'rules'     => array_map( fn( $r ) => array_diff_key( $r, array( 'name' => 1 ) ), (array) ( $c['price_rules'] ?? array() ) ),
		'durations' => bkb_durations(),
		'duration'  => bkb_valid_duration( $c['schedule']['default_duration'] ) ?? bkb_durations()[0],
		'prep'      => (int) $c['schedule']['prep'],
		'fields'    => array(
			'phone'   => ! empty( $f['phone']['on'] ),
			'details' => array(
				'on'          => ! empty( $f['details']['on'] ),
				'required'    => ! empty( $f['details']['required'] ),
				'label'       => bkb_l( $f['details']['label'] ?? array(), $lang, $t['details'] ),
				'placeholder' => bkb_l( $f['details']['placeholder'] ?? array(), $lang ),
			),
			'message' => ! empty( $f['message']['on'] ),
			'slang'   => ! empty( $f['slang']['on'] ) && $slangs ? $slangs : array(),
			'custom'  => array_map(
				fn( $x ) => array(
					'id'          => (string) $x['id'],
					'type'        => (string) $x['type'],
					'label'       => bkb_l( $x['label'], $lang, (string) $x['id'] ),
					'placeholder' => bkb_l( $x['placeholder'], $lang ),
					'required'    => ! empty( $x['required'] ),
					'choices'     => array_map( $lab, (array) $x['choices'] ),
					'services'    => (array) ( $x['services'] ?? array() ),
					'locations'   => (array) ( $x['locations'] ?? array() ),
				),
				(array) ( $f['custom'] ?? array() )
			),
			'list'    => bkb_front_fields( $f, $t, $lang ),
		),
		'slang'     => in_array( $lang, $ids, true ) ? $lang : ( in_array( 'en', $ids, true ) ? 'en' : ( $ids[0] ?? '' ) ),
	);
}

/**
 * The colors, fonts and corners of a form with the classic look as CSS variables for its style
 * attribute. The other looks have theirs in bkb_style_css().
 *
 * @param mixed $form The code of the form.
 */
function bkb_style_attr( $form = '' ) {
	$s   = (array) apply_filters( 'bkb_style', (array) bkb_form( $form )['style'], bkb_form( $form )['id'] );
	$css = '--ink:' . $s['ink'] . ';--cream:' . $s['paper'] . ';--gold:' . $s['accent'] . ';';
	if ( ! empty( $s['heading_font'] ) ) {
		$css .= '--bkb-head:' . $s['heading_font'] . ';';
	}
	if ( ! empty( $s['body_font'] ) ) {
		$css .= '--bkb-body:' . $s['body_font'] . ';';
	}
	if ( is_numeric( $s['radius'] ?? '' ) ) {
		$css .= '--bkb-r:' . (int) $s['radius'] . 'px;--bkb-rb:' . (int) $s['radius'] . 'px;';
	}
	return $css;
}

/**
 * The CSS variables of a form with the neutral look or without one.
 *
 * @param mixed $form The code of the form.
 */
function bkb_style_css( $form = '' ): string {
	$f = bkb_form( $form );
	return str_replace( '<', '', Shootbook\Form\Look::css( (array) apply_filters( 'bkb_style', (array) $f['style'], $f['id'] ), $f['id'] ) );
}

/**
 * The stylesheets of a look. The handle of the last one is always "bk-booking".
 *
 * @param string $theme classic, neutral or bare.
 */
function bkb_enqueue_look( string $theme ): void {
	if ( 'classic' === $theme ) {
		wp_enqueue_style( 'bk-booking', BKB_URL . 'assets/booking.css', array(), BKB_VER );
		return;
	}
	if ( 'bare' === $theme ) {
		wp_enqueue_style( 'bk-booking', BKB_URL . 'assets/booking-base.css', array(), BKB_VER );
		return;
	}
	wp_enqueue_style( 'bk-booking-base', BKB_URL . 'assets/booking-base.css', array(), BKB_VER );
	wp_enqueue_style( 'bk-booking', BKB_URL . 'assets/booking-neutral.css', array( 'bk-booking-base' ), BKB_VER );
}

function bkb_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'lang' => '',
			'form' => '',
		),
		$atts
	);
	$lang = bkb_page_lang( (string) $atts['lang'] );
	$form = bkb_form( (string) $atts['form'] )['id'];
	$t    = bkb_t( $lang );
	Shootbook\WordPress\Scripts::enqueue( 'bk-booking', 'booking' );
	wp_add_inline_script( 'bk-booking', 'window.BKB=' . wp_json_encode( apply_filters( 'bkb_front_config', bkb_front_config( $lang, $form ), $lang, $form ) ) . ';', 'before' );
	do_action( 'bkb_enqueue', $lang );
	$st    = (array) bkb_form( $form )['style'];
	$theme = Shootbook\Form\Look::clean( $st )['theme'];
	bkb_enqueue_look( $theme );
	$cls   = implode( ' ', array_merge( array( 'bkb' ), Shootbook\Form\Look::classes( $st ) ) );
	$attr  = 'classic' === $theme
		? ' style="' . esc_attr( bkb_style_attr( $form ) ) . '"'
		: ' data-scheme="' . esc_attr( Shootbook\Form\Look::clean( $st )['scheme'] ) . '"';
	$css   = 'classic' === $theme ? '' : '<style id="bkb-look-' . esc_attr( $form ) . '">' . bkb_style_css( $form ) . '</style>';
	$own   = '' !== (string) ( $st['css'] ?? '' ) ? '<style id="bkb-css-' . esc_attr( $form ) . '">' . str_replace( '<', '', (string) $st['css'] ) . '</style>' : '';
	return $css . '<div class="' . esc_attr( $cls ) . '" id="bkb" data-lang="' . esc_attr( $lang ) . '" data-form="' . esc_attr( $form ) . '"' . $attr . '><p class="bkb-loading">' . esc_html( $t['loading'] ) . '</p></div>' . $own;
}
add_shortcode( 'bk_booking', 'bkb_shortcode' );
add_shortcode( 'booking_calendar', 'bkb_shortcode' );

/* ---------- retention ---------- */

add_action(
	'bkb_cleanup',
	function () {
		$ids = get_posts(
			array(
				'post_type'      => 'bk_booking',
				'post_status'    => 'any',
				'posts_per_page' => 100,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => '_bkb_end',
						'value'   => time() - DAY_IN_SECONDS * (int) bkb_cfg( 'retention_days' ),
						'compare' => '<',
						'type'    => 'NUMERIC',
					),
				),
			)
		);
		foreach ( $ids as $id ) {
			wp_delete_post( $id, true );
		}
	}
);

/* ---------- reminder the day before a confirmed booking ---------- */

add_action(
	'bkb_remind',
	function () {
		if ( ! bkb_cfg( 'reminder' ) ) {
			return;
		}
		$ids = get_posts(
			array(
				'post_type'      => 'bk_booking',
				'post_status'    => 'any',
				'posts_per_page' => 50,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
			'key'   => '_bkb_status',
			'value' => 'confirmed',
				),
					array(
				'key'     => '_bkb_start',
				'value'   => array( time() + 12 * HOUR_IN_SECONDS, time() + 30 * HOUR_IN_SECONDS ),
				'compare' => 'BETWEEN',
				'type'    => 'NUMERIC',
				),
					array(
				'key'     => '_bkb_reminded',
				'compare' => 'NOT EXISTS',
				),
				),
			)
		);
		foreach ( $ids as $id ) {
			update_post_meta( $id, '_bkb_reminded', time() );
			bkb_mail_client( $id, 'reminder' );
		}
	}
);

add_action(
	'init',
	function () {
		bkb_task_keep( 'bkb_cleanup', 'daily', HOUR_IN_SECONDS );
		bkb_task_keep( 'bkb_remind', 'hourly', 300 );
	}
);
