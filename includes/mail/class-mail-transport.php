<?php
/**
 * How this site sends mail.
 *
 * @package Formwright
 */

namespace Formwright;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Mail_Transport
 *
 * Whether something on the site takes over mail delivery, so the mail log can give a neutral tip when nothing
 * does. It only looks: nothing of theirs is called, nothing is sent, and no plugin is recommended.
 */
class Mail_Transport {

	/**
	 * Known mail plugins: name => [ constants, classes, functions ] any of which shows it is active.
	 */
	const KNOWN = [
		'WP Mail SMTP'   => [ [ 'WPMS_PLUGIN_VER' ], [ 'WPMailSMTP\\Core' ], [ 'wp_mail_smtp' ] ],
		'FluentSMTP'     => [ [ 'FLUENTMAIL_PLUGIN_VERSION', 'FLUENTMAIL' ], [], [ 'fluentMail' ] ],
		'Post SMTP'      => [ [ 'POST_SMTP_VER' ], [ 'PostmanOptions' ], [] ],
		'Easy WP SMTP'   => [ [ 'EasyWPSMTP_PLUGIN_VERSION' ], [ 'EasyWPSMTP', 'EasyWPSMTP\\Core' ], [ 'easy_wp_smtp' ] ],
		'WP Offload SES' => [ [ 'WPOSES_VERSION', 'WPOSESLITE_VERSION' ], [ 'DeliciousBrains\\WP_Offload_SES\\WP_Offload_SES' ], [] ],
	];

	/**
	 * What handles mail delivery.
	 *
	 * @return string The plugin's name, "another plugin" for any other code on the mail hooks, or '' for none.
	 */
	public static function detect() {
		foreach ( self::KNOWN as $name => $marks ) {
			list( $constants, $classes, $functions ) = $marks;
			if ( array_filter( $constants, 'defined' ) || array_filter( $functions, 'function_exists' ) || array_filter( $classes, 'class_exists' ) ) {
				return $name;
			}
		}

		foreach ( [ 'phpmailer_init', 'pre_wp_mail' ] as $hook ) {
			if ( self::hooked_by_third_party( $hook ) ) {
				return __( 'another plugin', 'formwright' );
			}
		}
		return '';
	}

	/**
	 * Whether a hook has a callback that is neither WordPress's nor Formwright's.
	 *
	 * @param string $hook Hook name.
	 * @return bool
	 */
	private static function hooked_by_third_party( $hook ) {
		global $wp_filter;

		if ( empty( $wp_filter[ $hook ] ) ) {
			return false;
		}
		$own = [
			wp_normalize_path( ABSPATH . 'wp-includes' ) . '/',
			wp_normalize_path( dirname( __DIR__ ) ) . '/',
		];
		foreach ( $wp_filter[ $hook ]->callbacks as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$file = self::file_of( $callback['function'] );
				if ( 0 !== strpos( $file, $own[0] ) && 0 !== strpos( $file, $own[1] ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * The file a callback is declared in.
	 *
	 * @param mixed $callback Callback.
	 * @return string Normalised path, '' when unknown.
	 */
	private static function file_of( $callback ) {
		try {
			if ( is_string( $callback ) && false !== strpos( $callback, '::' ) ) {
				$callback = explode( '::', $callback, 2 );
			}
			if ( is_array( $callback ) ) {
				$reflection = new \ReflectionMethod( $callback[0], $callback[1] );
			} elseif ( is_object( $callback ) && ! $callback instanceof \Closure ) {
				$reflection = new \ReflectionMethod( $callback, '__invoke' );
			} else {
				$reflection = new \ReflectionFunction( $callback );
			}
			return wp_normalize_path( (string) $reflection->getFileName() );
		} catch ( \ReflectionException $e ) {
			return '';
		}
	}
}
