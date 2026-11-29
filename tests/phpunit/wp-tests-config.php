<?php
/**
 * Environment-driven WordPress PHPUnit configuration.
 *
 * @package Formwright
 */

/**
 * Read a test environment value.
 *
 * @param string $name Environment variable name.
 * @param string $fallback Default value.
 * @return string
 */
function fw_test_env( $name, $fallback ) {
	$value = getenv( $name );
	return false === $value || '' === $value ? $fallback : $value;
}

// There is deliberately no default core: bin/phpunit.sh installs a throwaway one and exports WP_TESTS_ABSPATH.
$fw_test_abspath = fw_test_env( 'WP_TESTS_ABSPATH', '' );
if ( '' === $fw_test_abspath || ! file_exists( rtrim( $fw_test_abspath, '/\\' ) . '/wp-settings.php' ) ) {
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- WordPress is not loaded yet.
	fwrite( STDERR, 'No WordPress core found. Set WP_TESTS_ABSPATH, or run the tests through bin/phpunit.sh, which installs one into .cache/wp-core/.' . PHP_EOL );
	exit( 1 );
}
define( 'ABSPATH', rtrim( $fw_test_abspath, '/\\' ) . '/' );

define( 'DB_NAME', fw_test_env( 'WP_TESTS_DB_NAME', 'formwright_tests' ) );
define( 'DB_USER', fw_test_env( 'WP_TESTS_DB_USER', 'root' ) );
define( 'DB_PASSWORD', fw_test_env( 'WP_TESTS_DB_PASSWORD', 'root' ) );
define( 'DB_HOST', fw_test_env( 'WP_TESTS_DB_HOST', 'db' ) );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Required by WordPress's test bootstrap.
$table_prefix = 'fwtests_';

define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'Formwright Test Suite' );
define( 'WP_PHP_BINARY', 'php' );
define( 'WP_DEBUG', true );

define( 'AUTH_KEY', 'formwright-tests' );
define( 'SECURE_AUTH_KEY', 'formwright-tests' );
define( 'LOGGED_IN_KEY', 'formwright-tests' );
define( 'NONCE_KEY', 'formwright-tests' );
define( 'AUTH_SALT', 'formwright-tests' );
define( 'SECURE_AUTH_SALT', 'formwright-tests' );
define( 'LOGGED_IN_SALT', 'formwright-tests' );
define( 'NONCE_SALT', 'formwright-tests' );
