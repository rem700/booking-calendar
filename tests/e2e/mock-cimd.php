<?php
// Test site only (copy to mu-plugins): serves a Client ID Metadata Document, like the one the
// Claude app points to with its client_id, so the connector test needs no outside site.
add_filter( 'pre_http_request', function ( $pre, $args, $url ) {
	if ( 'https://client.example.test/oauth/metadata.json' !== $url ) {
		return $pre;
	}
	$doc = array(
		'client_id'                  => $url,
		'client_name'                => 'Test app',
		'redirect_uris'              => array( 'https://claude-callback.invalid/api/mcp/auth_callback' ),
		'token_endpoint_auth_method' => 'none',
	);
	return array( 'headers' => array(), 'body' => wp_json_encode( $doc ), 'response' => array( 'code' => 200, 'message' => 'OK' ), 'cookies' => array() );
}, 10, 3 );
