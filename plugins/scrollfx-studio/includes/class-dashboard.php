<?php
/**
 * ScrollFX Studio dashboard — the custom (non-WP-look) admin app.
 *
 * Renders a bare mount point and boots the React bundle from build/dashboard.js.
 * WP chrome is hidden on this screen only; the app provides its own navigation
 * and an escape link back to wp-admin.
 *
 * @package ScrollFX_Studio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers and equips the dashboard screen.
 */
class ScrollFX_Dashboard {

	/**
	 * Our screen's hook suffix, captured at registration.
	 *
	 * @var string
	 */
	private string $hook_suffix = '';

	/**
	 * Hooks registration.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_page' ) );
		add_action( 'admin_menu', array( $this, 'hide_native_submenus' ), 5 );
		add_action( 'admin_menu', array( $this, 'order_menu' ), 99 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Removes native CPT "All" and "Add New" submenus that duplicate
	 * the dashboard's Library and New Sequence views.
	 */
	public function hide_native_submenus(): void {
		$parent = 'edit.php?post_type=' . ScrollFX_Post_Types::POST_TYPE;

		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		global $submenu;

		if ( ! isset( $submenu[ $parent ] ) ) {
			return;
		}

		foreach ( $submenu[ $parent ] as $key => $item ) {
			// Keep our dashboard and prompts; remove native CPT items.
			if ( isset( $item[2] ) && in_array( $item[2], array( 'edit.php?post_type=scfx_sequence', 'post-new.php?post_type=scfx_sequence' ), true ) ) {
				unset( $submenu[ $parent ][ $key ] );
			}
		}
	}

	/**
	 * Puts Dashboard at the top of the ScrollFX Studio submenu.
	 */
	public function order_menu(): void {
		$parent = 'edit.php?post_type=' . ScrollFX_Post_Types::POST_TYPE;

		if ( ! isset( $GLOBALS['submenu'][ $parent ] ) ) {
			return;
		}

		$sub     = &$GLOBALS['submenu'][ $parent ];
		$found   = null;
		$reindex = array();

		foreach ( $sub as $item ) {
			if ( 'scfx-dashboard' === $item[2] ) {
				$found = $item;
			} else {
				$reindex[] = $item;
			}
		}

		if ( $found ) {
			array_unshift( $reindex, $found );
			$sub = $reindex;
		}
	}

	/**
	 * Adds Dashboard as the first item under the ScrollFX Studio menu.
	 */
	public function register_page(): void {
		$this->hook_suffix = add_submenu_page(
			'edit.php?post_type=' . ScrollFX_Post_Types::POST_TYPE,
			__( 'Dashboard', 'scrollfx-studio' ),
			__( 'Dashboard', 'scrollfx-studio' ),
			'upload_files',
			'scfx-dashboard',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Assets only on the dashboard screen (exact hook-suffix match).
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue( string $hook ): void {
		if ( $hook !== $this->hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'scfx-dashboard',
			SCFX_PLUGIN_URL . 'assets/dashboard.css',
			array(),
			ScrollFX_Assets::version( 'assets/dashboard.css' )
		);

		wp_enqueue_script(
			'scfx-extractor',
			SCFX_PLUGIN_URL . 'assets/scfx-extractor.js',
			array(),
			ScrollFX_Assets::version( 'assets/scfx-extractor.js' ),
			true
		);

		$asset_file = SCFX_PLUGIN_DIR . 'build/dashboard.asset.php';
		$deps       = array( 'wp-element', 'wp-api-fetch', 'wp-i18n' );
		$version    = ScrollFX_Assets::version( 'build/dashboard.js' );

		if ( file_exists( $asset_file ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local build manifest.
			$manifest = include $asset_file;
			if ( isset( $manifest['dependencies'], $manifest['version'] ) ) {
				$deps    = $manifest['dependencies'];
				$version = $manifest['version'];
			}
		}

		wp_register_script(
			'scfx-dashboard',
			SCFX_PLUGIN_URL . 'build/dashboard.js',
			$deps,
			$version,
			true
		);

		wp_set_script_translations( 'scfx-dashboard', 'scrollfx-studio' );

		wp_localize_script(
			'scfx-dashboard',
			'SCFXD',
			array(
				'restNonce'  => wp_create_nonce( 'wp_rest' ),
				'restUrl'    => esc_url_raw( rest_url() ),
				'templates'  => ScrollFX_Templates::all(),
				'settings'   => wp_parse_args(
					(array) get_option( 'scfx_settings', array() ),
					ScrollFX_Rest::setting_defaults()
				),
				'promptsUrl' => esc_url( admin_url( 'admin.php?page=scfx-prompts' ) ),
				'i18n'       => array(
					'library'     => __( 'Library', 'scrollfx-studio' ),
					'newSequence' => __( 'New Sequence', 'scrollfx-studio' ),
					'templates'   => __( 'Templates', 'scrollfx-studio' ),
					'settings'    => __( 'Settings', 'scrollfx-studio' ),
					'wpAdmin'     => __( 'WP Admin', 'scrollfx-studio' ),
				),
			)
		);

		wp_enqueue_script( 'scfx-dashboard' );
	}

	/**
	 * Renders the bare React mount point.
	 */
	public function render_page(): void {
		echo '<div id="scfx-dashboard" class="scfxd"></div>';
	}
}
