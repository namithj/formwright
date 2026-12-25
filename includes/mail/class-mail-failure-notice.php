<?php
/**
 * Admin banner for failed mail.
 *
 * @package Formwright
 */

namespace Formwright;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Mail_Failure_Notice
 *
 * Shown on Formwright screens only, while email.failure_banner is on and a mail failed in the last 24 hours.
 * Dismissing remembers the newest failure that was shown, so a later failure shows the banner again.
 */
class Mail_Failure_Notice {

	/**
	 * User meta key: ID of the newest failing log row the user dismissed.
	 */
	const META = 'formwright_mail_failure_dismissed';

	/**
	 * admin-post action and nonce action of the dismiss link.
	 */
	const ACTION = 'formwright_dismiss_mail_failure';

	/**
	 * Hook the banner and the dismiss handler.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_notices', [ __CLASS__, 'render' ] );
		add_action( 'admin_post_' . self::ACTION, [ __CLASS__, 'dismiss' ] );
	}

	/**
	 * Print the banner when it applies.
	 *
	 * @return void
	 */
	public static function render() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen instanceof \WP_Screen || false === strpos( (string) $screen->id, 'formwright' ) ) {
			return;
		}
		if ( true !== Settings::get_value( 'email.failure_banner' ) || ! Access::can( 'formwright_view_entries' ) ) {
			return;
		}
		$newest = Mail_Log::newest_failure( Clock::now() - DAY_IN_SECONDS );
		if ( $newest <= 0 || (int) get_user_meta( get_current_user_id(), self::META, true ) >= $newest ) {
			return;
		}

		$log     = Entries_Screen::list_url(
			[
				'view'   => 'mail-log',
				'result' => 'failed',
			]
		);
		$dismiss = wp_nonce_url(
			add_query_arg(
				[
					'action' => self::ACTION,
					'log'    => $newest,
				],
				admin_url( 'admin-post.php' )
			),
			self::ACTION
		);

		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'Formwright could not send at least one email in the last 24 hours.', 'formwright' );
		echo ' <a href="' . esc_url( $log ) . '">' . esc_html__( 'See the failed emails', 'formwright' ) . '</a>';
		echo ' | <a href="' . esc_url( $dismiss ) . '">' . esc_html__( 'Dismiss', 'formwright' ) . '</a>';
		echo '</p></div>';
	}

	/**
	 * Handle the dismiss link.
	 *
	 * @return void
	 */
	public static function dismiss() {
		check_admin_referer( self::ACTION );
		if ( ! Access::can( 'formwright_view_entries' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'formwright' ), '', [ 'response' => 403 ] );
		}
		$log = isset( $_GET['log'] ) ? absint( wp_unslash( $_GET['log'] ) ) : 0;
		update_user_meta( get_current_user_id(), self::META, $log );

		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url() );
		exit;
	}
}
