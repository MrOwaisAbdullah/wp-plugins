<?php
/**
 * Handles CSV fetch, parse, and cache logic.
 *
 * @package SpeedLine_Tracking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Phase 1: fetch the configured Google Sheet CSV, validate headers against the
 * frozen schema (s_no, inbound_date, client_name, china_tracking, status, vendors),
 * and store the parsed result in the `speedline_shipments` transient.
 *
 * @see docs/speedline--tracking-plugin-plan.md
 */
class SpeedLine_Tracking_Sync {

	const EXPECTED_HEADERS = array( 's_no', 'inbound_date', 'client_name', 'china_tracking', 'status', 'vendors' );

	const TRANSIENT = 'speedline_shipments';

	public function __construct() {
		// Sync is triggered by SpeedLine_Tracking_Cron's sl_sync_event hook and
		// by SpeedLine_Tracking_Admin's "Sync Now" action — both call run()
		// directly, so nothing needs to be hooked here.
	}

	/**
	 * Fetches, validates, and caches the shipment CSV. Safe to call from the
	 * cron hook or the admin "Sync Now" action — never from the public AJAX
	 * tracking handler (see the google-sheets-csv skill for why).
	 */
	public static function run(): void {
		$url = get_option( 'sl_csv_url' );
		if ( ! $url ) {
			return;
		}

		$rows = self::fetch_and_parse( $url );

		if ( is_wp_error( $rows ) ) {
			self::record_failure( $rows->get_error_message() );
			return; // Last good cache in the transient is left untouched.
		}

		// Staff type headers by hand — tolerate stray whitespace and any casing
		// ("Tracking_No ", "STATUS") without treating it as a real schema
		// mismatch. This only affects the *comparison*; EXPECTED_HEADERS (already
		// lowercase) still supplies the actual array keys via array_combine()
		// below, so a real reorder/rename/missing-column still aborts correctly.
		$header = array_map(
			static fn( $value ) => strtolower( trim( (string) $value ) ),
			array_shift( $rows )
		);
		if ( $header !== self::EXPECTED_HEADERS ) {
			self::record_failure( 'Header mismatch — aborting sync, preserving last good cache.' );
			return;
		}

		$shipments = array();
		foreach ( $rows as $row ) {
			if ( count( $row ) !== count( self::EXPECTED_HEADERS ) ) {
				continue; // Skip a malformed row rather than failing the whole sync.
			}
			// Trim every value defensively (stray spaces from manual entry).
			$row   = array_map( static fn( $value ) => trim( (string) $value ), $row );
			$keyed = array_combine( self::EXPECTED_HEADERS, $row );
			// `status` is a controlled vocabulary (pending/china/pakistan) matched
			// exactly elsewhere (the Phase 2 shortcode's step indicator, Phase 3's
			// sheet-side validation) — normalize case once here rather than
			// defending against "China"/"CHINA" at every place that reads it.
			$keyed['status'] = strtolower( $keyed['status'] );
			$shipments[ $keyed['china_tracking'] ] = $keyed;
		}

		// A valid header with zero surviving rows is treated the same as a
		// header mismatch — abort and keep the last good cache — rather than
		// trusting it as "the sheet is now empty". Google's own caching, a
		// fetch that happened to land mid-edit, or every row failing the
		// column-count check above could all produce this without the sheet
		// actually being empty, and there's no way to tell those apart from
		// a genuine intentional clear-out. Silently overwriting real cached
		// data with nothing is worse than occasionally being one sync cycle
		// stale.
		if ( empty( $shipments ) ) {
			self::record_failure( 'Sync produced zero rows despite a valid header — aborting sync, preserving last good cache.' );
			return;
		}

		set_transient( self::TRANSIENT, $shipments, self::cache_duration() );
		self::record_success();
		self::log_verbose( 'Sync succeeded: ' . count( $shipments ) . ' shipment(s) cached from ' . $url );
	}

	/**
	 * Resets the consecutive-failure counter and records when this
	 * successful sync happened — the basis for both the "Last sync" display
	 * and the health() status below.
	 */
	private static function record_success(): void {
		update_option( 'sl_sync_fail_count', 0 );
		update_option( 'sl_last_sync_error', '' );
		update_option( 'sl_last_sync', time() );
	}

	/**
	 * Logs the failure, increments the consecutive-failure counter, and
	 * emails the site admin the first time that counter hits 3 — once, not
	 * on every failure past 3, so a sync that keeps failing doesn't spam an
	 * email per run.
	 */
	private static function record_failure( string $message ): void {
		self::log( $message );

		$fail_count = (int) get_option( 'sl_sync_fail_count', 0 ) + 1;
		update_option( 'sl_sync_fail_count', $fail_count );
		update_option( 'sl_last_sync_error', $message );

		if ( 3 === $fail_count ) {
			$sent = wp_mail(
				get_option( 'admin_email' ),
				__( 'SpeedLine Tracking: sync failing', 'speedline-tracking' ),
				sprintf(
					/* translators: %s: error message from the failed sync. */
					__( 'The shipment sync has failed 3 times in a row. Last error: %s', 'speedline-tracking' ),
					$message
				)
			);

			// wp_mail() returning true only means WordPress handed the message
			// to its configured mail transport, not that it was delivered —
			// on a local dev environment (Local by Flywheel, MAMP/XAMPP, etc.)
			// with no real mail transport configured, it commonly returns
			// false, and the failure is otherwise invisible. Logging the
			// outcome here means "did the alert actually fire" is answerable
			// from debug.log instead of guessed at.
			self::log(
				$sent
					? 'Failure alert email handed off to wp_mail() successfully.'
					: 'Failure alert email FAILED — wp_mail() returned false. On a local/dev environment this usually means no mail transport is configured (see Local by Flywheel\'s Mailhog utility, or an SMTP plugin).'
			);
		}
	}

	/**
	 * A green/amber/red read on whether syncing is actually working, derived
	 * from how stale the last *successful* sync is relative to the
	 * configured cache/sync interval — "stale" only means something
	 * relative to how often the job is supposed to run. The 1.5x/3x
	 * multipliers are a judgment call, not a fixed rule: WP-Cron firing "on
	 * the next site visit after the interval elapses" (see the wp-cron
	 * skill) means some slack past the exact interval is normal and
	 * shouldn't read as unhealthy.
	 */
	public static function health(): string {
		$last_sync = (int) get_option( 'sl_last_sync', 0 );

		if ( ! $last_sync ) {
			return 'red';
		}

		$interval = self::cache_duration();
		$age      = time() - $last_sync;

		if ( $age <= $interval * 1.5 ) {
			return 'green';
		}
		if ( $age <= $interval * 3 ) {
			return 'amber';
		}
		return 'red';
	}

	/**
	 * Fetches the URL and parses the body into an array of CSV rows, or a
	 * WP_Error if the fetch/response failed.
	 *
	 * @param string $url Published CSV URL.
	 */
	private static function fetch_and_parse( string $url ): array|WP_Error {
		$body = self::fetch_with_retry( $url );

		if ( is_wp_error( $body ) ) {
			return $body;
		}

		// Strip a possible leading UTF-8 BOM before the header row is parsed.
		$body = preg_replace( '/^\xEF\xBB\xBF/', '', $body );

		// Parse via a stream with fgetcsv(), not explode("\n") + str_getcsv() per
		// line — a quoted field can contain an embedded newline (a multi-line
		// `vendors` entry typed with Shift+Enter in Sheets), and pre-splitting on
		// newlines would cut that row in half.
		$stream = fopen( 'php://temp', 'r+' );
		fwrite( $stream, $body );
		rewind( $stream );

		$rows = array();
		while ( false !== ( $row = fgetcsv( $stream ) ) ) {
			$rows[] = $row;
		}
		fclose( $stream );

		return $rows;
	}

	/**
	 * Fetches the URL, retrying a couple of times with a short backoff on
	 * transient failures (network blip, momentary 5xx/429). A response that
	 * isn't CSV (HTML from an unpublished/re-shared sheet) fails immediately
	 * instead of retrying, since that state won't fix itself on a retry.
	 *
	 * @param string $url      Published CSV URL.
	 * @param int    $attempts Max attempts.
	 */
	private static function fetch_with_retry( string $url, int $attempts = 3 ): string|WP_Error {
		// Never left null: guarantees the declared return type holds even if
		// $attempts were ever passed as 0, so the loop body never runs.
		$last_error = new WP_Error( 'sl_csv_fetch_failed', __( 'CSV fetch failed for an unknown reason.', 'speedline-tracking' ) );

		for ( $i = 0; $i < $attempts; $i++ ) {
			if ( $i > 0 ) {
				usleep( 300000 * $i ); // 0.3s, then 0.6s.
			}

			$response = wp_remote_get( $url, array( 'timeout' => 15 ) );

			if ( is_wp_error( $response ) ) {
				$last_error = $response;
				self::log_verbose( 'Fetch attempt ' . ( $i + 1 ) . "/{$attempts}: " . $response->get_error_message() );
				continue;
			}

			$code = wp_remote_retrieve_response_code( $response );
			if ( 200 !== $code ) {
				$last_error = new WP_Error( 'sl_csv_http_error', "CSV fetch returned HTTP {$code}" );
				self::log_verbose( 'Fetch attempt ' . ( $i + 1 ) . "/{$attempts}: HTTP {$code}" );
				continue;
			}

			$body = wp_remote_retrieve_body( $response );

			// Google returns an HTML page (still HTTP 200) if the sheet was
			// unpublished or sharing was tightened — never trust a 200 alone.
			if ( '' === $body || str_starts_with( ltrim( $body ), '<' ) ) {
				self::log_verbose( 'Fetch attempt ' . ( $i + 1 ) . "/{$attempts}: HTTP 200 but body was not CSV (unpublished/re-shared sheet?)" );
				return new WP_Error( 'sl_csv_not_csv', __( 'Response was not CSV — check the published sheet\'s publish/sharing settings.', 'speedline-tracking' ) );
			}

			self::log_verbose( 'Fetch attempt ' . ( $i + 1 ) . "/{$attempts}: succeeded, " . strlen( $body ) . ' bytes' );
			return $body;
		}

		return $last_error;
	}

	/**
	 * Cache duration in seconds, from the `sl_cache_duration` setting (stored
	 * in minutes — 15/30/60, per the Settings sub-page).
	 */
	private static function cache_duration(): int {
		return (int) get_option( 'sl_cache_duration', 30 ) * MINUTE_IN_SECONDS;
	}

	/**
	 * Logs a sync-related message, gated on the plugin's own debug-logging
	 * setting (not WP_DEBUG — staff on shared hosting often can't set that).
	 */
	private static function log( string $message ): void {
		if ( get_option( 'sl_debug_logging' ) ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- gated on an explicit plugin setting.
			error_log( '[SpeedLine Tracking] ' . $message );
		}
	}

	/**
	 * Extra diagnostic detail beyond log() above — gated on the plugin's
	 * debug-logging setting AND WP_DEBUG together, not either alone. log()
	 * is what a site admin turns on for basic "is sync working" visibility,
	 * deliberately independent of WP_DEBUG since hosts often don't expose
	 * that setting to admins. This is for someone actually debugging the
	 * plugin's code on a dev/staging site (where WP_DEBUG is realistically
	 * already on) who wants more than a one-line error — per-attempt fetch
	 * outcomes, row counts. Noisy enough that it should never be on by
	 * default even with debug logging alone enabled, hence the extra gate.
	 */
	private static function log_verbose( string $message ): void {
		if ( get_option( 'sl_debug_logging' ) && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- gated on an explicit plugin setting + WP_DEBUG.
			error_log( '[SpeedLine Tracking] [verbose] ' . $message );
		}
	}
}
