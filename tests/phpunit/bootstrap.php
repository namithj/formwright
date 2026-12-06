<?php
/**
 * Load the WordPress core test library with Formwright active.
 *
 * @package Formwright
 */

require_once dirname( __DIR__, 2 ) . '/vendor/autoload.php';

// Lets Clock::freeze() and Random::seed() work.
define( 'FORMWRIGHT_TESTS', true );

if ( false === getenv( 'WP_PHPUNIT__TESTS_CONFIG' ) ) {
	// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_putenv -- Required by wp-phpunit.
	putenv( 'WP_PHPUNIT__TESTS_CONFIG=' . __DIR__ . '/wp-tests-config.php' );
}

// wp-phpunit's multisite switch is read from this constant by its own bootstrap.
if ( getenv( 'WP_TESTS_MULTISITE' ) && ! defined( 'WP_TESTS_MULTISITE' ) ) {
	define( 'WP_TESTS_MULTISITE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Constant read by wp-phpunit.
}

$fw_test_lib_dir = getenv( 'WP_PHPUNIT__DIR' );
if ( false === $fw_test_lib_dir ) {
	$fw_test_lib_dir = dirname( __DIR__, 2 ) . '/vendor/wp-phpunit/wp-phpunit';
}

require_once $fw_test_lib_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () {
		$file = getenv( 'FW_UPGRADE_PLUGIN_FILE' );
		if ( $file ) {
			register_theme_directory( dirname( __DIR__ ) . '/user-configs/themes' );
			$mutated = getenv( 'FW_UPGRADE_TOKEN_FILE' );
			if ( $mutated ) {
				require $mutated;
			}
		}
		require $file ? $file : dirname( __DIR__, 2 ) . '/formwright.php';
	}
);

// Core's test bootstrap deletes default posts even when installation is skipped.
$fw_test_upgrade_resume = getenv( 'FW_UPGRADE_PHASE' ) && '1' === getenv( 'WP_TESTS_SKIP_INSTALL' );
if ( $fw_test_upgrade_resume ) {
	tests_add_filter( 'pre_delete_post', '__return_false' );
	tests_add_filter( 'pre_delete_attachment', '__return_false' );
}
require $fw_test_lib_dir . '/includes/bootstrap.php';
if ( $fw_test_upgrade_resume ) {
	remove_filter( 'pre_delete_post', '__return_false' );
	remove_filter( 'pre_delete_attachment', '__return_false' );
}

// A user-config run on the same database commits rows (its table DDL ends the test
// transaction), and a later suite must not see them: start from empty Formwright tables.
// No test transaction is open yet, so this runs with autocommit.
if ( ! getenv( 'FW_UPGRADE_PHASE' ) && class_exists( 'Formwright\Database' ) ) {
	$fw_test_suppress = $GLOBALS['wpdb']->suppress_errors();
	foreach ( Formwright\Database::tables() as $fw_test_table ) {
		$GLOBALS['wpdb']->query( 'DELETE FROM `' . $fw_test_table . '`' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- Own table; name built from $wpdb->prefix and a fixed list.
	}
	$GLOBALS['wpdb']->suppress_errors( $fw_test_suppress );
}
