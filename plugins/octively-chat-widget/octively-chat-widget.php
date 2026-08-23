<?php
/**
 * Plugin Name:       Octively – AI Chatbot, Live Chat & Lead Capture
 * Description:       Add an AI chatbot, live chat launcher, and lead capture form to every page — free plan available, no theme editing required.
 * Version:           0.2.0
 * Requires at least: 6.3
 * Requires PHP:      8.0
 * Author:            Owais Abdullah
 * Author URI:        https://octively.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       octively-chat-widget
 *
 * @package Octively_Chat_Widget
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OCTIVELY_VERSION', '0.2.0' );
define( 'OCTIVELY_DIR', plugin_dir_path( __FILE__ ) );
define( 'OCTIVELY_URL', plugin_dir_url( __FILE__ ) );
define( 'OCTIVELY_BASENAME', plugin_basename( __FILE__ ) );

require_once OCTIVELY_DIR . 'includes/class-widget-embed.php';
require_once OCTIVELY_DIR . 'includes/class-oauth.php';
require_once OCTIVELY_DIR . 'includes/class-status.php';
require_once OCTIVELY_DIR . 'includes/class-admin.php';

/**
 * Boots the plugin's classes on `plugins_loaded`.
 */
function octively_init(): void {
	new Octively_Widget_Embed();
	new Octively_OAuth();
	new Octively_Status();
	new Octively_Admin();
}
add_action( 'plugins_loaded', 'octively_init' );

/**
 * Seeds the embed-key option on activation (add_option(), not
 * update_option(), so reactivating never clobbers an already-configured
 * key) and flags a one-time redirect to the settings page so a first-time
 * install lands somewhere useful instead of the bare Plugins screen.
 */
function octively_activate(): void {
	add_option( 'octively_embed_key', '' );
	set_transient( 'octively_activation_redirect', 1, 30 );
}
register_activation_hook( __FILE__, 'octively_activate' );

/**
 * Nothing to unschedule or clean up on plain deactivation — the embed key
 * stays put so reactivating (e.g. after a theme switch) doesn't require
 * re-entering it. Full removal only happens in uninstall.php.
 */
function octively_deactivate(): void {
	delete_transient( 'octively_activation_redirect' );
}
register_deactivation_hook( __FILE__, 'octively_deactivate' );
