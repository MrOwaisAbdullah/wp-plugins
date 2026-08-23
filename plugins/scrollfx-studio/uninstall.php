<?php
/**
 * Uninstall cleanup for ScrollFX Studio.
 *
 * Runs while the plugin is inactive, so all logic here is self-contained:
 * removes every sequence's frame directory, deletes sequence posts, and
 * clears plugin options/meta.
 *
 * @package ScrollFX_Studio
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Recursively deletes a directory tree.
 *
 * @param string $dir Directory to remove.
 */
function scfx_uninstall_rrmdir( string $dir ): void {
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

global $wpdb;

// Collect every sequence post (any status) before touching anything.
$post_ids = $wpdb->get_col(
	$wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", 'scfx_sequence' )
);

// Remove all generated frames in one pass.
$uploads     = wp_upload_dir();
$frames_root = $uploads['basedir'] . '/scfx-frames';
scfx_uninstall_rrmdir( $frames_root );

// Delete the posts themselves (also drops their meta).
foreach ( (array) $post_ids as $post_id ) {
	wp_delete_post( (int) $post_id, true );
}

delete_option( 'scfx_version' );

delete_post_meta_by_key( '_scfx_frame_count' );
delete_post_meta_by_key( '_scfx_frame_ext' );
delete_post_meta_by_key( '_scfx_width' );
delete_post_meta_by_key( '_scfx_height' );
delete_post_meta_by_key( '_scfx_total_bytes' );
