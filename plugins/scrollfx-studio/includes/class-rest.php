<?php
/**
 * REST API controller for sequence creation, frame uploads, and finalization.
 *
 * @package ScrollFX_Studio
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST endpoints backing the in-browser video-to-frames extractor.
 *
 * Namespace: scrollfx-studio/v1
 *
 * Security model:
 * - Every route requires `upload_files`; per-sequence routes additionally
 *   require `edit_post` on that exact post.
 * - Frame bodies are validated by magic bytes (WebP/JPEG only), capped in
 *   size and count, and written to fixed server-side filenames built from an
 *   integer ID. No user input ever reaches a filesystem path.
 */
class ScrollFX_Rest {

	public const NAMESPACE_V1 = 'scrollfx-studio/v1';

	/**
	 * Hooks registration.
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Registers all routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			self::NAMESPACE_V1,
			'/sequences',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_sequences' ),
					'permission_callback' => array( $this, 'can_upload' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_sequence' ),
					'permission_callback' => array( $this, 'can_upload' ),
					'args'                => array(
						'title' => array(
							'type'              => 'string',
							'default'           => '',
							'sanitize_callback' => 'sanitize_text_field',
						),
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/sequences/(?P<id>\d+)/frame',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'upload_frame' ),
				'permission_callback' => fn( WP_REST_Request $request ): bool => $this->can_edit_sequence( (int) $request['id'] ),
				'args'                => array(
					'id'    => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
					'index' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/sequences/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_sequence' ),
					'permission_callback' => fn( WP_REST_Request $request ): bool => $this->can_edit_sequence( (int) $request['id'] ),
					'args'                => array(
						'id' => array(
							'type'              => 'integer',
							'required'          => true,
							'sanitize_callback' => 'absint',
						),
					),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'update_sequence' ),
					'permission_callback' => fn( WP_REST_Request $request ): bool => $this->can_edit_sequence( (int) $request['id'] ),
					'args'                => array(
						'id'     => array(
							'type'              => 'integer',
							'required'          => true,
							'sanitize_callback' => 'absint',
						),
						'title'  => array(
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_text_field',
						),
						'status' => array(
							'type'              => 'string',
							'enum'              => array( 'publish', 'draft' ),
							'sanitize_callback' => 'sanitize_key',
						),
					),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_sequence' ),
					'permission_callback' => fn( WP_REST_Request $request ): bool => $this->can_edit_sequence( (int) $request['id'] ),
					'args'                => array(
						'id' => array(
							'type'              => 'integer',
							'required'          => true,
							'sanitize_callback' => 'absint',
						),
					),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => fn(): bool => current_user_can( 'manage_options' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'update_settings' ),
					'permission_callback' => fn(): bool => current_user_can( 'manage_options' ),
				),
			)
		);

		register_rest_route(
			self::NAMESPACE_V1,
			'/sequences/(?P<id>\d+)/finalize',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'finalize_sequence' ),
				'permission_callback' => fn( WP_REST_Request $request ): bool => $this->can_edit_sequence( (int) $request['id'] ),
				'args'                => array(
					'id'          => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
					'frame_count' => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
					'width'       => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
					'height'      => array(
						'type'              => 'integer',
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Permission check: user may upload files.
	 */
	public function can_upload(): bool {
		return current_user_can( 'upload_files' );
	}

	/**
	 * Permission check: user may edit this specific sequence.
	 *
	 * @param int $sequence_id Sequence post ID.
	 */
	public function can_edit_sequence( int $sequence_id ): bool {
		return current_user_can( 'upload_files' ) && current_user_can( 'edit_post', $sequence_id );
	}

	/**
	 * Maximum frames allowed per sequence.
	 */
	public static function max_frames(): int {
		return (int) apply_filters( 'scfx_max_frames', 120 );
	}

	/**
	 * Maximum accepted size of a single frame upload in bytes.
	 */
	public static function max_frame_bytes(): int {
		return (int) apply_filters( 'scfx_max_frame_bytes', 400 * KB_IN_BYTES );
	}

	/**
	 * Lists sequences with the fields the pickers/dashboard need. Drafts are
	 * included when the caller asks for them (dashboard use); public API
	 * consumers get published only.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function list_sequences( WP_REST_Request $request ): WP_REST_Response {
		$status = sanitize_key( (string) $request->get_param( 'status' ) );

		// Only users who can edit others' posts may list drafts.
		if ( 'any' === $status && ! current_user_can( 'edit_others_posts' ) ) {
			$status = 'publish';
		}

		$posts = get_posts(
			array(
				'post_type'        => ScrollFX_Post_Types::POST_TYPE,
				'post_status'      => 'any' === $status ? array( 'publish', 'draft' ) : 'publish',
				'numberposts'      => 100,
				'orderby'          => 'date',
				'order'            => 'DESC',
				'suppress_filters' => false,
			)
		);

		$items = array_map( array( $this, 'format_sequence' ), $posts );

		return rest_ensure_response( $items );
	}

	/**
	 * Returns a single sequence by ID.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_sequence( WP_REST_Request $request ) {
		$sequence_id = (int) $request['id'];
		$post        = get_post( $sequence_id );

		if ( ! $post || ScrollFX_Post_Types::POST_TYPE !== $post->post_type ) {
			return new WP_Error( 'scfx_sequence_missing', __( 'Sequence not found.', 'scrollfx-studio' ), array( 'status' => 404 ) );
		}

		return rest_ensure_response( $this->format_sequence( $post ) );
	}

	/**
	 * Updates a sequence's title and/or status.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_sequence( WP_REST_Request $request ) {
		$sequence_id = (int) $request['id'];
		$post        = get_post( $sequence_id );

		if ( ! $post || ScrollFX_Post_Types::POST_TYPE !== $post->post_type ) {
			return new WP_Error( 'scfx_sequence_missing', __( 'Sequence not found.', 'scrollfx-studio' ), array( 'status' => 404 ) );
		}

		$update = array( 'ID' => $sequence_id );

		if ( $request->has_param( 'title' ) ) {
			$update['post_title'] = sanitize_text_field( wp_unslash( $request->get_param( 'title' ) ) );
		}

		if ( $request->has_param( 'status' ) ) {
			$update['post_status'] = sanitize_key( $request->get_param( 'status' ) );
		}

		wp_update_post( $update );

		return rest_ensure_response( $this->format_sequence( get_post( $sequence_id ) ) );
	}

	/**
	 * Permanently deletes a sequence; the before_delete_post hook removes
	 * its frame directory.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete_sequence( WP_REST_Request $request ) {
		$sequence_id = (int) $request['id'];
		$post        = get_post( $sequence_id );

		if ( ! $post || ScrollFX_Post_Types::POST_TYPE !== $post->post_type ) {
			return new WP_Error( 'scfx_sequence_missing', __( 'Sequence not found.', 'scrollfx-studio' ), array( 'status' => 404 ) );
		}

		$deleted = wp_delete_post( $sequence_id, true );

		if ( ! $deleted ) {
			return new WP_Error( 'scfx_delete_failed', __( 'Could not delete the sequence.', 'scrollfx-studio' ), array( 'status' => 500 ) );
		}

		return rest_ensure_response( array( 'deleted' => true, 'id' => $sequence_id ) );
	}

	/**
	 * Default dashboard settings.
	 *
	 * @return array
	 */
	public static function setting_defaults(): array {
		return array(
			'warn_mb'         => 5,
			'over_mb'         => 10,
			'default_frames'  => 60,
			'default_width'   => 1280,
			'default_quality' => 82,
		);
	}

	/**
	 * Returns saved settings merged over defaults.
	 *
	 * @return WP_REST_Response
	 */
	public function get_settings(): WP_REST_Response {
		return rest_ensure_response(
			wp_parse_args( (array) get_option( 'scfx_settings', array() ), self::setting_defaults() )
		);
	}

	/**
	 * Sanitizes and persists settings.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function update_settings( WP_REST_Request $request ): WP_REST_Response {
		$in       = (array) $request->get_json_params();
		$defaults = self::setting_defaults();
		$out      = array();

		$out['warn_mb']         = min( 50, max( 1, (float) ( $in['warn_mb'] ?? $defaults['warn_mb'] ) ) );
		$out['over_mb']         = min( 100, max( 2, (float) ( $in['over_mb'] ?? $defaults['over_mb'] ) ) );
		$out['default_frames']  = min( 120, max( 20, (int) ( $in['default_frames'] ?? $defaults['default_frames'] ) ) );
		$out['default_width']   = in_array( (int) ( $in['default_width'] ?? 0 ), array( 1280, 1600 ), true )
			? (int) $in['default_width']
			: $defaults['default_width'];
		$out['default_quality'] = min( 95, max( 60, (int) ( $in['default_quality'] ?? $defaults['default_quality'] ) ) );

		update_option( 'scfx_settings', $out, false );

		return rest_ensure_response( $out );
	}

	/**
	 * Creates a draft sequence and returns its ID plus editor URL.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_sequence( WP_REST_Request $request ) {
		$title = trim( (string) $request['title'] );

		if ( '' === $title ) {
			$title = __( 'Untitled Sequence', 'scrollfx-studio' );
		}

		$sequence_id = wp_insert_post(
			array(
				'post_type'    => ScrollFX_Post_Types::POST_TYPE,
				'post_title'   => $title,
				'post_status'  => 'draft',
				'post_content' => '',
			),
			true
		);

		if ( is_wp_error( $sequence_id ) ) {
			return $sequence_id;
		}

		return rest_ensure_response(
			array(
				'id'       => (int) $sequence_id,
				'edit_url' => admin_url( 'admin.php?page=scrollfx-studio#edit/' . $sequence_id ),
			)
		);
	}

	/**
	 * Receives one frame image and stores it under its fixed filename.
	 *
	 * The request body is the raw image bytes (application/octet-stream).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function upload_frame( WP_REST_Request $request ) {
		$sequence_id = (int) $request['id'];
		$index       = (int) $request['index'];
		$max_frames  = self::max_frames();

		if ( ! get_post( $sequence_id ) || ScrollFX_Post_Types::POST_TYPE !== get_post_type( $sequence_id ) ) {
			return new WP_Error( 'scfx_sequence_missing', __( 'Sequence not found.', 'scrollfx-studio' ), array( 'status' => 404 ) );
		}

		if ( $index < 1 || $index > $max_frames ) {
			return new WP_Error(
				'scfx_index_out_of_range',
				/* translators: %d: maximum frame count. */
				sprintf( __( 'Frame index must be between 1 and %d.', 'scrollfx-studio' ), $max_frames ),
				array( 'status' => 400 )
			);
		}

		$body = (string) $request->get_body();

		if ( '' === $body ) {
			return new WP_Error( 'scfx_empty_body', __( 'Empty request body.', 'scrollfx-studio' ), array( 'status' => 400 ) );
		}

		$ext = self::detect_image_ext( $body );

		if ( null === $ext ) {
			return new WP_Error( 'scfx_bad_image', __( 'Frame must be a WebP or JPEG image.', 'scrollfx-studio' ), array( 'status' => 415 ) );
		}

		$limit = self::max_frame_bytes();

		if ( strlen( $body ) > $limit ) {
			return new WP_Error(
				'scfx_frame_too_large',
				/* translators: %s: maximum frame size. */
				sprintf( __( 'Frame exceeds the %s size limit.', 'scrollfx-studio' ), size_format( $limit ) ),
				array( 'status' => 413 )
			);
		}

		$dir = ScrollFX_Post_Types::get_frames_dir( $sequence_id );

		if ( ! wp_mkdir_p( $dir ) ) {
			return new WP_Error( 'scfx_mkdir_failed', __( 'Could not create the frame directory.', 'scrollfx-studio' ), array( 'status' => 500 ) );
		}

		$file = sprintf( '%s/frame-%03d.%s', $dir, $index, $ext );

		global $wp_filesystem;

		if ( ! is_a( $wp_filesystem, 'WP_Filesystem_Base' ) ) {
			// WP_Filesystem() is defined in an admin include that REST
			// requests do not load; pull it in on first use.
			require_once ABSPATH . 'wp-admin/includes/file.php';
			WP_Filesystem();
		}

		if ( empty( $wp_filesystem ) || ! $wp_filesystem->put_contents( $file, $body, FS_CHMOD_FILE ) ) {
			return new WP_Error( 'scfx_write_failed', __( 'Could not write the frame file.', 'scrollfx-studio' ), array( 'status' => 500 ) );
		}

		return rest_ensure_response(
			array(
				'received' => $index,
				'ext'      => $ext,
				'bytes'    => strlen( $body ),
			)
		);
	}

	/**
	 * Verifies every expected frame exists, records metadata, publishes.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function finalize_sequence( WP_REST_Request $request ) {
		$sequence_id = (int) $request['id'];
		$count       = min( (int) $request['frame_count'], self::max_frames() );
		$width       = (int) $request['width'];
		$height      = (int) $request['height'];

		if ( ! get_post( $sequence_id ) || ScrollFX_Post_Types::POST_TYPE !== get_post_type( $sequence_id ) ) {
			return new WP_Error( 'scfx_sequence_missing', __( 'Sequence not found.', 'scrollfx-studio' ), array( 'status' => 404 ) );
		}

		if ( $count < 1 || $width < 16 || $height < 16 || $width > 5120 || $height > 5120 ) {
			return new WP_Error( 'scfx_invalid_dimensions', __( 'Invalid frame count or dimensions.', 'scrollfx-studio' ), array( 'status' => 400 ) );
		}

		$dir     = ScrollFX_Post_Types::get_frames_dir( $sequence_id );
		$missing = array();
		$total   = 0;
		$ext     = '';

		for ( $i = 1; $i <= $count; $i++ ) {
			foreach ( array( 'webp', 'jpeg' ) as $candidate ) {
				$file = sprintf( '%s/frame-%03d.%s', $dir, $i, $candidate );

				if ( is_readable( $file ) ) {
					$total += (int) filesize( $file );
					$ext    = '' === $ext ? $candidate : $ext;
					continue 2;
				}
			}

			$missing[] = $i;
		}

		if ( ! empty( $missing ) ) {
			return new WP_Error(
				'scfx_frames_missing',
				/* translators: %s: comma-separated frame numbers. */
				sprintf( __( 'Missing frames: %s', 'scrollfx-studio' ), implode( ', ', array_slice( $missing, 0, 10 ) ) ),
				array( 'status' => 409 )
			);
		}

		update_post_meta( $sequence_id, '_scfx_frame_count', $count );
		update_post_meta( $sequence_id, '_scfx_frame_ext', $ext );
		update_post_meta( $sequence_id, '_scfx_width', $width );
		update_post_meta( $sequence_id, '_scfx_height', $height );
		update_post_meta( $sequence_id, '_scfx_total_bytes', $total );

		wp_update_post(
			array(
				'ID'          => $sequence_id,
				'post_status' => 'publish',
			)
		);

		return rest_ensure_response(
			array(
				'id'          => $sequence_id,
				'frame_count' => $count,
				'frame_ext'   => $ext,
				'width'       => $width,
				'height'      => $height,
				'total_bytes' => $total,
				'base_url'    => ScrollFX_Post_Types::get_frames_url_base( $sequence_id ),
			)
		);
	}

	/**
	 * Formats one sequence for picker responses.
	 *
	 * @param WP_Post $post Sequence post.
	 * @return array
	 */
	private function format_sequence( WP_Post $post ): array {
		$base_url    = ScrollFX_Post_Types::get_frames_url_base( $post->ID );
		$frame_ext   = (string) get_post_meta( $post->ID, '_scfx_frame_ext', true );
		$poster_url  = $base_url && $frame_ext ? $base_url . '0001.' . $frame_ext : '';

		return array(
			'id'          => (int) $post->ID,
			'title'       => get_the_title( $post ),
			'status'      => $post->post_status,
			'frame_count' => (int) get_post_meta( $post->ID, '_scfx_frame_count', true ),
			'frame_ext'   => $frame_ext,
			'width'       => (int) get_post_meta( $post->ID, '_scfx_width', true ),
			'height'      => (int) get_post_meta( $post->ID, '_scfx_height', true ),
			'total_bytes' => (int) get_post_meta( $post->ID, '_scfx_total_bytes', true ),
			'base_url'    => $base_url,
			'poster_url'  => $poster_url,
			'created_at'  => get_the_date( 'c', $post ),
		);
	}

	/**
	 * Detects the image type from magic bytes.
	 *
	 * @param string $bytes Raw file content.
	 * @return string|null 'webp', 'jpeg', or null when unrecognized.
	 */
	private static function detect_image_ext( string $bytes ): ?string {
		if ( strlen( $bytes ) < 12 ) {
			return null;
		}

		if ( 'RIFF' === substr( $bytes, 0, 4 ) && 'WEBP' === substr( $bytes, 8, 4 ) ) {
			return 'webp';
		}

		if ( "\xFF\xD8\xFF" === substr( $bytes, 0, 3 ) ) {
			return 'jpeg';
		}

		return null;
	}
}
