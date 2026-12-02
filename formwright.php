<?php
/**
 * Plugin Name: Formwright by Smartlogix – Contact Form & Block Form Builder
 * Plugin URI: https://github.com/namithj/formwright
 * Description: Build contact forms with blocks, right in the editor. Fast, accessible and free.
 * Author: namithjawahar
 * Author URI: https://smartlogix.co.in/
 * Version: 1.0.3
 * Requires at least: 6.8
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: formwright
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin version.
 *
 * Kept in step with the plugin header and the readme Stable tag by
 * bin/set-version.sh, which the release pipeline runs from the pushed tag.
 */
define( 'FORMWRIGHT_VERSION', '1.0.3' );

/**
 * Main plugin file, for plugin_dir_path() / plugin_dir_url() and activation hooks.
 */
define( 'FORMWRIGHT_FILE', __FILE__ );

/**
 * Floors checked by the bootstrap guard below.
 *
 * FORMWRIGHT_MIN_PHP is the floor of Formwright' own code and of the bundled
 * frameworks (phpcs testVersion 7.4-), and it matches the "Requires PHP" header.
 * WordPress enforces the header; this guard is the last line of defence when the
 * header was bypassed.
 */
define( 'FORMWRIGHT_MIN_PHP', '7.4' );
define( 'FORMWRIGHT_MIN_WP', '6.8' );

/**
 * Print an admin notice and leave the plugin switched off.
 *
 * Written for PHP 5.6+ on purpose (no short closures, no typed properties, no
 * namespaces) so that this file parses on any PHP and never fatals.
 *
 * @param string $message Already-translated, plain-text message.
 * @return void
 */
function formwright_bootstrap_notice( $message ) {
	add_action(
		'admin_notices',
		function () use ( $message ) {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html( $message )
			);
		}
	);
}

if ( version_compare( PHP_VERSION, FORMWRIGHT_MIN_PHP, '<' ) ) {
	formwright_bootstrap_notice(
		sprintf(
			/* translators: 1: required PHP version, 2: current PHP version. */
			__( 'Formwright needs PHP %1$s or newer. You are running PHP %2$s, so the plugin is switched off.', 'formwright' ),
			FORMWRIGHT_MIN_PHP,
			PHP_VERSION
		)
	);
	return;
}

if ( version_compare( get_bloginfo( 'version' ), FORMWRIGHT_MIN_WP, '<' ) ) {
	formwright_bootstrap_notice(
		sprintf(
			/* translators: 1: required WordPress version, 2: current WordPress version. */
			__( 'Formwright needs WordPress %1$s or newer. You are running WordPress %2$s, so the plugin is switched off.', 'formwright' ),
			FORMWRIGHT_MIN_WP,
			get_bloginfo( 'version' )
		)
	);
	return;
}

// Strauss output (the namespaced frameworks) and Composer's own autoloader (our classes).
if ( ! is_readable( __DIR__ . '/vendor-prefixed/autoload.php' ) || ! is_readable( __DIR__ . '/vendor/autoload.php' ) ) {
	formwright_bootstrap_notice(
		__( 'Formwright is missing its dependencies. Install the plugin from a release ZIP, or run "composer install" in the plugin folder.', 'formwright' )
	);
	return;
}

require_once __DIR__ . '/vendor-prefixed/autoload.php';
require_once __DIR__ . '/vendor/autoload.php';

// Registered here, not in Plugin::boot(): activation runs before plugins_loaded fires.
register_activation_hook( FORMWRIGHT_FILE, [ \Formwright\Activator::class, 'activate' ] );
register_deactivation_hook( FORMWRIGHT_FILE, [ \Formwright\Activator::class, 'deactivate' ] );

add_action(
	'plugins_loaded',
	function () {
		\Formwright\Plugin::instance()->boot();
	}
);
