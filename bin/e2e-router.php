<?php
/**
 * Router for PHP's built-in server, used by bin/e2e-gate.sh to serve a throwaway test site.
 *
 *   php -S localhost:8889 -t <site> bin/e2e-router.php
 *
 * The test sites link the plugin in with a symlink. `wp server`'s router serves a file only when its real path is
 * inside the document root, so every plugin asset answered 404. This router follows symlinks: an existing static file
 * is served as is, an existing PHP file runs, anything else goes to WordPress (pretty permalinks).
 *
 * Local test use only: never put it in front of a real site.
 *
 * @package Formwright
 */

// phpcs:disable WordPress.Security.ValidatedSanitizedInput, WordPress.WP.GlobalVariablesOverride -- A CLI test router, not plugin code.

$formwright_router_root = rtrim( $_SERVER['DOCUMENT_ROOT'], '/' );
$formwright_router_path = rawurldecode( (string) parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- WordPress is not loaded yet.

if ( false !== strpos( $formwright_router_path, '..' ) ) {
	http_response_code( 400 );
	return true;
}

$formwright_router_file = $formwright_router_root . $formwright_router_path;
if ( is_dir( $formwright_router_file ) && is_file( rtrim( $formwright_router_file, '/' ) . '/index.php' ) ) {
	if ( '/' !== substr( $formwright_router_path, -1 ) ) {
		header( 'Location: ' . $formwright_router_path . '/' );
		return true;
	}
	$formwright_router_path .= 'index.php';
	$formwright_router_file  = $formwright_router_root . $formwright_router_path;
}

if ( is_file( $formwright_router_file ) ) {
	if ( 'php' !== strtolower( pathinfo( $formwright_router_file, PATHINFO_EXTENSION ) ) ) {
		return false; // Static file: the built-in server sends it.
	}
} else {
	$formwright_router_path = '/index.php';
	$formwright_router_file = $formwright_router_root . '/index.php';
}

$_SERVER['SCRIPT_NAME']     = $formwright_router_path;
$_SERVER['PHP_SELF']        = $formwright_router_path;
$_SERVER['SCRIPT_FILENAME'] = $formwright_router_file;
chdir( dirname( $formwright_router_file ) );
require $formwright_router_file;
