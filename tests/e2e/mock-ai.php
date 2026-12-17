<?php
// Test site only (copy to mu-plugins): answers Claude API calls instead of Anthropic.
// Option bkb_test_ai_state: '' (fine), 'bad_key', 'busy'. Every call is logged in bkb_test_ai_log.
add_filter( 'pre_http_request', function ( $pre, $args, $url ) {
	if ( false === strpos( $url, 'api.anthropic.com' ) ) {
		return $pre;
	}
	$body  = json_decode( (string) ( $args['body'] ?? '' ), true );
	$log   = (array) get_option( 'bkb_test_ai_log', array() );
	$log[] = array( 'url' => $url, 'headers' => $args['headers'] ?? array(), 'body' => $body );
	update_option( 'bkb_test_ai_log', $log, false );
	$reply = static fn ( int $code, array $ans ) => array( 'headers' => array(), 'body' => wp_json_encode( $ans ), 'response' => array( 'code' => $code, 'message' => '' ), 'cookies' => array() );
	$state = (string) get_option( 'bkb_test_ai_state', '' );
	if ( 'bad_key' === $state ) {
		return $reply( 401, array( 'type' => 'error', 'error' => array( 'type' => 'authentication_error', 'message' => 'invalid x-api-key' ) ) );
	}
	if ( 'busy' === $state ) {
		return $reply( 529, array( 'type' => 'error', 'error' => array( 'type' => 'overloaded_error', 'message' => 'Overloaded' ) ) );
	}
	if ( false !== strpos( $url, 'count_tokens' ) ) {
		return $reply( 200, array( 'input_tokens' => 1200 ) );
	}
	$props = $body['output_config']['format']['schema']['properties'] ?? array();
	$enum  = static fn ( string $k ): string => (string) ( $props[ $k ]['enum'][1] ?? '' );
	$text  = wp_json_encode( $body );
	if ( isset( $props['reply'] ) ) {
		$ans = array( 'reply' => 'Hello! Yes, we are free on that day. Mock draft.', 'translation' => 'Здравствуйте! Да, в этот день свободно.' );
	} elseif ( isset( $props['waiting'] ) ) {
		$ans = array( 'summary' => 'Mock summary of the client.', 'waiting' => 'Waiting for the client to choose a time.', 'next' => 'Send two free times.', 'stage' => $enum( 'stage' ), 'task' => 'Call the client', 'due' => wp_date( 'Y-m-d', time() + DAY_IN_SECONDS ) );
	} else {
		preg_match( '/\[EMAIL_\d+\]/', (string) $text, $em );
		$ans = array( 'name' => 'Maria Test', 'instagram' => '@maria.test', 'email' => $em[0] ?? '', 'phone' => '', 'lang' => 'en', 'service' => $enum( 'service' ), 'location' => $enum( 'location' ), 'date' => wp_date( 'Y-m-d', time() + 5 * DAY_IN_SECONDS ), 'time' => '12:00', 'hours' => $enum( 'hours' ), 'summary' => 'Wants a shoot next week.', 'task' => 'Confirm the date' );
	}
	return $reply( 200, array(
		'id'          => 'msg_mock',
		'type'        => 'message',
		'role'        => 'assistant',
		'model'       => $body['model'] ?? '',
		'content'     => array( array( 'type' => 'text', 'text' => wp_json_encode( $ans ) ) ),
		'stop_reason' => 'end_turn',
		'usage'       => array( 'input_tokens' => 1000, 'output_tokens' => 200, 'cache_read_input_tokens' => 0, 'cache_creation_input_tokens' => 0 ),
	) );
}, 10, 3 );
