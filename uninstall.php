<?php
/**
 * Opt-in removal of Formwright data for each site.
 *
 * @package Formwright
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__ . '/vendor/autoload.php';

/**
 * Delete a site's data when that site opted in.
 */
function formwright_uninstall_site() {
	global $wpdb;

	if ( true !== Formwright\Settings::get_value( 'advanced.delete_on_uninstall' ) ) {
		return;
	}

	do {
		$ids = get_posts(
			[
				'post_type'        => Formwright\Form_Library::POST_TYPE,
				'post_status'      => array_keys( get_post_stati() ),
				'posts_per_page'   => 100,
				'fields'           => 'ids',
				'suppress_filters' => true,
			]
		);
		foreach ( $ids as $id ) {
			if ( ! wp_delete_post( $id, true ) ) {
				return; // Keep the opt-in and allow cleanup to be retried if a post could not be removed.
			}
		}
	} while ( $ids );

	foreach ( Formwright\Database::tables() as $table ) {
		if ( false === $wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall only.
			return;
		}
	}
	wp_clear_scheduled_hook( Formwright\Cron::DAILY );

	// Only the site's own uploads subdirectory is eligible. The future upload writer must mark it.
	$uploads = wp_get_upload_dir();
	if ( ! empty( $uploads['basedir'] ) ) {
		$dir = trailingslashit( $uploads['basedir'] ) . 'formwright';
		if ( ! is_link( $dir ) && is_file( $dir . '/.formwright' ) && ! is_link( $dir . '/.formwright' ) ) {
			$files = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::CHILD_FIRST );
			foreach ( $files as $file ) {
				$path = $file->getPathname();
				if ( $path === $dir . '/.formwright' ) {
					continue;
				}
				if ( $file->isDir() && ! $file->isLink() ) {
					if ( ! rmdir( $path ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Local path, without following symlinks.
						return;
					}
				} elseif ( ! unlink( $path ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Unlink the path itself, including symlinks.
					return;
				}
			}
			if ( ! unlink( $dir . '/.formwright' ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Remove only the verified marker.
				return;
			}
			rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Verified directory, emptied above.
		}
	}

	$options = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Enumerate plugin-owned options and transients.
		$wpdb->prepare(
			'SELECT option_name FROM %i WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s',
			$wpdb->options,
			$wpdb->esc_like( 'formwright_' ) . '%',
			$wpdb->esc_like( '_transient_formwright_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_formwright_' ) . '%'
		)
	);
	$opt_in  = Formwright\Settings::option_name( 'advanced.delete_on_uninstall' );
	foreach ( $options as $option ) {
		if ( $option !== $opt_in ) {
			delete_option( $option );
		}
	}
	delete_option( $opt_in );
}

if ( is_multisite() ) {
	$formwright_offset = 0;
	do {
		$formwright_sites = get_sites(
			[
				'fields'  => 'ids',
				'number'  => 100,
				'offset'  => $formwright_offset,
				'orderby' => 'id',
			]
		);
		foreach ( $formwright_sites as $formwright_site_id ) {
			if ( ! wp_is_site_initialized( (int) $formwright_site_id ) ) {
				continue;
			}
			switch_to_blog( (int) $formwright_site_id );
			try {
				formwright_uninstall_site();
			} finally {
				restore_current_blog();
			}
		}
		$formwright_offset += count( $formwright_sites );
	} while ( $formwright_sites );
} else {
	formwright_uninstall_site();
}
