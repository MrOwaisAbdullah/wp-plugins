<?php
/**
 * AJAX handlers for the front-end tracking lookup.
 *
 * @package SpeedLine_Tracking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Phase 2: `wp_ajax_nopriv_sl_track` handler reading from the shipments
 * transient, with per-IP rate limiting (20 lookups/hour, `sl_rl_{hash(ip)}`).
 * Customers look up their shipment by China Tracking number.
 *
 * @see docs/speedline--tracking-plugin-plan.md
 */
class SpeedLine_Tracking_Ajax {

	const RATE_LIMIT = 20; // Max lookups per IP per hour.

	public function __construct() {
		add_action( 'wp_ajax_sl_track', array( $this, 'handle_lookup' ) );
		add_action( 'wp_ajax_nopriv_sl_track', array( $this, 'handle_lookup' ) );
	}

	/**
	 * Handles the public tracking-number lookup. Reads from the cached
	 * transient only — never fetches from Google in this request path (a
	 * public, unauthenticated endpoint is exactly where a synchronous
	 * external call doesn't belong; see the google-sheets-csv skill).
	 */
	public function handle_lookup(): void {
		check_ajax_referer( SpeedLine_Tracking_Shortcode::NONCE_ACTION, 'nonce' );

		$rate_limit = $this->check_rate_limit();
		if ( ! $rate_limit['allowed'] ) {
			wp_send_json_error(
				array(
					'message'     => sprintf(
						/* translators: %d: max lookups allowed per hour. */
						__( "You've reached the limit of %d lookups per hour.", 'speedline-tracking' ),
						self::RATE_LIMIT
					),
					'retry_after' => $rate_limit['retry_after'],
				),
				429
			);
		}

		$tracking_no = isset( $_POST['tracking_no'] ) ? sanitize_text_field( wp_unslash( $_POST['tracking_no'] ) ) : '';
		$tracking_no = trim( $tracking_no );

		if ( '' === $tracking_no ) {
			wp_send_json_error(
				array( 'message' => __( 'Enter a tracking number.', 'speedline-tracking' ) ),
				400
			);
		}

		$shipments = get_transient( SpeedLine_Tracking_Sync::TRANSIENT );
		$shipments = is_array( $shipments ) ? $shipments : array();

		// Match regardless of case or separators — "dpk212654261638", "DPK
		// 2126 5426 1638", and "DPK-2126-5426-1638" all resolve to the same
		// shipment. Normalizing here, not at storage time, keeps the cached
		// data exactly as the sheet has it (see class-sync.php); collisions
		// aren't a concern since tracking numbers are unique per the frozen
		// schema.
		$normalized = array();
		foreach ( $shipments as $key => $shipment_row ) {
			$normalized[ self::normalize_tracking_no( $key ) ] = $shipment_row;
		}
		$shipment = $normalized[ self::normalize_tracking_no( $tracking_no ) ] ?? null;

		if ( ! $shipment ) {
			wp_send_json_error(
				array( 'message' => __( 'No shipment found for that tracking number.', 'speedline-tracking' ) ),
				404
			);
		}

		wp_send_json_success(
			array(
				'china_tracking' => $shipment['china_tracking'],
				'client_name'    => $shipment['client_name'],
				's_no'           => $shipment['s_no'],
				'inbound_date'   => $shipment['inbound_date'],
				'vendors'        => $shipment['vendors'],
				'status'         => $shipment['status'],
			)
		);
	}

	/**
	 * Strips everything but letters and digits, then uppercases — so case,
	 * hyphens, spaces, and any other separator are all ignored for matching
	 * purposes. Applied to both the stored key and the user's input.
	 *
	 * Public (not private) specifically so it's unit-testable without
	 * reflection — this exact hyphen/space/case-insensitivity behavior was a
	 * specifically-requested feature and is easy to silently regress in a
	 * future edit, which is exactly what a test should catch. See
	 * tests/test-ajax-normalization-sample.php.
	 */
	public static function normalize_tracking_no( string $value ): string {
		return strtoupper( preg_replace( '/[^a-zA-Z0-9]/', '', $value ) );
	}

	/**
	 * Enforces max 20 lookups per IP per fixed 1-hour window, via a
	 * `sl_rl_{hash(ip)}` transient storing {count, window_start}, per the
	 * Phase 2 spec.
	 *
	 * Deliberately NOT a plain incrementing counter stored with
	 * `set_transient( $key, $count, HOUR_IN_SECONDS )` — set_transient()
	 * resets its expiration on every call, including successful ones, so a
	 * naive version of this would push the 1-hour cooldown further into the
	 * future on every lookup instead of counting down from a fixed point.
	 * Storing the window's own start time and checking elapsed time against
	 * *that* (independent of the transient's own storage TTL) is what makes
	 * this an actual "N per hour" limit rather than "N since you last tried".
	 *
	 * @return array{allowed: bool, retry_after: int} `retry_after` is seconds
	 *         until the window resets — meaningful when blocked; 0 otherwise.
	 */
	private function check_rate_limit(): array {
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'sl_rl_' . md5( $ip );
		$now = time();

		$data = get_transient( $key );

		// Anything not shaped like our own {count, window_start} data —
		// no transient yet, or a stale value from before this fix — starts
		// a fresh window rather than erroring or assuming abuse.
		if ( ! is_array( $data ) || ! isset( $data['count'], $data['window_start'] ) ) {
			$data = array(
				'count'        => 0,
				'window_start' => $now,
			);
		}

		// The window resets once its hour has actually elapsed — regardless
		// of how much activity happened during it. Never move window_start
		// on a renewal below; only a genuine elapsed-time check may reset it.
		if ( $now - $data['window_start'] >= HOUR_IN_SECONDS ) {
			$data = array(
				'count'        => 0,
				'window_start' => $now,
			);
		}

		if ( $data['count'] >= self::RATE_LIMIT ) {
			return array(
				'allowed'     => false,
				'retry_after' => max( 0, HOUR_IN_SECONDS - ( $now - $data['window_start'] ) ),
			);
		}

		++$data['count'];
		// Stored for longer than the logical 1-hour window so the transient
		// itself doesn't vanish mid-window from the object cache — the
		// window_start comparison above is what actually governs the reset.
		set_transient( $key, $data, 2 * HOUR_IN_SECONDS );
		return array(
			'allowed'     => true,
			'retry_after' => 0,
		);
	}
}
