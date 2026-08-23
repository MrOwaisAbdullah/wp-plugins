<?php
/**
 * Enqueues the Octively chat widget script on the front end.
 *
 * @package Octively_Chat_Widget
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prints the same `<script src="https://admin.octively.com/api/embed"
 * data-key="pk_...">` tag documented in Octively's own install guide
 * (docs/embed-installation.md in the main app repo), but via
 * wp_enqueue_script() + the wp_script_attributes filter instead of a
 * hardcoded tag — per this repo's own conventions (assets enqueued via
 * WordPress APIs, never hardcoded in output).
 *
 * The widget itself reads only this one `data-key` attribute; every other
 * setting (bot name, color, position, welcome message, etc.) is fetched at
 * runtime by embed.js from the dashboard's own widget-config endpoint, so
 * there is nothing else for this plugin to configure or pass through.
 */
class Octively_Widget_Embed {

	const HANDLE = 'octively-chat-widget';

	const SRC = 'https://admin.octively.com/api/embed';

	// Public, unauthenticated — the widget itself calls this client-side to
	// fetch a bot's appearance/behavior config by key. Reused by the admin
	// Test key button (assets/admin.js) for exactly the same reason: it's
	// the same real check the live widget does, not a separate mechanism.
	const WIDGET_CONFIG_URL = 'https://admin.octively.com/api/v1/widget-config';

	const OPTION_EMBED_KEY = 'octively_embed_key';

	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_widget' ) );
		add_filter( 'wp_script_attributes', array( $this, 'add_data_key_attribute' ) );
	}

	/**
	 * Enqueues the remote embed script, deferred and in the footer — the
	 * placement the install guide itself recommends so the widget never
	 * blocks or slows down the page's own render.
	 */
	public function enqueue_widget(): void {
		$key = get_option( self::OPTION_EMBED_KEY, '' );

		if ( ! self::is_valid_key( $key ) ) {
			return;
		}

		wp_enqueue_script(
			self::HANDLE,
			self::SRC,
			array(),
			null, // No ?ver= query string on a remote CDN script we don't own — it manages its own hourly cache, WP's cache-busting param would only fragment it.
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
	}

	/**
	 * wp_script_attributes fires for every enqueued script on the page, so
	 * this only ever touches the tag whose id matches this plugin's own
	 * handle — never anything enqueued by the theme or another plugin.
	 *
	 * @param array $attr Attributes for the current script tag.
	 */
	public function add_data_key_attribute( array $attr ): array {
		if ( ( $attr['id'] ?? '' ) !== self::HANDLE . '-js' ) {
			return $attr;
		}

		$key = get_option( self::OPTION_EMBED_KEY, '' );

		if ( ! self::is_valid_key( $key ) ) {
			return $attr;
		}

		$attr['data-key'] = $key;

		return $attr;
	}

	/**
	 * Every Octively embed key starts with the `pk_` prefix (mirrors the
	 * publishable-key convention shown in the dashboard's own Embed Script
	 * panel) — this is a format check only, not a call to Octively's
	 * servers; there is no public endpoint to verify a specific key against.
	 *
	 * @param string $key Raw option value.
	 */
	public static function is_valid_key( string $key ): bool {
		return (bool) preg_match( '/^pk_[A-Za-z0-9_-]+$/', $key );
	}
}
