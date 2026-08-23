<?php
/**
 * [scrollfx_hero] shortcode.
 *
 * @package ScrollFX_Studio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Classic-editor/shortcode access to the shared renderer.
 *
 * Usage: [scrollfx_hero id="12" height="100" scroll="3" heading="" subheading=""]
 */
class ScrollFX_Shortcode {

	/**
	 * Hooks registration.
	 */
	public function __construct() {
		add_shortcode( 'scrollfx_hero', array( $this, 'render' ) );
	}

	/**
	 * Renders the shortcode.
	 *
	 * Usage:
	 * [scrollfx_hero id="12" height="100" scroll="3" heading="" subheading=""
	 *   tag="h2" no_pin_mobile="0" zoom_mobile="0" easing="linear"
	 *   reverse="0" stride="1" anim="fadeUp" text_color="" accent_color=""
	 *   font="" size="0" sub_size="0" weight="" tracking="0" uppercase="0"
	 *   shadow="0" align="center" vpos="bottom"]
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string
	 */
	public function render( $atts ): string {
		$atts = shortcode_atts(
			array(
				'id'         => 0,
				'template'   => '',
				'kicker'     => '',
				'scrim'      => 0,
				'height'     => 100,
				'scroll'     => 3,
				'heading'    => '',
				'subheading' => '',
				'tag'        => 'h2',
				'easing'     => 'linear',
				'reverse'    => '0',
				'stride'     => 1,
				'anim'       => 'fadeUp',
				'text_color' => '',
				'accent'     => '',
				'font'       => '',
				'size'       => 0,
				'sub_size'   => 0,
				'weight'     => '',
				'tracking'   => 0,
				'uppercase'  => '0',
				'shadow'     => '0',
				'align'      => 'center',
				'vpos'       => 'bottom',
				'cta_text'   => '',
				'cta_url'    => '',
				'cta_new_tab' => '0',
				'cta_style'  => 'primary',
				'cta2_text'  => '',
				'cta2_url'   => '',
				'cta2_new_tab' => '0',
				'cta2_style' => 'ghost',
			),
			$atts,
			'scrollfx_hero'
		);

		return ScrollFX_Renderer::render(
			absint( $atts['id'] ),
			array(
				'template'           => (string) $atts['template'],
				'kicker'             => (string) $atts['kicker'],
				'scrim'              => (int) $atts['scrim'],
				'height_vh'          => (int) $atts['height'],
				'scroll_length'      => (float) $atts['scroll'],
				'heading'            => $atts['heading'],
				'subheading'         => $atts['subheading'],
				'heading_tag'        => (string) $atts['tag'],
				'easing'             => (string) $atts['easing'],
				'reverse'            => filter_var( $atts['reverse'], FILTER_VALIDATE_BOOLEAN ),
				'mobile_stride'      => (int) $atts['stride'],
				'text_animation'     => (string) $atts['anim'],
				'text_color'         => (string) $atts['text_color'],
				'accent_color'       => (string) $atts['accent'],
				'heading_font'       => (string) $atts['font'],
				'heading_size'       => (int) $atts['size'],
				'sub_size'           => (int) $atts['sub_size'],
				'heading_weight'     => (string) $atts['weight'],
				'heading_tracking'   => (float) $atts['tracking'],
				'heading_uppercase'  => filter_var( $atts['uppercase'], FILTER_VALIDATE_BOOLEAN ),
				'text_shadow'        => filter_var( $atts['shadow'], FILTER_VALIDATE_BOOLEAN ),
				'overlay_align'      => (string) $atts['align'],
				'overlay_v_position' => (string) $atts['vpos'],
				'cta_text'           => (string) $atts['cta_text'],
				'cta_url'            => (string) $atts['cta_url'],
				'cta_new_tab'        => filter_var( $atts['cta_new_tab'], FILTER_VALIDATE_BOOLEAN ),
				'cta_style'          => (string) $atts['cta_style'],
				'cta2_text'          => (string) $atts['cta2_text'],
				'cta2_url'           => (string) $atts['cta2_url'],
				'cta2_new_tab'       => filter_var( $atts['cta2_new_tab'], FILTER_VALIDATE_BOOLEAN ),
				'cta2_style'         => (string) $atts['cta2_style'],
			)
		);
	}
}
