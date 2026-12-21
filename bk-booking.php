<?php
/**
 * Plugin Name: Shootbook
 * Description: Booking requests with a live calendar and a simple client list, made for photo studios, photographers and hourly rentals.
 * Version: 2.10.0
 * Plugin URI: https://github.com/rem700/booking-calendar
 * Author: rem700
 * Author URI: https://github.com/rem700
 * Requires at least: 6.0
 * Requires PHP: 8.1
 * License: GPL-2.0-or-later
 * Text Domain: shootbook
 * Domain Path: /languages
 *
 * @package Shootbook
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BKB_DIR', plugin_dir_path( __FILE__ ) );
define( 'BKB_URL', plugin_dir_url( __FILE__ ) );

require_once BKB_DIR . 'src/autoload.php';

define( 'BKB_VER', Shootbook\Plugin::VERSION );

require_once BKB_DIR . 'includes/ics.php';
require_once BKB_DIR . 'includes/ics-out.php';
require_once BKB_DIR . 'includes/texts.php';
require_once BKB_DIR . 'includes/config.php';
require_once BKB_DIR . 'includes/core.php';
require_once BKB_DIR . 'includes/admin.php';
require_once BKB_DIR . 'includes/crm.php';
require_once BKB_DIR . 'includes/crm-admin.php';
require_once BKB_DIR . 'includes/replies.php';
require_once BKB_DIR . 'includes/instagram.php';
require_once BKB_DIR . 'includes/instagram-admin.php';
require_once BKB_DIR . 'includes/gcal.php';
require_once BKB_DIR . 'includes/gcal-admin.php';
require_once BKB_DIR . 'includes/embed.php';
require_once BKB_DIR . 'includes/embed-admin.php';
require_once BKB_DIR . 'includes/preview.php';

Shootbook\Plugin::boot( __FILE__ );

/**
 * Scheduled tasks of the plugin: removing old requests, reminders, the morning summary.
 *
 * @return list<string>
 */
function bkb_cron_hooks() {
	return Shootbook\Core\Tasks\RecurringTasks::HOOKS;
}

/**
 * A service of the plugin, for the code in includes/ that has not moved to classes yet.
 *
 * @template T of object
 * @param class-string<T> $id Class or interface of the service.
 * @return T
 */
function bkb_service_of( string $id ) {
	return Shootbook\Plugin::instance()->container()->get( $id );
}
