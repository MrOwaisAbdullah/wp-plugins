<?php
/**
 * Read + toggle the connected bot's status (ADR-0005).
 *
 * @package Octively_Chat_Widget
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Octively_Status {

	const STATUS_URL = 'https://admin.octively.com/api/v1/wp-plugin/status';

	const CACHE_KEY = 'octively_status_cache';

	const CACHE_TTL = 60; // seconds — short enough to feel live, long enough that opening the settings page repeatedly doesn't hammer the API.

	public function __construct() {
		add_action( 'admin_post_octively_toggle_active', array( $this, 'handle_toggle' ) );
	}

	/**
	 * @return array{botName:string,active:bool,conversationsToday:int,leadsToday:int,dashboardUrl:string}|null
	 *         Null means "not connected" or "couldn't reach Octively" — the
	 *         caller can't tell which from this alone, and doesn't need to:
	 *         both render the same "connection isn't working" state.
	 */
	public static function fetch( bool $force = false ): ?array {
		$token = get_option( Octively_OAuth::OPTION_STATUS_TOKEN, '' );
		if ( '' === $token ) {
			return null;
		}

		if ( ! $force ) {
			$cached = get_transient( self::CACHE_KEY );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$response = wp_remote_get(
			self::STATUS_URL,
			array(
				'headers' => array( 'Authorization' => 'Bearer ' . $token ),
				'timeout' => 10,
			)
		);

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || ! isset( $data['botName'], $data['active'] ) ) {
			return null;
		}

		set_transient( self::CACHE_KEY, $data, self::CACHE_TTL );
		return $data;
	}

	/**
	 * Flips the connected bot's active state. Nonce + capability checked
	 * like any other state-changing admin action here — plus this one
	 * reaches a live, customer-facing bot, which is exactly the case this
	 * repo's own "AJAX handlers always verify nonce + capability" convention
	 * exists for. The actual "are you sure" confirmation happens client-side
	 * (assets/admin.js) before the form ever submits.
	 */
	public function handle_toggle(): void {
		if ( ! current_user_can( Octively_Admin::CAPABILITY ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'octively-chat-widget' ) );
		}
		check_admin_referer( 'octively_toggle_active' );

		$token = get_option( Octively_OAuth::OPTION_STATUS_TOKEN, '' );
		if ( '' === $token ) {
			wp_safe_redirect( admin_url( 'admin.php?page=' . Octively_Admin::PAGE_SLUG ) );
			exit;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above via check_admin_referer().
		$active = isset( $_POST['active'] ) && '1' === $_POST['active'];

		wp_remote_request(
			self::STATUS_URL,
			array(
				'method'  => 'PATCH',
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode( array( 'active' => $active ) ),
				'timeout' => 10,
			)
		);

		delete_transient( self::CACHE_KEY );

		wp_safe_redirect( admin_url( 'admin.php?page=' . Octively_Admin::PAGE_SLUG . '&octively_toggled=1' ) );
		exit;
	}
}
