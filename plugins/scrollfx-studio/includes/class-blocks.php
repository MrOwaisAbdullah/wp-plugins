<?php
/**
 * Gutenberg hero block registration.
 *
 * @package ScrollFX_Studio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the dynamic hero block. All markup comes from the shared
 * renderer via render_callback; the block saves nothing client-side.
 */
class ScrollFX_Blocks {

	/**
	 * Hooks registration.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_block' ) );
	}

	/**
	 * Registers the block type from its block.json metadata.
	 */
	public function register_block(): void {
		register_block_type(
			SCFX_PLUGIN_DIR . 'blocks/hero',
			array(
				'render_callback' => array( $this, 'render_hero' ),
			)
		);
	}

	/**
	 * Renders the hero via the shared renderer.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public function render_hero( array $attributes ): string {
		return ScrollFX_Renderer::render(
			(int) ( $attributes['sequenceId'] ?? 0 ),
			array(
				'template'           => (string) ( $attributes['template'] ?? '' ),
				'kicker'             => (string) ( $attributes['kicker'] ?? '' ),
				'scrim'              => (int) ( $attributes['scrim'] ?? 0 ),
				'height_vh'          => (int) ( $attributes['heightVh'] ?? 100 ),
				'scroll_length'      => (float) ( $attributes['scrollLength'] ?? 3 ),
				'heading'            => (string) ( $attributes['heading'] ?? '' ),
				'subheading'         => (string) ( $attributes['subheading'] ?? '' ),
				'heading_tag'        => (string) ( $attributes['headingTag'] ?? 'h2' ),
				'disable_pin_mobile' => (bool) ( $attributes['disablePinMobile'] ?? false ),
				'mobile_zoom'        => (bool) ( $attributes['mobileZoom'] ?? false ),
				'easing'             => (string) ( $attributes['easing'] ?? 'linear' ),
				'reverse'            => (bool) ( $attributes['reverse'] ?? false ),
				'mobile_stride'      => (int) ( $attributes['mobileStride'] ?? 1 ),
				'text_animation'     => (string) ( $attributes['textAnimation'] ?? 'fadeUp' ),
				'text_color'         => (string) ( $attributes['textColor'] ?? '' ),
				'accent_color'       => (string) ( $attributes['accentColor'] ?? '' ),
				'heading_font'       => (string) ( $attributes['headingFont'] ?? '' ),
				'heading_size'       => (float) ( $attributes['headingSize'] ?? 0 ),
				'heading_size_unit'  => (string) ( $attributes['headingSizeUnit'] ?? 'px' ),
				'sub_size'           => (int) ( $attributes['subSize'] ?? 0 ),
				'heading_weight'     => (string) ( $attributes['headingWeight'] ?? '' ),
				'heading_tracking'   => (float) ( $attributes['headingTracking'] ?? 0 ),
				'heading_uppercase'  => (bool) ( $attributes['headingUppercase'] ?? false ),
				'text_shadow'        => (bool) ( $attributes['textShadow'] ?? false ),
				'overlay_align'      => (string) ( $attributes['overlayAlign'] ?? 'center' ),
				'overlay_v_position' => (string) ( $attributes['overlayVPosition'] ?? 'bottom' ),
				'cta_text'           => (string) ( $attributes['ctaText'] ?? '' ),
				'cta_url'            => (string) ( $attributes['ctaUrl'] ?? '' ),
				'cta_new_tab'        => (bool) ( $attributes['ctaNewTab'] ?? false ),
				'cta_style'          => (string) ( $attributes['ctaStyle'] ?? 'primary' ),
				'cta2_text'          => (string) ( $attributes['cta2Text'] ?? '' ),
				'cta2_url'           => (string) ( $attributes['cta2Url'] ?? '' ),
				'cta2_new_tab'       => (bool) ( $attributes['cta2NewTab'] ?? false ),
				'cta2_style'         => (string) ( $attributes['cta2Style'] ?? 'ghost' ),
			)
		);
	}
}
