<?php
/**
 * Elementor integration loader.
 *
 * @package ScrollFX_Studio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the plugin's Elementor category and hero widget.
 *
 * Instantiated only when Elementor is active (see scfx_maybe_init_elementor()
 * in the bootstrap), so Elementor classes are safe to reference here.
 */
class ScrollFX_Elementor {

	/**
	 * Hooks registration.
	 */
	public function __construct() {
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );
	}

	/**
	 * Adds the plugin's widget category.
	 *
	 * @param object $elements_manager Elementor elements manager.
	 */
	public function register_category( $elements_manager ): void {
		$elements_manager->add_category(
			'scrollfx-studio',
			array(
				'title' => __( 'ScrollFX Studio', 'scrollfx-studio' ),
				'icon'  => 'eicon-slider-push',
			)
		);
	}

	/**
	 * Registers the hero widget.
	 *
	 * @param object $widgets_manager Elementor widgets manager.
	 */
	public function register_widget( $widgets_manager ): void {
		require_once SCFX_PLUGIN_DIR . 'elementor/class-widget-hero.php';
		$widgets_manager->register( new ScrollFX_Elementor_Widget_Hero() );
	}
}
