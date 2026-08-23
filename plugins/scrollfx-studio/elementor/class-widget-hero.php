<?php
/**
 * Elementor hero widget.
 *
 * @package ScrollFX_Studio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Core\Kits\Documents\Tabs\Global_Colors;
use Elementor\Core\Kits\Documents\Tabs\Global_Typography;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

/**
 * Scroll-scrubbed video-frame hero widget.
 *
 * Controls follow current Elementor conventions (content/style tabs,
 * grouped typography with selectors, URL controls). Every setting funnels
 * into the shared renderer so block, shortcode, and widget stay identical;
 * typography-group choices are read back server-side and passed as args.
 */
class ScrollFX_Elementor_Widget_Hero extends Widget_Base {

	/**
	 * Widget slug.
	 */
	public function get_name(): string {
		return 'scfx_hero';
	}

	/**
	 * Widget title.
	 */
	public function get_title(): string {
		return __( 'ScrollFX Hero', 'scrollfx-studio' );
	}

	/**
	 * Widget icon.
	 */
	public function get_icon(): string {
		return 'eicon-slides';
	}

	/**
	 * Widget categories.
	 */
	public function get_categories(): array {
		return array( 'scrollfx-studio' );
	}

	/**
	 * Search keywords.
	 */
	public function get_keywords(): array {
		return array( 'scroll', 'video', 'hero', 'sequence', 'animation' );
	}

	/**
	 * Frontend handles this widget needs.
	 */
	public function get_style_depends(): array {
		return array( 'scfx-hero' );
	}

	public function get_script_depends(): array {
		return array( 'scfx-hero' );
	}

	/**
	 * Registers widget controls.
	 */
	protected function register_controls(): void {
		// Content tab.
		$this->sequence_controls();
		$this->display_controls();
		$this->overlay_controls();
		$this->cta_controls();
		$this->motion_controls();
		$this->mobile_controls();

		// Style tab.
		$this->style_controls();
	}

	/**
	 * Sequence + template pickers.
	 */
	private function sequence_controls(): void {
		$this->start_controls_section(
			'section_sequence',
			array(
				'label' => esc_html__( 'Sequence', 'scrollfx-studio' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$options = array( '' => esc_html__( '— Select a sequence —', 'scrollfx-studio' ) );

			$posts = get_posts(
				array(
					'post_type'        => ScrollFX_Post_Types::POST_TYPE,
					'post_status'      => 'publish',
					'numberposts'      => 100,
					'no_found_rows'    => true,
					'suppress_filters' => false,
				)
			);

		foreach ( $posts as $post ) {
			$options[ (string) $post->ID ] = get_the_title( $post );
		}

		$this->add_control(
			'sequence_id',
			array(
				'label'       => esc_html__( 'Scroll Sequence', 'scrollfx-studio' ),
				'type'        => Controls_Manager::SELECT,
				'default'     => '',
				'options'     => $options,
				'label_block' => true,
			)
		);

		$template_options = array( '' => esc_html__( 'Custom (manual settings)', 'scrollfx-studio' ) );
		foreach ( ScrollFX_Templates::all() as $slug => $template ) {
			$template_options[ $slug ] = $template['label'];
		}

		$this->add_control(
			'template',
			array(
				'label'       => esc_html__( 'Template', 'scrollfx-studio' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => $template_options,
				'default'     => '',
				'label_block' => true,
				'description' => esc_html__( 'Presets fill every setting below; your own values always win.', 'scrollfx-studio' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Display setting controls.
	 */
	private function display_controls(): void {
		$this->start_controls_section(
			'section_display',
			array(
				'label' => esc_html__( 'Display', 'scrollfx-studio' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_responsive_control(
			'height_vh',
			array(
				'label'      => esc_html__( 'Hero height', 'scrollfx-studio' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'vh' ),
				'range'      => array(
					'vh' => array(
						'min'  => 40,
						'max'  => 100,
						'step' => 5,
					),
				),
				'default'    => array(
					'unit' => 'vh',
					'size' => 100,
				),
				'selectors'  => array(
					'{{WRAPPER}} .scfx-hero' => '--scfx-height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'scroll_length',
			array(
				'label'       => esc_html__( 'Scroll length', 'scrollfx-studio' ),
				'type'        => Controls_Manager::NUMBER,
				'min'         => 0.5,
				'max'         => 6,
				'step'        => 0.5,
				'default'     => 3,
				'description' => esc_html__( 'Scroll distance in viewport heights (e.g. 3 = three screens of scroll to play the sequence).', 'scrollfx-studio' ),
			)
		);

		$this->add_control(
			'scrim',
			array(
				'label'       => esc_html__( 'Scrim strength', 'scrollfx-studio' ),
				'type'        => Controls_Manager::SLIDER,
				'size_units'  => array( '%' ),
				'range'       => array(
					'%' => array(
						'min'  => 0,
						'max'  => 100,
						'step' => 5,
					),
				),
				'default'     => array(
					'unit' => '%',
					'size' => 0,
				),
				'description' => esc_html__( 'Dark readability gradient over bright footage.', 'scrollfx-studio' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Overlay text controls.
	 */
	private function overlay_controls(): void {
		$this->start_controls_section(
			'section_overlay',
			array(
				'label' => esc_html__( 'Overlay Text', 'scrollfx-studio' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'kicker',
			array(
				'label'       => esc_html__( 'Kicker (eyebrow line)', 'scrollfx-studio' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'heading',
			array(
				'label'       => esc_html__( 'Heading', 'scrollfx-studio' ),
				'type'        => Controls_Manager::TEXT,
				/* translators: The | splits the heading into an accent-colored part. */
				'description' => esc_html__( 'Use | to split the heading into an accent-colored second tone.', 'scrollfx-studio' ),
				'default'     => '',
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'subheading',
			array(
				'label'       => esc_html__( 'Subheading', 'scrollfx-studio' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'heading_tag',
			array(
				'label'       => esc_html__( 'HTML tag', 'scrollfx-studio' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => array(
					'h1'   => 'H1',
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
					'div'  => 'div',
					'span' => 'span',
					'p'    => 'p',
				),
				'default'     => 'h2',
				'label_block' => true,
			)
		);

		$this->add_control(
			'text_animation',
			array(
				'label'       => esc_html__( 'Text animation', 'scrollfx-studio' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => array(
					'none'      => esc_html__( 'None', 'scrollfx-studio' ),
					'fadeUp'    => esc_html__( 'Fade up', 'scrollfx-studio' ),
					'wordRise'  => esc_html__( 'Word rise', 'scrollfx-studio' ),
					'blurFocus' => esc_html__( 'Blur focus', 'scrollfx-studio' ),
					'fall'      => esc_html__( 'Falling blocks', 'scrollfx-studio' ),
				),
				'default'     => 'fadeUp',
				'label_block' => true,
			)
		);

		$this->add_control(
			'overlay_align',
			array(
				'label'   => esc_html__( 'Horizontal alignment', 'scrollfx-studio' ),
				'type'    => Controls_Manager::CHOOSE,
				'options' => array(
					'left'   => array(
						'title' => esc_html__( 'Left', 'scrollfx-studio' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center' => array(
						'title' => esc_html__( 'Center', 'scrollfx-studio' ),
						'icon'  => 'eicon-text-align-center',
					),
					'right'  => array(
						'title' => esc_html__( 'Right', 'scrollfx-studio' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'default' => 'center',
			)
		);

		$this->add_control(
			'overlay_v_position',
			array(
				'label'   => esc_html__( 'Vertical position', 'scrollfx-studio' ),
				'type'    => Controls_Manager::CHOOSE,
				'options' => array(
					'top'    => array(
						'title' => esc_html__( 'Top', 'scrollfx-studio' ),
						'icon'  => 'eicon-v-align-top',
					),
					'center' => array(
						'title' => esc_html__( 'Center', 'scrollfx-studio' ),
						'icon'  => 'eicon-v-align-middle',
					),
					'bottom' => array(
						'title' => esc_html__( 'Bottom', 'scrollfx-studio' ),
						'icon'  => 'eicon-v-align-bottom',
					),
				),
				'default' => 'bottom',
				'toggle'  => true,
			)
		);

		$this->end_controls_section();
	}

	/**
	 * CTA button controls.
	 */
	private function cta_controls(): void {
		$this->start_controls_section(
			'section_cta',
			array(
				'label' => esc_html__( 'Call to Action', 'scrollfx-studio' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'cta_text',
			array(
				'label'       => esc_html__( 'Button text', 'scrollfx-studio' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'cta_url',
			array(
				'label'       => esc_html__( 'Button link', 'scrollfx-studio' ),
				'type'        => Controls_Manager::URL,
				'options'     => array( 'url', 'is_external', 'nofollow' ),
				'default'     => array(
					'url'         => '',
					'is_external' => false,
					'nofollow'    => false,
				),
				'placeholder' => 'https://',
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'cta_style',
			array(
				'label'       => esc_html__( 'Button style', 'scrollfx-studio' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => array(
					'primary' => esc_html__( 'Primary (accent fill)', 'scrollfx-studio' ),
					'ghost'   => esc_html__( 'Ghost (outline)', 'scrollfx-studio' ),
					'pill'    => esc_html__( 'Pill', 'scrollfx-studio' ),
				),
				'default'     => 'primary',
				'label_block' => true,
			)
		);

		$this->add_control(
			'cta_heading_divider',
			array(
				'type' => Controls_Manager::DIVIDER,
			)
		);

		$this->add_control(
			'cta2_text',
			array(
				'label'       => esc_html__( 'Second button text', 'scrollfx-studio' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'cta2_url',
			array(
				'label'       => esc_html__( 'Second button link', 'scrollfx-studio' ),
				'type'        => Controls_Manager::URL,
				'options'     => array( 'url', 'is_external', 'nofollow' ),
				'default'     => array(
					'url'         => '',
					'is_external' => false,
					'nofollow'    => false,
				),
				'placeholder' => 'https://',
				'label_block' => true,
				'dynamic'     => array( 'active' => true ),
			)
		);

		$this->add_control(
			'cta2_style',
			array(
				'label'       => esc_html__( 'Second button style', 'scrollfx-studio' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => array(
					'primary' => esc_html__( 'Primary (accent fill)', 'scrollfx-studio' ),
					'ghost'   => esc_html__( 'Ghost (outline)', 'scrollfx-studio' ),
					'pill'    => esc_html__( 'Pill', 'scrollfx-studio' ),
				),
				'default'     => 'ghost',
				'label_block' => true,
				'condition'   => array( 'cta2_text!' => '' ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Motion controls: easing, direction, mobile stride.
	 */
	private function motion_controls(): void {
		$this->start_controls_section(
			'section_motion',
			array(
				'label' => esc_html__( 'Motion', 'scrollfx-studio' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'easing',
			array(
				'label'       => esc_html__( 'Scroll easing', 'scrollfx-studio' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => array(
					'linear'    => esc_html__( 'Linear', 'scrollfx-studio' ),
					'easeIn'    => esc_html__( 'Ease in', 'scrollfx-studio' ),
					'easeOut'   => esc_html__( 'Ease out', 'scrollfx-studio' ),
					'easeInOut' => esc_html__( 'Ease in-out', 'scrollfx-studio' ),
				),
				'default'     => 'linear',
				'label_block' => true,
			)
		);

		$this->add_control(
			'reverse',
			array(
				'label'        => esc_html__( 'Reverse playback', 'scrollfx-studio' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'mobile_stride',
			array(
				'label'       => esc_html__( 'Mobile frame stride', 'scrollfx-studio' ),
				'type'        => Controls_Manager::SELECT,
				'options'     => array(
					'1' => esc_html__( 'All frames', 'scrollfx-studio' ),
					'2' => esc_html__( 'Every 2nd frame (half download)', 'scrollfx-studio' ),
					'3' => esc_html__( 'Every 3rd frame (third download)', 'scrollfx-studio' ),
				),
				'default'     => '1',
				'label_block' => true,
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Mobile behavior controls.
	 */
	private function mobile_controls(): void {
		$this->start_controls_section(
			'section_mobile',
			array(
				'label' => esc_html__( 'Mobile', 'scrollfx-studio' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'disable_pin_mobile',
			array(
				'label'        => esc_html__( 'Disable pin on mobile', 'scrollfx-studio' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->add_control(
			'mobile_zoom',
			array(
				'label'        => esc_html__( 'Zoom in on mobile', 'scrollfx-studio' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Style-tab controls: colors and grouped typography with selectors.
	 */
	private function style_controls(): void {
		$this->start_controls_section(
			'section_colors',
			array(
				'label' => esc_html__( 'Colors', 'scrollfx-studio' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'text_color',
			array(
				'label'     => esc_html__( 'Text color', 'scrollfx-studio' ),
				'type'      => Controls_Manager::COLOR,
				'global'    => array( 'default' => Global_Colors::COLOR_TEXT ),
				'selectors' => array(
					'{{WRAPPER}} .scfx-hero__overlay' => '--scfx-text-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'accent_color',
			array(
				'label'       => esc_html__( 'Accent color', 'scrollfx-studio' ),
				'type'        => Controls_Manager::COLOR,
				'global'      => array( 'default' => Global_Colors::COLOR_ACCENT ),
				'description' => esc_html__( 'Second heading tone and primary CTA background.', 'scrollfx-studio' ),
				'selectors'   => array(
					'{{WRAPPER}} .scfx-hero' => '--scfx-accent: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'text_shadow',
			array(
				'label'        => esc_html__( 'Stronger text shadow', 'scrollfx-studio' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => '',
				'selectors'    => array(
					'{{WRAPPER}} .scfx-hero__overlay' => 'text-shadow: 0 2px 18px rgba(0,0,0,0.75), 0 1px 4px rgba(0,0,0,0.6);',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_typography',
			array(
				'label' => esc_html__( 'Typography', 'scrollfx-studio' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'heading_typography',
				'selector' => '{{WRAPPER}} .scfx-hero__heading',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_PRIMARY ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'sub_typography',
				'selector' => '{{WRAPPER}} .scfx-hero__subheading',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_TEXT ),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'kicker_typography',
				'selector' => '{{WRAPPER}} .scfx-hero__kicker',
				'global'   => array( 'default' => Global_Typography::TYPOGRAPHY_ACCENT ),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Reads a typography-group choice into a renderer arg when set.
	 *
	 * @param array $settings Widget settings.
	 * @param string $name    Group control name.
	 * @return array Partial args (size/unit/weight/tracking/uppercase/font).
	 */
	private function typography_args( array $settings, string $name ): array {
		$group = isset( $settings[ $name ] ) && is_array( $settings[ $name ] ) ? $settings[ $name ] : array();
		$args  = array();

		if ( isset( $group['font_size']['size'] ) && '' !== $group['font_size']['size'] ) {
			$key = str_contains( $name, 'heading' ) ? 'heading_size' : 'sub_size';

			// Only the heading supports vw units; others clamp to px.
			$args['heading_size_unit'] = 'px';
			if ( 'heading_size' === $key && isset( $group['font_size']['unit'] ) ) {
				$args['heading_size_unit'] = 'vw' === $group['font_size']['unit'] ? 'vw' : 'px';
			}
			$args[ $key ] = (float) $group['font_size']['size'];
		}

		if ( ! empty( $group['font_weight'] ) ) {
			$args['heading_weight'] = (string) $group['font_weight'];
		}

		if ( isset( $group['letter_spacing']['size'] ) && '' !== $group['letter_spacing']['size'] ) {
			if ( 'em' === ( $group['letter_spacing']['unit'] ?? 'px' ) ) {
				$args['heading_tracking'] = (float) $group['letter_spacing']['size'];
			}
		}

		if ( ! empty( $group['text_transform'] ) ) {
			$args['heading_uppercase'] = 'uppercase' === $group['text_transform'];
		}

		if ( ! empty( $group['font_family'] ) ) {
			// Literal family string from Elementor (incl. Google Fonts it loads itself).
			$args['heading_font_custom'] = (string) $group['font_family'];
		}

		return $args;
	}

	/**
	 * Hero height arg for the renderer.
	 *
	 * When any device height is customized, Elementor's responsive
	 * selectors emit --scfx-height per breakpoint; the renderer must not
	 * print an inline value because inline styles override media queries.
	 *
	 * @param array $settings Widget settings.
	 * @return int Height in vh.
	 */
	private function height_arg( array $settings ): int {
		foreach ( array( 'height_vh', 'height_vh_tablet', 'height_vh_mobile' ) as $key ) {
			$size = $settings[ $key ]['size'] ?? '';
			if ( '' !== $size && 100 !== (int) $size ) {
				return 100;
			}
		}

		return isset( $settings['height_vh']['size'] ) ? (int) $settings['height_vh']['size'] : 100;
	}

	/**
	 * Renders the hero through the shared renderer.
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();

		// NUMBER control stores a scalar; legacy slider data is ['size' => n].
		$scroll_length = $settings['scroll_length'] ?? 3;
		if ( is_array( $scroll_length ) ) {
			$scroll_length = $scroll_length['size'] ?? 3;
		}

		$args = array_merge(
			array(
				'height_vh'          => $this->height_arg( $settings ),
				'scroll_length'      => (float) $scroll_length,
				'scrim'              => isset( $settings['scrim']['size'] ) ? (int) $settings['scrim']['size'] : 0,
				'template'           => (string) ( $settings['template'] ?? '' ),
				'kicker'             => (string) ( $settings['kicker'] ?? '' ),
				'heading'            => (string) ( $settings['heading'] ?? '' ),
				'subheading'         => (string) ( $settings['subheading'] ?? '' ),
				'heading_tag'        => (string) ( $settings['heading_tag'] ?? 'h2' ),
				'disable_pin_mobile' => 'yes' === ( $settings['disable_pin_mobile'] ?? '' ),
				'mobile_zoom'        => 'yes' === ( $settings['mobile_zoom'] ?? '' ),
				'easing'             => (string) ( $settings['easing'] ?? 'linear' ),
				'reverse'            => 'yes' === ( $settings['reverse'] ?? '' ),
				'mobile_stride'      => (int) ( $settings['mobile_stride'] ?? 1 ),
				'text_animation'     => (string) ( $settings['text_animation'] ?? 'fadeUp' ),
				'text_color'         => (string) ( $settings['text_color'] ?? '' ),
				'accent_color'       => (string) ( $settings['accent_color'] ?? '' ),
				'text_shadow'        => 'yes' === ( $settings['text_shadow'] ?? '' ),
				'overlay_align'      => (string) ( $settings['overlay_align'] ?? 'center' ),
				'overlay_v_position' => (string) ( $settings['overlay_v_position'] ?? 'bottom' ),
				'cta_text'           => (string) ( $settings['cta_text'] ?? '' ),
				'cta_url'            => isset( $settings['cta_url']['url'] ) ? (string) $settings['cta_url']['url'] : '',
				'cta_new_tab'        => ! empty( $settings['cta_url']['is_external'] ),
				'cta_nofollow'       => ! empty( $settings['cta_url']['nofollow'] ),
				'cta_style'          => (string) ( $settings['cta_style'] ?? 'primary' ),
				'cta2_text'          => (string) ( $settings['cta2_text'] ?? '' ),
				'cta2_url'           => isset( $settings['cta2_url']['url'] ) ? (string) $settings['cta2_url']['url'] : '',
				'cta2_new_tab'       => ! empty( $settings['cta2_url']['is_external'] ),
				'cta2_nofollow'      => ! empty( $settings['cta2_url']['nofollow'] ),
				'cta2_style'         => (string) ( $settings['cta2_style'] ?? 'ghost' ),
			),
			$this->typography_args( $settings, 'heading_typography' ),
			$this->typography_args( $settings, 'sub_typography' ),
			$this->typography_args( $settings, 'kicker_typography' )
		);

		echo ScrollFX_Renderer::render( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer escapes all output.
			absint( $settings['sequence_id'] ?? 0 ),
			$args
		);
	}
}
