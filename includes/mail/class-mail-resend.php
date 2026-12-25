<?php
/**
 * Send an entry's mail again.
 *
 * @package Formwright
 */

namespace Formwright;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Mail_Resend
 *
 * The mail is rebuilt from the stored entry and the form's CURRENT settings for the same notification key, so a
 * corrected recipient or text is used. Needs formwright_edit_entries for the entry. Spam and trashed entries are
 * never mailed. Visitor-addressed mail keeps the C-6.4 limits, and both mail hooks fire.
 *
 * Notifications are known by their position in the form, so after some were moved or removed the same key can be
 * another one. The button therefore posts the recipients it showed: when the mail would go to anyone else, nothing is
 * sent and the entry screen asks to confirm the new recipients.
 */
class Mail_Resend {

	/**
	 * admin-post action.
	 */
	const ACTION = 'formwright_resend';

	/**
	 * What a notification key looks like.
	 */
	const KEY_PATTERN = '/^(default|autoresponder|custom:[0-9]{1,5})$/D';

	/**
	 * Hook the handler.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_post_' . self::ACTION, [ __CLASS__, 'handle' ] );
	}

	/**
	 * Nonce action for one entry and key.
	 *
	 * @param int    $entry_id Entry ID.
	 * @param string $key      Notification key.
	 * @return string
	 */
	public static function nonce_action( $entry_id, $key ) {
		return 'formwright-resend-entry_' . (int) $entry_id . '_' . $key;
	}

	/**
	 * Handle the Resend button.
	 *
	 * @return void
	 */
	public static function handle() {
		$entry_id = isset( $_POST['entry'] ) ? absint( wp_unslash( $_POST['entry'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked below, the nonce names the entry and key.
		$key      = isset( $_POST['key'] ) && is_string( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked below.

		if ( ! Access::can( 'formwright_edit_entries', null, $entry_id ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'formwright' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( self::nonce_action( $entry_id, $key ) );

		$shown = isset( $_POST['shown'] ) && is_string( $_POST['shown'] ) ? sanitize_text_field( wp_unslash( $_POST['shown'] ) ) : '';
		$now   = self::recipients( $entry_id, $key );
		if ( $now && self::fingerprint( $now ) !== $shown ) {
			$args = [
				'message' => 'resend_confirm',
				'fw_key'  => rawurlencode( $key ),
			];
		} else {
			$args = [ 'message' => 'resend_' . self::resend( $entry_id, $key ) ];
		}

		wp_safe_redirect( add_query_arg( $args, Entries_Screen::view_url( $entry_id ) ) );
		exit;
	}

	/**
	 * Who a resend would go to now.
	 *
	 * @param int    $entry_id Entry ID.
	 * @param string $key      Notification key.
	 * @return string[] Empty when it cannot be sent (resend() has the reason).
	 */
	public static function recipients( $entry_id, $key ) {
		if ( ! Access::can( 'formwright_edit_entries', null, (int) $entry_id ) || 1 !== preg_match( self::KEY_PATTERN, (string) $key ) ) {
			return [];
		}
		$entry = Entries_Repository::get( (int) $entry_id );
		$ctx   = null === $entry ? null : self::context( $entry );
		return null === $ctx ? [] : Mailer::recipients_now( $ctx, (string) $key );
	}

	/**
	 * A short value that is the same for the same addresses in any order.
	 *
	 * @param string[] $addresses Addresses.
	 * @return string
	 */
	public static function fingerprint( array $addresses ) {
		$addresses = array_unique( array_map( 'strtolower', $addresses ) );
		sort( $addresses );
		return md5( implode( ',', $addresses ) );
	}

	/**
	 * Resend one notification of an entry as the current user.
	 *
	 * @param int    $entry_id Entry ID.
	 * @param string $key      Notification key.
	 * @return string sent, failed, held, norecipient, stopped, denied, noentry, blocked (spam or trash), noform or nokey.
	 */
	public static function resend( $entry_id, $key ) {
		if ( ! Access::can( 'formwright_edit_entries', null, (int) $entry_id ) ) {
			return 'denied';
		}
		if ( 1 !== preg_match( self::KEY_PATTERN, (string) $key ) ) {
			return 'nokey';
		}
		$entry = Entries_Repository::get( (int) $entry_id );
		if ( null === $entry ) {
			return 'noentry';
		}
		if ( 'spam' === $entry['status'] || 'trash' === $entry['status'] ) {
			return 'blocked';
		}
		$ctx = self::context( $entry );
		if ( null === $ctx ) {
			return 'noform';
		}
		return Mailer::resend( $ctx, (string) $key, get_current_user_id() );
	}

	/**
	 * A submission context for a stored entry: its values against the schema it was validated against, the
	 * current form, and its user, source, time and page.
	 *
	 * @param array<string, mixed> $entry Entries_Repository::get().
	 * @return Submission_Context|null Null when the form cannot be found in its source any more.
	 */
	private static function context( array $entry ) {
		$schema = Schema_Resolver::resolve( (string) $entry['form_id'], (string) $entry['source'] );
		if ( null === $schema ) {
			return null;
		}
		$validation = Schema_Store::get( (string) $entry['schema_hash'] );
		$validation = null === $validation ? $schema : $validation;

		$values = [];
		foreach ( $validation->fields as $field ) {
			$name            = (string) ( $field['name'] ?? '' );
			$list            = array_values( $entry['values'][ $name ] ?? [] );
			$values[ $name ] = Field_Types::is_multi( (string) ( $field['type'] ?? '' ), $field ) ? $list : (string) ( $list[0] ?? '' );
		}

		$page_url   = '';
		$page_title = '';
		$parsed     = Source_Ref::parse( (string) $entry['source'] );
		$post       = null !== $parsed && 'post' === $parsed['type'] ? get_post( $parsed['post_id'] ) : null;
		if ( $post instanceof \WP_Post && 'wp_block' !== $post->post_type ) {
			$url        = get_permalink( $post );
			$page_url   = is_string( $url ) ? $url : '';
			$page_title = trim( wp_strip_all_tags( $post->post_title ) );
		}

		$user = (int) $entry['user_id'] > 0 ? get_userdata( (int) $entry['user_id'] ) : false;

		return new Submission_Context(
			$schema,
			$validation,
			[
				'values'      => $values,
				'entry_id'    => (int) $entry['id'],
				'user'        => $user ? $user : null,
				'created_gmt' => (string) $entry['created_gmt'],
				'page_url'    => $page_url,
				'page_title'  => $page_title,
			]
		);
	}
}
