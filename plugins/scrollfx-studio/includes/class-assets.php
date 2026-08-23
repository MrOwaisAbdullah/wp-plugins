<?php
/**
 * Asset registration for frontend and block-editor contexts.
 *
 * @package ScrollFX_Studio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers all plugin scripts/styles and enqueues the editor bundle.
 *
 * Frontend assets are registered here but enqueued only by the renderer,
 * so they load exclusively on pages that contain a hero. Editor assets are
 * registered and enqueued only inside the block editor.
 */
class ScrollFX_Assets {

	/**
	 * Hooks registration.
	 */
	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_frontend' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'register_editor' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_editor' ) );
	}

	/**
	 * Returns a cache-busting version based on file modification time so
	 * every rebuild invalidates browser caches (SCFX_VERSION alone would
	 * serve stale bundles across releases of the same version).
	 *
	 * @param string $relative Path relative to the plugin root.
	 * @return string Version string.
	 */
	public static function version( string $relative ): string {
		$path = SCFX_PLUGIN_DIR . $relative;
		$mtime = file_exists( $path ) ? filemtime( $path ) : false;

		return $mtime ? (string) $mtime : SCFX_VERSION;
	}

	/**
	 * Registers (but does not enqueue) frontend assets.
	 */
	public function register_frontend(): void {
		wp_register_script(
			'scfx-hero',
			SCFX_PLUGIN_URL . 'assets/hero.js',
			array(),
			self::version( 'assets/hero.js' ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_register_style(
			'scfx-hero',
			SCFX_PLUGIN_URL . 'assets/hero.css',
			array(),
			self::version( 'assets/hero.css' )
		);
	}

	/**
	 * Registers editor-side handles. Runs in admin where
	 * `wp_enqueue_scripts` never fires; re-registering the same handles is
	 * harmless and keeps block.json handle references resolvable.
	 */
	public function register_editor(): void {
		wp_register_script(
			'scfx-extractor',
			SCFX_PLUGIN_URL . 'assets/scfx-extractor.js',
			array(),
			self::version( 'assets/scfx-extractor.js' ),
			true
		);

		wp_register_script(
			'scfx-editor',
			SCFX_PLUGIN_URL . 'build/index.js',
			array(
				'scfx-extractor',
				'wp-blocks',
				'wp-element',
				'wp-block-editor',
				'wp-components',
				'wp-data',
				'wp-plugins',
				'wp-edit-post',
				'wp-editor',
				'wp-api-fetch',
				'wp-server-side-render',
				'wp-i18n',
			),
			self::version( 'build/index.js' ),
			true
		);

		$templates = array();
		foreach ( ScrollFX_Templates::all() as $slug => $template ) {
			$templates[] = array(
				'slug'        => $slug,
				'label'       => $template['label'],
				'description' => $template['description'],
			);
		}
		wp_add_inline_script(
			'scfx-editor',
			'window.SCFX_TEMPLATES=' . wp_json_encode( $templates ) . ';'
		);

		if ( ! wp_style_is( 'scfx-hero', 'registered' ) ) {
			$this->register_frontend();
		}
	}

	/**
	 * Enqueues the editor bundle plus panel styles inside the block editor.
	 */
	public function enqueue_editor(): void {
		$this->register_editor();
		wp_enqueue_script( 'scfx-editor' );

		wp_enqueue_style(
			'scfx-editor',
			SCFX_PLUGIN_URL . 'assets/editor.css',
			array( 'scfx-hero' ),
			self::version( 'assets/editor.css' )
		);
	}

	/**
	 * Enqueues the hero engine on pages that render a hero.
	 */
	public static function enqueue(): void {
		wp_enqueue_script( 'scfx-hero' );
		wp_enqueue_style( 'scfx-hero' );
	}
}
