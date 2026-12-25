<?php
/**
 * The "Send a test email" button.
 *
 * @package Formwright
 */

namespace Formwright;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Mail_Test
 *
 * The button on Settings, Email is static markup (the settings page configuration is built on every request, so
 * it never holds a nonce). A small script on that screen posts to admin-post.php with the nonce; the handler
 * sends one mail to the current user and comes back with a notice. "Accepted" is all it can say: only the
 * recipient can confirm that a mail arrived.
 */
class Mail_Test {

	/**
	 * admin-post action and nonce action.
	 */
	const ACTION = 'formwright_test_email';

	/**
	 * Query argument with the outcome: sent or failed.
	 */
	const ARG = 'formwright_test';

	/**
	 * Hook the script, the handler and the notice.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue' ] );
		add_action( 'admin_post_' . self::ACTION, [ __CLASS__, 'handle' ] );
		add_action( 'admin_notices', [ __CLASS__, 'notice' ] );
		add_filter( 'removable_query_args', [ __CLASS__, 'removable_query_args' ] );
	}

	/**
	 * Add the button's script to the settings screen.
	 *
	 * @param string $hook Hook suffix of the screen.
	 * @return void
	 */
	public static function enqueue( $hook ) {
		if ( false === strpos( (string) $hook, '_page_' . Settings_Page::MENU_SLUG ) || ! Access::can( 'formwright_manage_settings' ) ) {
			return;
		}
		$data = [
			'url'    => admin_url( 'admin-post.php' ),
			'fields' => [
				'action'   => self::ACTION,
				'_wpnonce' => wp_create_nonce( self::ACTION ),
			],
		];
		wp_add_inline_script(
			'common',
			'(function(d){document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest(".formwright-test-send");if(!b){return;}e.preventDefault();var f=document.createElement("form");f.method="post";f.action=d.url;Object.keys(d.fields).forEach(function(n){var i=document.createElement("input");i.type="hidden";i.name=n;i.value=d.fields[n];f.appendChild(i);});b.disabled=true;document.body.appendChild(f);f.submit();});}(' . wp_json_encode( $data ) . '));'
		);
	}

	/**
	 * Send the test email and go back to the settings screen.
	 *
	 * @return void
	 */
	public static function handle() {
		check_admin_referer( self::ACTION );
		if ( ! Access::can( 'formwright_manage_settings' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'formwright' ), '', [ 'response' => 403 ] );
		}
		$sent = Mailer::send_test( wp_get_current_user() );

		wp_safe_redirect( add_query_arg( self::ARG, $sent ? 'sent' : 'failed', admin_url( 'admin.php?page=' . Settings_Page::MENU_SLUG ) ) );
		exit;
	}

	/**
	 * The notice after a test.
	 *
	 * @return void
	 */
	public static function notice() {
		$outcome = isset( $_GET[ self::ARG ] ) && is_string( $_GET[ self::ARG ] ) ? sanitize_key( wp_unslash( $_GET[ self::ARG ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Shows a fixed message; nothing is changed.
		if ( ! in_array( $outcome, [ 'sent', 'failed' ], true ) || ! Access::can( 'formwright_manage_settings' ) ) {
			return;
		}
		if ( 'sent' === $outcome ) {
			/* translators: %s: email address. */
			$text = sprintf( __( 'WordPress accepted the test email to %s. Check that inbox (and its spam folder): only the recipient can confirm that it arrived.', 'formwright' ), wp_get_current_user()->user_email );
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $text ) . '</p></div>';
			return;
		}
		$log = Entries_Screen::list_url(
			[
				'view'   => 'mail-log',
				'result' => 'failed',
			]
		);
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'WordPress could not send the test email.', 'formwright' ) . ' <a href="' . esc_url( $log ) . '">' . esc_html__( 'See the reason in the mail log', 'formwright' ) . '</a></p></div>';
	}

	/**
	 * Let WordPress drop the outcome from the address bar.
	 *
	 * @param string[] $args Argument names.
	 * @return string[]
	 */
	public static function removable_query_args( $args ) {
		$args   = is_array( $args ) ? $args : [];
		$args[] = self::ARG;
		return $args;
	}
}
