<?php
/**
 * Registers the Scroll Sequence custom post type, its meta, and file cleanup.
 *
 * @package ScrollFX_Studio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Custom post type backing the central sequence library.
 *
 * Each post represents one video that was converted into a frame sequence.
 * Frames live outside the media library under
 * `{uploads}/scfx-frames/{post_id}/frame-{ddd}.{ext}` and are described by
 * post meta so every consumer (block, Elementor widget, shortcode) renders
 * from the same metadata.
 */
class ScrollFX_Post_Types {

	public const POST_TYPE = 'scfx_sequence';

	/**
	 * Hooks registration.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'init', array( $this, 'register_meta' ) );
		add_action( 'before_delete_post', array( $this, 'maybe_delete_frame_dir' ) );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'filter_columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'render_column' ), 10, 2 );
	}

	/**
	 * Registers the sequence post type.
	 */
	public function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'        => array(
					'name'          => __( 'Scroll Sequences', 'scrollfx-studio' ),
					'singular_name' => __( 'Scroll Sequence', 'scrollfx-studio' ),
					'add_new'       => __( 'Add New', 'scrollfx-studio' ),
					'add_new_item'  => __( 'Add New Scroll Sequence', 'scrollfx-studio' ),
					'edit_item'     => __( 'Edit Scroll Sequence', 'scrollfx-studio' ),
					'new_item'      => __( 'New Scroll Sequence', 'scrollfx-studio' ),
					'search_items'  => __( 'Search Scroll Sequences', 'scrollfx-studio' ),
					'not_found'     => __( 'No scroll sequences found.', 'scrollfx-studio' ),
					'all_items'     => __( 'All Scroll Sequences', 'scrollfx-studio' ),
					'menu_name'     => __( 'ScrollFX Studio', 'scrollfx-studio' ),
				),
				'public'        => false,
				'show_ui'       => true,
				'show_in_rest'  => true,
				'rest_base'     => 'sequences',
				'supports'      => array( 'title' ),
				'has_archive'   => false,
				'rewrite'       => false,
				'menu_position' => 58,
				'menu_icon'     => 'dashicons-images-alt2',
			)
		);
	}

	/**
	 * Registers sequence meta. Exposed read-only to REST (show_in_rest) so
	 * editor UIs can read state; writes go exclusively through the plugin's
	 * own finalize endpoint.
	 */
	public function register_meta(): void {
		register_meta(
			'post',
			'_scfx_frame_count',
			array(
				'type'              => 'integer',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'absint',
				'default'           => 0,
			)
		);

		register_meta(
			'post',
			'_scfx_frame_ext',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => array( $this, 'sanitize_ext' ),
				'default'           => '',
			)
		);

		foreach ( array( '_scfx_width', '_scfx_height', '_scfx_total_bytes' ) as $key ) {
			register_meta(
				'post',
				$key,
				array(
					'type'              => 'integer',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => 'absint',
					'default'           => 0,
				)
			);
		}
	}

	/**
	 * Restricts the frame extension meta to supported values.
	 *
	 * @param string $value Raw value.
	 * @return string Sanitized extension or empty string.
	 */
	public function sanitize_ext( string $value ): string {
		return in_array( $value, array( 'webp', 'jpeg' ), true ) ? $value : '';
	}

	/**
	 * Absolute path to a sequence's frame directory.
	 *
	 * @param int $sequence_id Sequence post ID.
	 * @return string Directory path.
	 */
	public static function get_frames_dir( int $sequence_id ): string {
		$uploads = wp_upload_dir();
		return $uploads['basedir'] . '/scfx-frames/' . $sequence_id;
	}

	/**
	 * Public URL base for a sequence's frames (no trailing filename).
	 *
	 * @param int $sequence_id Sequence post ID.
	 * @return string URL prefix ending in "frame-".
	 */
	public static function get_frames_url_base( int $sequence_id ): string {
		$uploads = wp_upload_dir();
		return $uploads['baseurl'] . '/scfx-frames/' . $sequence_id . '/frame-';
	}

	/**
	 * Deletes a sequence's frame directory when its post is deleted.
	 *
	 * @param int $post_id Post being deleted.
	 */
	public function maybe_delete_frame_dir( int $post_id ): void {
		if ( self::POST_TYPE !== get_post_type( $post_id ) ) {
			return;
		}

		self::delete_dir( self::get_frames_dir( $post_id ) );
	}

	/**
	 * Recursively deletes a directory. Paths are always built internally
	 * from an integer ID; no user input reaches this function.
	 *
	 * @param string $dir Directory to remove.
	 */
	public static function delete_dir( string $dir ): void {
		if ( ! is_dir( $dir ) ) {
			return;
		}

		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ),
			RecursiveIteratorIterator::CHILD_FIRST
		);

		foreach ( $iterator as $file ) {
			if ( $file->isDir() ) {
				@rmdir( $file->getPathname() );
			} else {
				@unlink( $file->getPathname() );
			}
		}

		@rmdir( $dir );
	}

	/**
	 * Adds detail columns to the sequence list table.
	 *
	 * @param array $columns Existing columns.
	 * @return array Modified columns.
	 */
	public function filter_columns( array $columns ): array {
		$columns['scfx_frames'] = __( 'Frames', 'scrollfx-studio' );
		$columns['scfx_size']   = __( 'Dimensions', 'scrollfx-studio' );
		$columns['scfx_weight'] = __( 'Sequence Size', 'scrollfx-studio' );

		return $columns;
	}

	/**
	 * Renders the custom list table columns.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Post ID.
	 */
	public function render_column( string $column, int $post_id ): void {
		if ( 'scfx_frames' === $column ) {
			$count = (int) get_post_meta( $post_id, '_scfx_frame_count', true );
			echo esc_html( $count > 0 ? number_format_i18n( $count ) : '—' );
			return;
		}

		if ( 'scfx_size' === $column ) {
			$width  = (int) get_post_meta( $post_id, '_scfx_width', true );
			$height = (int) get_post_meta( $post_id, '_scfx_height', true );
			echo esc_html( $width > 0 && $height > 0 ? $width . ' × ' . $height : '—' );
			return;
		}

		if ( 'scfx_weight' === $column ) {
			$total = (int) get_post_meta( $post_id, '_scfx_total_bytes', true );
			echo esc_html( $total > 0 ? size_format( $total ) : '—' );
		}
	}
}
