<?php
/**
 * Internal notes on an entry.
 *
 * @package Formwright
 */

namespace Formwright;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Entry_Notes
 *
 * A thread per entry in entry_meta under the key "note" (C-4.7): plain text, the author and the time. Notes are
 * never pruned; they go when the entry is deleted or erased, and the privacy exporter includes them. Adding
 * needs formwright_edit_entries for the entry.
 */
class Entry_Notes {

	/**
	 * Meta key.
	 */
	const META_KEY = 'note';

	/**
	 * Longest note, in characters.
	 */
	const MAX_LENGTH = 5000;

	/**
	 * admin-post action.
	 */
	const ACTION = 'formwright_add_note';

	/**
	 * Hook the handler.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_post_' . self::ACTION, [ __CLASS__, 'handle' ] );
	}

	/**
	 * Nonce action for one entry.
	 *
	 * @param int $entry_id Entry ID.
	 * @return string
	 */
	public static function nonce_action( $entry_id ) {
		return 'formwright-note-entry_' . (int) $entry_id;
	}

	/**
	 * Handle the "Add note" form.
	 *
	 * @return void
	 */
	public static function handle() {
		$entry_id = isset( $_POST['entry'] ) ? absint( wp_unslash( $_POST['entry'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked below, the nonce names the entry.

		if ( ! Access::can( 'formwright_edit_entries', null, $entry_id ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'formwright' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( self::nonce_action( $entry_id ) );

		$text  = isset( $_POST['note'] ) && is_string( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
		$added = self::add( $entry_id, $text, get_current_user_id() );

		wp_safe_redirect( add_query_arg( 'message', $added ? 'note_added' : 'note_empty', Entries_Screen::view_url( $entry_id ) ) );
		exit;
	}

	/**
	 * Add a note to an existing entry.
	 *
	 * @param int    $entry_id Entry ID.
	 * @param string $text     Note.
	 * @param int    $user_id  Author.
	 * @return bool False when the text is empty, the entry does not exist or the write failed.
	 */
	public static function add( $entry_id, $text, $user_id ) {
		global $wpdb;

		$text = trim( sanitize_textarea_field( (string) $text ) );
		$text = mb_substr( $text, 0, self::MAX_LENGTH, 'UTF-8' );
		if ( '' === $text || null === Entries_Repository::get( (int) $entry_id ) ) {
			return false;
		}

		return false !== $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
			Database::table( 'entry_meta' ),
			[
				'entry_id'    => (int) $entry_id,
				'meta_key'    => self::META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Own table, indexed with entry_id.
				'meta_value'  => $text, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Own table.
				'user_id'     => (int) $user_id,
				'created_gmt' => Clock::gmt_mysql(),
			],
			[ '%d', '%s', '%s', '%d', '%s' ]
		);
	}

	/**
	 * The notes of an entry, oldest first.
	 *
	 * @param int $entry_id Entry ID.
	 * @return array<int, array{date_gmt:string, author:string, text:string}> The author is '' for a user who is gone.
	 */
	public static function for_entry( $entry_id ) {
		global $wpdb;

		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT meta_value, user_id, created_gmt FROM %i WHERE entry_id = %d AND meta_key = %s ORDER BY meta_id ASC', Database::table( 'entry_meta' ), (int) $entry_id, self::META_KEY ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.

		$notes = [];
		foreach ( is_array( $rows ) ? $rows : [] as $row ) {
			$user    = (int) $row['user_id'] > 0 ? get_userdata( (int) $row['user_id'] ) : false;
			$notes[] = [
				'date_gmt' => (string) $row['created_gmt'],
				'author'   => $user ? (string) $user->display_name : '',
				'text'     => (string) $row['meta_value'],
			];
		}
		return $notes;
	}
}
