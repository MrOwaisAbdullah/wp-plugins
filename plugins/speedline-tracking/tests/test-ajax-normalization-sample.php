<?php
/**
 * Coverage for SpeedLine_Tracking_Ajax::normalize_tracking_no() — the
 * hyphen/space/case-insensitive tracking-number matching that was a
 * specifically-requested feature ("what if the user types it without the
 * hyphen", "what if they added spaces instead of -"). Exactly the kind of
 * behavior that's easy to silently regress in a future edit without a test
 * catching it.
 *
 * See tests/test-sanitization-sample.php for the bootstrap/environment
 * requirements — same caveats apply here.
 *
 * @package SpeedLine_Tracking
 */

class Test_SpeedLine_Tracking_Ajax_Normalization extends WP_UnitTestCase {

	/**
	 * @dataProvider provider_equivalent_forms
	 */
	public function test_equivalent_forms_normalize_to_the_same_value( string $input, string $expected ): void {
		$this->assertSame( $expected, SpeedLine_Tracking_Ajax::normalize_tracking_no( $input ) );
	}

	public function provider_equivalent_forms(): array {
		return array(
			'canonical hyphenated form' => array( 'DPK-2126-5426-1638', 'DPK212654261638' ),
			'lowercase, hyphenated'     => array( 'dpk-2126-5426-1638', 'DPK212654261638' ),
			'spaces instead of hyphens' => array( 'DPK 2126 5426 1638', 'DPK212654261638' ),
			'no separators at all'     => array( 'dpk212654261638', 'DPK212654261638' ),
			'mixed separators'         => array( 'DPK 2126-5426-1638', 'DPK212654261638' ),
			'extra surrounding spaces' => array( '  DPK-2126-5426-1638  ', 'DPK212654261638' ),
		);
	}

	public function test_all_equivalent_forms_actually_match_each_other(): void {
		$forms = array( 'DPK-2126-5426-1638', 'dpk-2126-5426-1638', 'DPK 2126 5426 1638', 'dpk212654261638', 'DPK 2126-5426-1638' );
		$normalized = array_map( array( 'SpeedLine_Tracking_Ajax', 'normalize_tracking_no' ), $forms );

		// All five different-looking inputs must collapse to one value —
		// this is the actual guarantee the feature promises, not just that
		// each one individually normalizes to *something*.
		$this->assertCount( 1, array_unique( $normalized ) );
	}

	public function test_different_tracking_numbers_stay_distinct(): void {
		$this->assertNotSame(
			SpeedLine_Tracking_Ajax::normalize_tracking_no( 'DPK-2126-5426-1638' ),
			SpeedLine_Tracking_Ajax::normalize_tracking_no( 'DPK-2126-5426-1639' )
		);
	}
}
