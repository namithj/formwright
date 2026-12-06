<?php
/**
 * Opt-in uninstall on single-site and network installs.
 *
 * @package Formwright
 */

require_once dirname( __DIR__ ) . '/includes/class-fw-storage-test-case.php';

use Formwright\Database;
use Formwright\Form_Library;

/**
 * @group multisite
 */
class UninstallTest extends FW_Storage_Test_Case {

	public function test_uninstall_only_cleans_opted_in_site() {
		$original = get_current_blog_id();
		$site     = $original;
		if ( is_multisite() ) {
			$kept = self::factory()->post->create( [ 'post_type' => Form_Library::POST_TYPE ] );
			$site = self::factory()->blog->create();
			switch_to_blog( $site );
		} else {
			$this->use_scratch_prefix();
		}

		try {
			Database::install();
			$removed = self::factory()->post->create( [ 'post_type' => Form_Library::POST_TYPE ] );
			$base    = get_temp_dir() . 'formwright-uninstall-' . wp_generate_uuid4();
			wp_mkdir_p( $base . '/formwright' );
			file_put_contents( $base . '/formwright/.formwright', '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Scratch test files.
			file_put_contents( $base . '/kept.txt', 'kept' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Scratch test files.
			$uploads = static function ( $paths ) use ( $base, $site ) {
				if ( get_current_blog_id() === $site ) {
					$paths['basedir'] = $base;
				}
				return $paths;
			};
			add_filter( 'upload_dir', $uploads );
			add_option( 'formwright_secrets', 'example secret' );
			if ( is_multisite() ) {
				update_option( 'formwright_advanced_delete_on_uninstall', '1' );
				restore_current_blog();
			}

			define( 'WP_UNINSTALL_PLUGIN', 'formwright/formwright.php' );
			require dirname( __DIR__, 3 ) . '/uninstall.php';

			if ( is_multisite() ) {
				$this->assertSame( $original, get_current_blog_id() );
				$this->assertInstanceOf( WP_Post::class, get_post( $kept ) );
				switch_to_blog( $site );
			} else {
				$this->assertSame( [], Database::missing() );
				$this->assertInstanceOf( WP_Post::class, get_post( $removed ) );
				$this->assertFileExists( $base . '/formwright/.formwright' );
				update_option( 'formwright_advanced_delete_on_uninstall', '1' );
				formwright_uninstall_site();
			}
			$this->assertSame( Database::tables(), Database::missing() );
			$this->assertNull( get_post( $removed ) );
			$this->assertFalse( get_option( 'formwright_secrets' ) );
			$this->assertFalse( get_option( 'formwright_advanced_delete_on_uninstall' ) );
			$this->assertDirectoryDoesNotExist( $base . '/formwright' );
			$this->assertFileExists( $base . '/kept.txt' );
		} finally {
			if ( is_multisite() && get_current_blog_id() !== $original ) {
				restore_current_blog();
			}
			if ( isset( $uploads ) ) {
				remove_filter( 'upload_dir', $uploads );
				wp_delete_file( $base . '/kept.txt' );
				wp_delete_file( $base . '/formwright/.formwright' );
				if ( is_dir( $base . '/formwright' ) ) {
					rmdir( $base . '/formwright' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Scratch test files.
				}
				rmdir( $base ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Scratch test files.
			}
		}
	}
}
