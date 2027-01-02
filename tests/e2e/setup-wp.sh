#!/bin/sh
# Makes a throwaway WordPress for the end-to-end tests, with this plugin linked in.
# WordPress comes from Composer (johnpbloch/wordpress-core), so wordpress.org is not needed.
#
#   tests/e2e/setup-wp.sh /tmp/wp http://127.0.0.1:8080
#
# WP_VERSION picks the version, as Composer writes it (default ^6.8), for example ~7.2.0.
# The database comes from DB_NAME, DB_USER, DB_PASS, DB_HOST (default wp / wp / wp / 127.0.0.1).
# Then start it with: cd /tmp/wp && PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8080 "$(dirname "$0")/router.php"
set -e
wp=${1:?folder for WordPress}
url=${2:-http://127.0.0.1:8080}
plugin=$(cd "$(dirname "$0")/../.." && pwd)
tmp=$(mktemp -d)

composer --working-dir="$tmp" --no-interaction --quiet require "johnpbloch/wordpress-core:${WP_VERSION:-^6.8}"
rm -rf "$wp"
mv "$tmp/vendor/johnpbloch/wordpress-core" "$wp"
rm -rf "$tmp"

sed -e "s/database_name_here/${DB_NAME:-wp}/" -e "s/username_here/${DB_USER:-wp}/" \
	-e "s/password_here/${DB_PASS:-wp}/" -e "s/'localhost'/'${DB_HOST:-127.0.0.1}'/" \
	-e "s/define( 'WP_DEBUG', false );/define( 'WP_DEBUG', true ); define( 'WP_DEBUG_LOG', true ); define( 'WP_DEBUG_DISPLAY', false );/" \
	"$wp/wp-config-sample.php" > "$wp/wp-config.php"

ln -sfn "$plugin" "$wp/wp-content/plugins/bk-booking"
mkdir -p "$wp/wp-content/mu-plugins"
sed -n '/^```php/,/^```/p' "$plugin/tests/README.md" | sed '1d;$d' > "$wp/wp-content/mu-plugins/test-mail-log.php"
cp "$plugin/tests/e2e/mock-google.php" "$plugin/tests/e2e/mock-instagram.php" "$plugin/tests/e2e/mock-ai.php" "$plugin/tests/e2e/mock-cimd.php" "$wp/wp-content/mu-plugins/"

WP_URL="$url" php -r '
$u = parse_url( getenv( "WP_URL" ) );
$_SERVER["HTTP_HOST"] = $u["host"] . ( isset( $u["port"] ) ? ":" . $u["port"] : "" );
define( "WP_INSTALLING", true );
require $argv[1] . "/wp-load.php";
require_once ABSPATH . "wp-admin/includes/upgrade.php";
require_once ABSPATH . "wp-admin/includes/plugin.php";
wp_install( "Studio", "admin", "admin@example.com", true, "", getenv( "WP_ADMIN_PASS" ) ?: "admin" );
update_option( "siteurl", getenv( "WP_URL" ) );
update_option( "home", getenv( "WP_URL" ) );
update_option( "permalink_structure", "/%postname%/" );
update_option( "timezone_string", "Europe/Budapest" ); // The tests give event times in Budapest time.
activate_plugin( "bk-booking/bk-booking.php" );
' "$wp" >/dev/null
echo "WordPress is in $wp, admin password: ${WP_ADMIN_PASS:-admin}"
