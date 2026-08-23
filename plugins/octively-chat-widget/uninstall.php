<?php
/**
 * Fires only when the plugin is deleted from the Plugins screen (after
 * deactivation), never on a normal deactivate — WP defines
 * WP_UNINSTALL_PLUGIN and includes this file itself; it's never loaded as
 * part of a normal request.
 *
 * Deliberately self-contained (no requiring the plugin's class files) —
 * uninstall runs in a minimal context, and depending on class load order
 * here is more fragile than just repeating the one literal option name
 * this plugin actually uses.
 *
 * @package Octively_Chat_Widget
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'octively_embed_key' );
delete_option( 'octively_status_token' );
delete_transient( 'octively_activation_redirect' );
delete_transient( 'octively_status_cache' );

// State transients are per-user (octively_oauth_state_{user_id}) — no fixed
// name to pass to delete_transient(), and by uninstall time any in-flight
// Connect attempt is moot anyway (10-minute TTL, self-expiring regardless).
