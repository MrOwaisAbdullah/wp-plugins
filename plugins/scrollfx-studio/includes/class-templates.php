<?php
/**
 * Template presets for the hero widget.
 *
 * Each preset is a complete renderer-arg set modeled on proven scroll-hero
 * designs; explicit arguments always win over preset values.
 *
 * @package ScrollFX_Studio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registry of built-in hero templates.
 */
class ScrollFX_Templates {

	/**
	 * Returns one template by slug, or null.
	 *
	 * @param string $slug Template slug.
	 * @return array|null
	 */
	public static function get( string $slug ): ?array {
		$templates = self::all();
		return isset( $templates[ $slug ] ) ? $templates[ $slug ] : null;
	}

	/**
	 * All registered templates, filterable for extensions.
	 *
	 * @return array slug => { label, description, args }
	 */
	public static function all(): array {
		$templates = array(
			'fintech-launch'        => array(
				'label'       => __( 'Fintech Launch', 'scrollfx-studio' ),
				/* translators: Template description. */
				'description' => __( 'Centered product-launch stack with pill CTA.', 'scrollfx-studio' ),
				'args'        => array(
					'text_animation'     => 'fadeUp',
					'easing'             => 'linear',
					'overlay_align'      => 'center',
					'overlay_v_position' => 'center',
					'heading_font'       => 'system',
					'heading_size'       => 68,
					'heading_size_unit'  => 'px',
					'heading_weight'     => '700',
					'heading_tracking'   => -0.02,
					'sub_size'           => 15,
					'text_color'         => '#111111',
					'accent_color'       => '#111111',
					'text_shadow'        => false,
					'cta_style'          => 'pill',
					'cta2_style'         => 'ghost',
					'scrim'              => 0,
				),
			),
			'cinematic-statement'   => array(
				'label'       => __( 'Cinematic Statement', 'scrollfx-studio' ),
				'description' => __( 'Full-bleed footage, upper-center mixed-weight headline.', 'scrollfx-studio' ),
				'args'        => array(
					'text_animation'     => 'fadeUp',
					'easing'             => 'easeOut',
					'overlay_align'      => 'center',
					'overlay_v_position' => 'top',
					'heading_font'       => 'system',
					'heading_size'       => 56,
					'heading_size_unit'  => 'px',
					'heading_weight'     => '500',
					'heading_tracking'   => -0.01,
					'sub_size'           => 17,
					'text_color'         => '#ffffff',
					'accent_color'       => '#ffffff',
					'text_shadow'        => true,
					'scrim'              => 25,
				),
			),
			'oversized-editorial'   => array(
				'label'       => __( 'Oversized Editorial', 'scrollfx-studio' ),
				'description' => __( 'Viewport-spanning display type over luxury footage.', 'scrollfx-studio' ),
				'args'        => array(
					'text_animation'     => 'blurFocus',
					'easing'             => 'easeInOut',
					'overlay_align'      => 'center',
					'overlay_v_position' => 'center',
					'heading_font'       => 'display',
					'heading_size'       => 16,
					'heading_size_unit'  => 'vw',
					'heading_weight'     => '900',
					'heading_tracking'   => -0.04,
					'heading_uppercase'  => true,
					'sub_size'           => 13,
					'text_color'         => '#ffffff',
					'accent_color'       => '#ffffff',
					'text_shadow'        => true,
					'scrim'              => 20,
				),
			),
			'character-reveal'      => array(
				'label'       => __( 'Character Reveal', 'scrollfx-studio' ),
				'description' => __( 'Lower-third cinematic title with kicker and two-tone heading.', 'scrollfx-studio' ),
				'args'        => array(
					'text_animation'     => 'wordRise',
					'easing'             => 'easeInOut',
					'overlay_align'      => 'left',
					'overlay_v_position' => 'bottom',
					'heading_font'       => 'display',
					'heading_size'       => 76,
					'heading_size_unit'  => 'px',
					'heading_weight'     => '800',
					'heading_tracking'   => -0.02,
					'text_color'         => '#ffffff',
					'accent_color'       => '#f04a3a',
					'text_shadow'        => true,
					'scrim'              => 35,
				),
			),
			'beauty-editorial'      => array(
				'label'       => __( 'Beauty Editorial', 'scrollfx-studio' ),
				'description' => __( 'Dark single-line statement over bright footage, no clutter.', 'scrollfx-studio' ),
				'args'        => array(
					'text_animation'     => 'wordRise',
					'easing'             => 'linear',
					'overlay_align'      => 'left',
					'overlay_v_position' => 'center',
					'heading_font'       => 'rounded',
					'heading_size'       => 6.5,
					'heading_size_unit'  => 'vw',
					'heading_weight'     => '700',
					'heading_tracking'   => -0.03,
					'text_color'         => '#2b2b2b',
					'accent_color'       => '#2b2b2b',
					'text_shadow'        => false,
					'scrim'              => 0,
				),
			),
		);

		/**
		 * Filter the template registry (add or replace presets).
		 *
		 * @param array $templates slug => template config.
		 */
		return apply_filters( 'scrollfx_studio_templates', $templates );
	}
}
