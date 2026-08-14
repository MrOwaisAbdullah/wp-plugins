<?php
/**
 * Plugin Name:       SpeedLine Tracking
 * Description:       Syncs shipment data from a published Google Sheet CSV and serves it via a customer-facing tracking shortcode.
 * Version:           0.1.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            Owais Abdullah
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       speedline-tracking
 *
 * @package SpeedLine_Tracking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SPEEDLINE_TRACKING_VERSION', '0.1.0' );
define( 'SPEEDLINE_TRACKING_DIR', plugin_dir_path( __FILE__ ) );
define( 'SPEEDLINE_TRACKING_URL', plugin_dir_url( __FILE__ ) );

require_once SPEEDLINE_TRACKING_DIR . 'includes/class-sync.php';
require_once SPEEDLINE_TRACKING_DIR . 'includes/class-cron.php';
require_once SPEEDLINE_TRACKING_DIR . 'includes/class-admin.php';
require_once SPEEDLINE_TRACKING_DIR . 'includes/class-shortcode.php';
require_once SPEEDLINE_TRACKING_DIR . 'includes/class-ajax.php';

/**
 * Boots the plugin's classes on `plugins_loaded`.
 */
function speedline_tracking_init(): void {
	new SpeedLine_Tracking_Sync();
	new SpeedLine_Tracking_Cron();
	new SpeedLine_Tracking_Admin();
	new SpeedLine_Tracking_Shortcode();
	new SpeedLine_Tracking_Ajax();
}
add_action( 'plugins_loaded', 'speedline_tracking_init' );

/**
 * Seeds the plugin's options with defaults on activation. Uses add_option()
 * (not update_option()) so reactivating never clobbers an already-configured
 * CSV URL or settings.
 */
function speedline_tracking_activate_options(): void {
	add_option( 'sl_csv_url', '' );
	add_option( 'sl_cache_duration', 30 );
	add_option( 'sl_debug_logging', false );
}

register_activation_hook( __FILE__, 'speedline_tracking_activate_options' );
register_activation_hook( __FILE__, array( 'SpeedLine_Tracking_Cron', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'SpeedLine_Tracking_Cron', 'deactivate' ) );
