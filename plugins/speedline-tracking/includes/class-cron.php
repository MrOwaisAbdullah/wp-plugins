<?php
/**
 * Schedule registration and handler for the sync cron event.
 *
 * @package SpeedLine_Tracking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Phase 1: registers the `sl_every_30_min` custom interval and the
 * `sl_sync_event` hook, scheduled on activation and cleared on deactivation.
 *
 * @see docs/speedline--tracking-plugin-plan.md
 */
class SpeedLine_Tracking_Cron {

	const HOOK = 'sl_sync_event';

	const INTERVAL = 'sl_every_30_min';

	public function __construct() {
		add_action( self::HOOK, array( 'SpeedLine_Tracking_Sync', 'run' ) );
	}

	/**
	 * Registers the custom `sl_every_30_min` cron schedule.
	 *
	 * Static, and hooked at file-load time below (not inside __construct()).
	 * This class is only instantiated on `plugins_loaded`, but on the
	 * activation request itself WP `include_once`s this plugin file *after*
	 * `plugins_loaded` has already fired for that request — so a filter
	 * registered only inside a `plugins_loaded`-instantiated object would
	 * never attach in time, and activate()'s wp_schedule_event() call below
	 * would silently fail to recognize the interval name. Registering it as
	 * a top-level statement in this file guarantees it's live the instant
	 * the file is required, activation request included.
	 *
	 * @param array $schedules Existing non-default schedules.
	 * @return array
	 */
	public static function add_interval( array $schedules ): array {
		$schedules[ self::INTERVAL ] = array(
			'interval' => 30 * MINUTE_IN_SECONDS,
			'display'  => __( 'Every 30 Minutes', 'speedline-tracking' ),
		);
		return $schedules;
	}

	/**
	 * Runs on plugin activation. Guarded so reactivating never duplicates the event.
	 */
	public static function activate(): void {
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time(), self::INTERVAL, self::HOOK );
		}
	}

	/**
	 * Runs on plugin deactivation.
	 */
	public static function deactivate(): void {
		wp_clear_scheduled_hook( self::HOOK );
	}
}

add_filter( 'cron_schedules', array( 'SpeedLine_Tracking_Cron', 'add_interval' ) );
