<?php
/**
 * Sample PHPUnit coverage for SpeedLine_Tracking_Admin's sanitize_*()
 * callbacks — the plugin's pure-logic functions (no DB reads/writes beyond
 * what a stock WP test bootstrap already provides, no HTTP calls), so
 * they're the cheapest, highest-value place to start real test coverage.
 *
 * This is a STARTING POINT, not a full suite — see the "Recommended Tests"
 * section of docs/speedline-tracking-review-report.md for what else is
 * worth covering next (the sync class's header-mismatch/zero-row guards in
 * particular, which are the plugin's most important correctness guarantee).
 *
 * Requires a standard WP core PHPUnit test bootstrap to actually run (none
 * exists in this repo yet) — typically wired up via the WordPress test
 * suite (svn co of develop.svn.wordpress.org's tests/phpunit, or the
 * wp-cli `wp scaffold plugin-tests` command) plus a phpunit.xml pointing
 * WP_TESTS_DIR at it. Until that bootstrap exists, this file documents the
 * intended coverage; it isn't wired into any CI here.
 *
 * @package SpeedLine_Tracking
 */

class Test_SpeedLine_Tracking_Admin_Sanitization extends WP_UnitTestCase {

	private SpeedLine_Tracking_Admin $admin;

	public function setUp(): void {
		parent::setUp();
		$this->admin = new SpeedLine_Tracking_Admin();
	}

	// ---- sanitize_cache_duration() -----------------------------------

	/**
	 * @dataProvider provider_valid_cache_durations
	 */
	public function test_cache_duration_accepts_whitelisted_values( int $input ): void {
		$this->assertSame( $input, $this->admin->sanitize_cache_duration( $input ) );
	}

	public function provider_valid_cache_durations(): array {
		return array(
			'15 minutes' => array( 15 ),
			'30 minutes' => array( 30 ),
			'60 minutes' => array( 60 ),
		);
	}

	/**
	 * @dataProvider provider_invalid_cache_durations
	 */
	public function test_cache_duration_falls_back_to_default_for_anything_else( $input ): void {
		$this->assertSame( 30, $this->admin->sanitize_cache_duration( $input ) );
	}

	public function provider_invalid_cache_durations(): array {
		return array(
			'not one of the three offered values' => array( 45 ),
			'zero'                                 => array( 0 ),
			'negative (absint() floors to 0)'      => array( -15 ),
			'non-numeric string'                   => array( 'abc' ),
			'empty string'                         => array( '' ),
		);
	}

	// ---- sanitize_accent_color() -------------------------------------

	public function test_accent_color_accepts_valid_hex(): void {
		$this->assertSame( '#ffa11e', $this->admin->sanitize_accent_color( '#ffa11e' ) );
	}

	public function test_accent_color_trims_whitespace_before_validating(): void {
		$this->assertSame( '#ffa11e', $this->admin->sanitize_accent_color( '  #ffa11e  ' ) );
	}

	public function test_accent_color_empty_stays_empty(): void {
		$this->assertSame( '', $this->admin->sanitize_accent_color( '' ) );
	}

	/**
	 * @dataProvider provider_invalid_hex_colors
	 */
	public function test_accent_color_discards_invalid_input( string $input ): void {
		$this->assertSame( '', $this->admin->sanitize_accent_color( $input ) );
	}

	public function provider_invalid_hex_colors(): array {
		return array(
			'missing hash'         => array( 'ffa11e' ),
			'too short'            => array( '#fff' ),
			'not hex characters'   => array( '#zzzzzz' ),
			'a CSS keyword, not hex' => array( 'orange' ),
			'javascript: attempt'  => array( 'javascript:alert(1)' ),
		);
	}

	// ---- sanitize_border_radius() --------------------------------------

	public function test_border_radius_empty_stays_empty(): void {
		// The whole point of this sanitizer per its own doc comment: an
		// empty field means "inherit the theme's radius", which is a
		// different, real state from "0px, square corners" — collapsing
		// them via a bare absint() would be the regression to guard against.
		$this->assertSame( '', $this->admin->sanitize_border_radius( '' ) );
	}

	public function test_border_radius_zero_is_a_valid_distinct_value(): void {
		$this->assertSame( '0', $this->admin->sanitize_border_radius( '0' ) );
	}

	public function test_border_radius_within_range_is_kept(): void {
		$this->assertSame( '12', $this->admin->sanitize_border_radius( '12' ) );
	}

	public function test_border_radius_clamps_above_the_ceiling(): void {
		$this->assertSame( '50', $this->admin->sanitize_border_radius( '999' ) );
	}

	// ---- sanitize_button_width() ---------------------------------------

	public function test_button_width_empty_stays_empty(): void {
		$this->assertSame( '', $this->admin->sanitize_button_width( '' ) );
	}

	public function test_button_width_within_range_is_kept(): void {
		$this->assertSame( '20', $this->admin->sanitize_button_width( '20' ) );
	}

	public function test_button_width_clamps_below_the_floor(): void {
		$this->assertSame( '10', $this->admin->sanitize_button_width( '1' ) );
	}

	public function test_button_width_clamps_above_the_ceiling(): void {
		$this->assertSame( '90', $this->admin->sanitize_button_width( '100' ) );
	}
}
