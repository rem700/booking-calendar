# Tests

## Unit tests

`composer test` runs the tests in `tests/unit`. They check the plugin's classes in `src/` without WordPress and take a second.

## Browser tests

End-to-end tests run against a throwaway local WordPress with this plugin installed. They wipe all requests and clients on that site, so never point them at a real site.

### What you need

`tests/e2e/setup-wp.sh /tmp/wp http://127.0.0.1:8080` does all of this except the web server: it takes WordPress from Composer, links this folder, adds the must-use plugins below and installs the site (database from `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_HOST`, password from `WP_ADMIN_PASS`). By hand:

- WordPress with this folder linked or copied to `wp-content/plugins/bk-booking` and pretty permalinks on
- The site's time zone Europe/Budapest (the tests give event times in it) and `WP_DEBUG_LOG` on (one test reads the log)
- A web server for it that can answer several requests at once (the calendar feed test loads a file from the same site), for example `PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8080 /path/to/tests/e2e/router.php` in the WordPress folder (the router passes addresses like `/.well-known/…` to WordPress, as Apache and nginx do)
- Node.js 18 or newer and Playwright with Chromium (`npm ci && npx playwright install chromium`). If a Chromium is already on the machine, `CHROMIUM_PATH=/path/to/chrome` uses it instead
- A must-use plugin that writes e-mails to a file instead of sending them:

```php
<?php // wp-content/mu-plugins/test-mail-log.php
add_filter( 'pre_wp_mail', function ( $null, $atts ) {
	$atts['attached'] = array(); // Attachments by file name, with their text.
	foreach ( (array) ( $atts['attachments'] ?? array() ) as $f ) {
		$atts['attached'][ basename( $f ) ] = is_readable( $f ) ? file_get_contents( $f ) : '';
	}
	file_put_contents( getenv( 'MAIL_LOG' ) ?: '/tmp/mail.log', wp_json_encode( $atts ) . "\n", FILE_APPEND );
	return true;
}, 10, 2 );
```

- For the Google Calendar tests, copy `tests/e2e/mock-google.php` to `wp-content/mu-plugins/`. It answers Google sign-in and Calendar API calls with test data.
- For the Instagram tests, copy `tests/e2e/mock-instagram.php` to `wp-content/mu-plugins/`. It answers calls to the Instagram API with test data, so nothing goes to Instagram.
- For the AI assistant tests, copy `tests/e2e/mock-ai.php` to `wp-content/mu-plugins/`. It answers calls to the Claude API with test data, so no key is needed and nothing goes to Anthropic.
- For the connector tests, copy `tests/e2e/mock-cimd.php` to `wp-content/mu-plugins/`. It serves a client metadata document like the one of the Claude app.

### Running

```sh
WP_URL=http://127.0.0.1:8080 \
WP_PATH=/path/to/wordpress \
MAIL_LOG=/tmp/mail.log \
WP_ADMIN_USER=admin WP_ADMIN_PASS=… \
node --test --test-concurrency=1 tests/e2e/*.test.mjs
```

`tests/e2e/seed.php` resets the plugin settings to a known studio (one service, two halls, open 10–18 every day) and makes a page `/book/` with the form.
