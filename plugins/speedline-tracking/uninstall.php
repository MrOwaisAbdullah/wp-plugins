<?php
/**
 * Fires only when the plugin is deleted from the Plugins screen (after
 * deactivation), never on a normal deactivate — WP defines
 * WP_UNINSTALL_PLUGIN and includes this file itself; it's never loaded as
 * part of a normal request. Removes every trace this plugin leaves behind:
 * options, the shipments cache, every per-IP rate-limit transient, and the
 * cron event.
 *
 * Deliberately self-contained (no requiring the plugin's class files) —
 * uninstall runs in a minimal context, and depending on class load order
 * here is more fragile than just repeating the handful of literal names
 * this plugin actually uses. sl_sync_event below must stay in sync with
 * SpeedLine_Tracking_Cron::HOOK if that ever changes.
 *
 * @package SpeedLine_Tracking
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// ---- Options ----------------------------------------------------------

$options = array(
	'sl_csv_url',
	'sl_cache_duration',
	'sl_debug_logging',
	'sl_accent_color',
	'sl_border_radius',
	'sl_button_width',
	'sl_last_sync',
	'sl_sync_fail_count',
	'sl_last_sync_error',
);

foreach ( $options as $option ) {
	delete_option( $option );
}

// ---- Transients ---------------------------------------------------------

delete_transient( 'speedline_shipments' );

// Rate-limit transients are dynamically keyed (sl_rl_{md5(ip)} — one per
// visitor IP that's ever looked something up), so there's no fixed name to
// pass to delete_transient(). No core WP function bulk-deletes transients
// by a key pattern, so this is exactly the "absolutely necessary" case for
// direct $wpdb use this repo's conventions otherwise avoid.
global $wpdb;
$like = $wpdb->esc_like( '_transient_sl_rl_' ) . '%';
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $like ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- no core API for bulk transient deletion by key pattern; uninstall-only, not a runtime path.

$like_timeout = $wpdb->esc_like( '_transient_timeout_sl_rl_' ) . '%';
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $like_timeout ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- same as above.

// ---- Cron -----------------------------------------------------------------

wp_clear_scheduled_hook( 'sl_sync_event' );
