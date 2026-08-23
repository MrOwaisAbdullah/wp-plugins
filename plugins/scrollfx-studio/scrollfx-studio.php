<?php
/**
 * Plugin Name:       ScrollFX Studio
 * Description:       Turns a short uploaded video into a smooth scroll-scrubbed canvas hero. Ships with a Gutenberg block, an Elementor widget, and a shortcode.
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            Owais Abdullah
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       scrollfx-studio
 *
 * @package ScrollFX_Studio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SCFX_VERSION', '0.1.0' );
define( 'SCFX_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SCFX_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SCFX_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once SCFX_PLUGIN_DIR . 'includes/class-post-types.php';
require_once SCFX_PLUGIN_DIR . 'includes/class-rest.php';
require_once SCFX_PLUGIN_DIR . 'includes/class-templates.php';
require_once SCFX_PLUGIN_DIR . 'includes/class-prompts.php';
require_once SCFX_PLUGIN_DIR . 'includes/class-dashboard.php';
require_once SCFX_PLUGIN_DIR . 'includes/class-renderer.php';
require_once SCFX_PLUGIN_DIR . 'includes/class-assets.php';
require_once SCFX_PLUGIN_DIR . 'includes/class-shortcode.php';
require_once SCFX_PLUGIN_DIR . 'includes/class-blocks.php';

/**
 * Boots the plugin's classes on `plugins_loaded`.
 */
function scfx_init(): void {
	new ScrollFX_Post_Types();
	new ScrollFX_Rest();
	new ScrollFX_Assets();
	new ScrollFX_Shortcode();
	new ScrollFX_Blocks();
	new ScrollFX_Prompts();
	new ScrollFX_Dashboard();
}
add_action( 'plugins_loaded', 'scfx_init' );

/**
 * Boots the Elementor integration only when Elementor is active.
 * Runs late on `plugins_loaded` so Elementor has finished loading first.
 */
function scfx_maybe_init_elementor(): void {
	if ( ! did_action( 'elementor/loaded' ) ) {
		return;
	}

	require_once SCFX_PLUGIN_DIR . 'includes/class-elementor.php';
	new ScrollFX_Elementor();
}
add_action( 'plugins_loaded', 'scfx_maybe_init_elementor', 20 );

/**
 * Loads translations.
 */
function scfx_load_textdomain(): void {
	load_plugin_textdomain( 'scrollfx-studio', false, dirname( SCFX_PLUGIN_BASENAME ) . '/languages' );
}
add_action( 'init', 'scfx_load_textdomain' );

/**
 * Seeds the version option on activation. Uses add_option() so reactivating
 * never clobbers an existing value; future upgrades can migrate off it.
 */
function scfx_activate(): void {
	add_option( 'scfx_version', SCFX_VERSION );
}
register_activation_hook( __FILE__, 'scfx_activate' );
