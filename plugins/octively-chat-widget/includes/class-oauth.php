<?php
/**
 * OAuth-style connect flow (ADR-0005) — Connect button, REST callback,
 * server-to-server token exchange, disconnect.
 *
 * @package Octively_Chat_Widget
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Octively_OAuth {

	const OPTION_STATUS_TOKEN = 'octively_status_token';

	const AUTHORIZE_URL = 'https://admin.octively.com/dashboard/integrations/wordpress/authorize';

	const TOKEN_URL = 'https://admin.octively.com/api/v1/oauth/token';

	const REVOKE_URL = 'https://admin.octively.com/api/v1/oauth/revoke';

	const STATE_TRANSIENT_PREFIX = 'octively_oauth_state_';

	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		add_action( 'admin_post_octively_connect', array( $this, 'handle_connect' ) );
		add_action( 'admin_post_octively_disconnect', array( $this, 'handle_disconnect' ) );
		add_filter( 'allowed_redirect_hosts', array( $this, 'allow_octively_redirect_host' ) );
	}

	/** Lets wp_safe_redirect() send the browser to admin.octively.com for the
	 * Connect step — otherwise it silently downgrades any off-site target to
	 * the home URL, which would just loop the Connect button back to itself. */
	public function allow_octively_redirect_host( array $hosts ): array {
		$hosts[] = 'admin.octively.com';
		return $hosts;
	}

	/**
	 * The redirect target Octively sends the browser back to. Registered as
	 * a REST route for a stable, always-available URL, but this is not a
	 * JSON API for programmatic consumers — it's a full-page redirect
	 * target, so it ends every path with an HTTP redirect + exit rather than
	 * a WP_REST_Response.
	 *
	 * permission_callback is deliberately public: the real security gate is
	 * the `state` check in handle_oauth_callback() below, not WP's cookie/
	 * capability layer — this route is hit by a top-level browser navigation
	 * coming FROM admin.octively.com, and `state` is exactly what proves
	 * that navigation traces back to a Connect click this site itself
	 * initiated (the standard OAuth CSRF defense). A stolen/guessed code
	 * still can't get a token either — Octively's own token endpoint
	 * re-validates the code against the redirect_uri it was issued for.
	 */
	public function register_routes(): void {
		register_rest_route(
			'octively/v1',
			'/oauth/callback',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'handle_oauth_callback' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Redirects to Octively's consent screen. A same-site POST from
	 * wp-admin (not the OAuth flow itself), so this gets this repo's own
	 * standing nonce + capability check like any other state-changing action.
	 */
	public function handle_connect(): void {
		if ( ! current_user_can( Octively_Admin::CAPABILITY ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'octively-chat-widget' ) );
		}
		check_admin_referer( 'octively_connect' );

		$site_url = home_url( '/' );
		if ( ! str_starts_with( $site_url, 'https://' ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=' . Octively_Admin::PAGE_SLUG . '&octively_connect=https_required' ) );
			exit;
		}

		$state = wp_generate_password( 40, false, false );
		set_transient( self::STATE_TRANSIENT_PREFIX . get_current_user_id(), $state, 10 * MINUTE_IN_SECONDS );

		$authorize_url = add_query_arg(
			array(
				'site_url'     => rawurlencode( $site_url ),
				'redirect_uri' => rawurlencode( rest_url( 'octively/v1/oauth/callback' ) ),
				'state'        => rawurlencode( $state ),
			),
			self::AUTHORIZE_URL
		);

		wp_safe_redirect( $authorize_url );
		exit;
	}

	/**
	 * Receives Octively's redirect back, verifies `state`, exchanges the
	 * code for a token server-to-server (never client-side JS — the token
	 * is never sent to or visible from the browser), and stores it.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 */
	public function handle_oauth_callback( WP_REST_Request $request ): void {
		$code  = (string) $request->get_param( 'code' );
		$state = (string) $request->get_param( 'state' );

		$transient_key  = self::STATE_TRANSIENT_PREFIX . get_current_user_id();
		$expected_state = get_transient( $transient_key );
		delete_transient( $transient_key ); // Single use, success or failure.

		if ( '' === $code || '' === $state || ! $expected_state || ! hash_equals( (string) $expected_state, $state ) ) {
			$this->redirect_to_settings( 'state_mismatch' );
		}

		$response = wp_remote_post(
			self::TOKEN_URL,
			array(
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode(
					array(
						'code'        => $code,
						'redirectUri' => rest_url( 'octively/v1/oauth/callback' ),
					)
				),
				'timeout' => 15,
			)
		);

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			$this->redirect_to_settings( 'exchange_failed' );
		}

		$body  = json_decode( wp_remote_retrieve_body( $response ), true );
		$token = is_array( $body ) ? (string) ( $body['accessToken'] ?? '' ) : '';

		if ( '' === $token ) {
			$this->redirect_to_settings( 'exchange_failed' );
		}

		update_option( self::OPTION_STATUS_TOKEN, $token );

		$this->redirect_to_settings( 'success' );
	}

	/**
	 * Revokes the token on Octively's side (best-effort — the local copy is
	 * removed regardless, since "disconnect" means this site stops trying
	 * to use it either way) and clears it locally.
	 */
	public function handle_disconnect(): void {
		if ( ! current_user_can( Octively_Admin::CAPABILITY ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'octively-chat-widget' ) );
		}
		check_admin_referer( 'octively_disconnect' );

		$token = get_option( self::OPTION_STATUS_TOKEN, '' );
		if ( $token ) {
			wp_remote_post(
				self::REVOKE_URL,
				array(
					'headers' => array( 'Authorization' => 'Bearer ' . $token ),
					'timeout' => 10,
				)
			);
		}
		delete_option( self::OPTION_STATUS_TOKEN );
		delete_transient( Octively_Status::CACHE_KEY );

		wp_safe_redirect( admin_url( 'admin.php?page=' . Octively_Admin::PAGE_SLUG ) );
		exit;
	}

	private function redirect_to_settings( string $result ): void {
		wp_safe_redirect( admin_url( 'admin.php?page=' . Octively_Admin::PAGE_SLUG . '&octively_connect=' . $result ) );
		exit;
	}
}
