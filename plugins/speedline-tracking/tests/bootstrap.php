<?php
/**
 * PHPUnit bootstrap. Standard WP core test-suite pattern — requires the
 * WordPress PHPUnit test library to be present, which is NOT set up in this
 * repo yet. The usual way to get it locally:
 *
 *   wp scaffold plugin-tests speedline-tracking   (via WP-CLI, if installed)
 *
 * ...which creates a bin/install-wp-tests.sh that downloads WP core + the
 * test library and creates a dedicated test database, then sets
 * WP_TESTS_DIR for you. Until that's run once, $_tests_dir below won't
 * resolve and this whole suite is a no-op / hard error — that's expected
 * until someone deliberately sets that up, not a bug in this file.
 *
 * @package SpeedLine_Tracking
 */

$_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( ! $_tests_dir ) {
	$_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
}

if ( ! file_exists( $_tests_dir . '/includes/functions.php' ) ) {
	echo "Could not find $_tests_dir/includes/functions.php — the WP PHPUnit test library isn't installed. See the comment at the top of this file.\n";
	exit( 1 );
}

require_once $_tests_dir . '/includes/functions.php';

/**
 * Loads this plugin the same way WordPress core loads any active plugin,
 * before the test suite's own bootstrap fires plugins_loaded.
 */
function _speedline_tracking_manually_load_plugin() {
	require dirname( __DIR__ ) . '/speedline-tracking.php';
}
tests_add_filter( 'muplugins_loaded', '_speedline_tracking_manually_load_plugin' );

require $_tests_dir . '/includes/bootstrap.php';
