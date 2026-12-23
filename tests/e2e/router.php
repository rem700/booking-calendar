<?php
// Router for `php -S` on the test site: real files as they are, every other address to WordPress,
// like Apache or nginx do (php -S alone answers 404 for paths with a dot, such as /.well-known/…).
$bkb_path = (string) parse_url( (string) $_SERVER['REQUEST_URI'], PHP_URL_PATH );
$bkb_file = $_SERVER['DOCUMENT_ROOT'] . $bkb_path;
if ( is_file( $bkb_file ) || ( is_dir( $bkb_file ) && is_file( rtrim( $bkb_file, '/' ) . '/index.php' ) ) ) {
	return false;
}
$_SERVER['SCRIPT_NAME']     = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $_SERVER['DOCUMENT_ROOT'] . '/index.php';
require $_SERVER['SCRIPT_FILENAME'];
