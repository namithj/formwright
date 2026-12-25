<?php
/**
 * Core privacy tools: exporter, eraser and policy text.
 *
 * @package Formwright
 */

namespace Formwright;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Privacy
 *
 * Entries belong to a person when one of their email-type fields holds the address (the type comes from the
 * schema snapshot the entry was validated against, so a field that was an email field then still counts after the
 * form changed) or when the entry's user_id is the user with that address. The exporter and the eraser are
 * registered while privacy.exporter and privacy.eraser are on.
 *
 * The exporter lists an entry's notes with it, then the mail log rows sent to the address. The eraser deletes the
 * log rows of every entry it erases (a subject or body can hold what the person typed) and the rows that name the
 * address anywhere.
 */
class Privacy {

	/**
	 * Exporter and eraser ID.
	 */
	const ID = 'formwright-entries';

	/**
	 * Entries exported or erased per call.
	 */
	const PER_PAGE = 50;

	/**
	 * Export group of the mail log.
	 */
	const LOG_GROUP = 'formwright-mail-log';

	/**
	 * Hook the tools.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'wp_privacy_personal_data_exporters', [ self::class, 'register_exporter' ] );
		add_filter( 'wp_privacy_personal_data_erasers', [ self::class, 'register_eraser' ] );
		add_action( 'admin_init', [ self::class, 'add_policy_text' ] );
	}

	/**
	 * Register the exporter when it is on.
	 *
	 * @param mixed $exporters Registered exporters.
	 * @return mixed
	 */
	public static function register_exporter( $exporters ) {
		if ( true === Settings::get_value( 'privacy.exporter', true ) && is_array( $exporters ) ) {
			$exporters[ self::ID ] = [
				'exporter_friendly_name' => __( 'Formwright entries', 'formwright' ),
				'callback'               => [ self::class, 'export' ],
			];
		}
		return $exporters;
	}

	/**
	 * Register the eraser when it is on.
	 *
	 * @param mixed $erasers Registered erasers.
	 * @return mixed
	 */
	public static function register_eraser( $erasers ) {
		if ( true === Settings::get_value( 'privacy.eraser', true ) && is_array( $erasers ) ) {
			$erasers[ self::ID ] = [
				'eraser_friendly_name' => __( 'Formwright entries', 'formwright' ),
				'callback'             => [ self::class, 'erase' ],
			];
		}
		return $erasers;
	}

	/**
	 * Core exporter callback.
	 *
	 * @param string $email Email address.
	 * @param int    $page  1-based page.
	 * @return array{data:array<int, array<string, mixed>>, done:bool}
	 */
	public static function export( $email, $page = 1 ) {
		$page   = max( 1, (int) $page );
		$ids    = self::entry_ids( (string) $email );
		$logs   = self::sent_to( trim( (string) $email ) );
		$offset = ( $page - 1 ) * self::PER_PAGE;
		$slice  = array_slice( $ids, $offset, self::PER_PAGE );

		$data = [];
		foreach ( $slice as $id ) {
			$entry = Entries_Repository::get( $id );
			if ( null === $entry ) {
				continue;
			}
			$data[] = [
				'group_id'    => self::ID,
				'group_label' => __( 'Formwright entries', 'formwright' ),
				'item_id'     => 'formwright-entry-' . $id,
				'data'        => self::export_rows( $entry ),
			];
		}

		// Entries first, then the mail log rows, PER_PAGE items per call over both.
		$room = self::PER_PAGE - count( $slice );
		foreach ( $room > 0 ? array_slice( $logs, max( 0, $offset - count( $ids ) ), $room ) : [] as $row ) {
			$context = json_decode( (string) $row['context'], true );
			$result  = [
				'accepted' => __( 'Accepted by WordPress mail', 'formwright' ),
				'failed'   => __( 'Failed', 'formwright' ),
				'skipped'  => __( 'Not sent', 'formwright' ),
			];
			$data[]  = [
				'group_id'    => self::LOG_GROUP,
				'group_label' => __( 'Formwright mail log', 'formwright' ),
				'item_id'     => 'formwright-mail-' . (int) $row['id'],
				'data'        => [
					[
						'name'  => __( 'Date (UTC)', 'formwright' ),
						'value' => (string) $row['created_gmt'],
					],
					[
						'name'  => __( 'Subject', 'formwright' ),
						'value' => esc_html( (string) ( $context['subject'] ?? '' ) ),
					],
					[
						'name'  => __( 'Result', 'formwright' ),
						'value' => $result[ Mail_Log::result( (string) $row['level'], (array) $context ) ],
					],
				],
			];
		}

		return [
			'data' => $data,
			'done' => count( $ids ) + count( $logs ) <= $page * self::PER_PAGE,
		];
	}

	/**
	 * Core eraser callback. Deletes up to PER_PAGE entries per call; the rest comes on the next call.
	 *
	 * @param string $email Email address.
	 * @param int    $page  1-based page (unused: the erased entries are gone, so each call starts at the top).
	 * @return array{items_removed:bool, items_retained:bool, messages:string[], done:bool}
	 */
	public static function erase( $email, $page = 1 ) {
		unset( $page );
		$email = (string) $email;
		$ids   = self::entry_ids( $email );
		$batch = array_slice( $ids, 0, self::PER_PAGE );
		// Before the entries go: a later call could no longer tell which rows were theirs.
		$log_rows = self::erase_entry_mail_log( $batch );
		$removed  = Entries_Repository::delete_many( $batch );
		$done     = count( $ids ) <= self::PER_PAGE;

		if ( $done ) {
			$log_rows += self::erase_mail_log( $email );
		}

		$messages = [];
		if ( $removed > 0 ) {
			/* translators: %d: number of entries. */
			$messages[] = sprintf( _n( 'Removed %d Formwright entry.', 'Removed %d Formwright entries.', $removed, 'formwright' ), $removed );
		}
		if ( $log_rows > 0 ) {
			/* translators: %d: number of rows. */
			$messages[] = sprintf( _n( 'Removed %d row from the Formwright mail log.', 'Removed %d rows from the Formwright mail log.', $log_rows, 'formwright' ), $log_rows );
		}

		return [
			'items_removed'  => $removed > 0 || $log_rows > 0,
			'items_retained' => false,
			'messages'       => $messages,
			'done'           => $done,
		];
	}

	/**
	 * IDs of the entries that belong to an address, oldest first.
	 *
	 * Reads entry_values by exact value (the value_prefix index), then keeps the entries where the field is an
	 * email field in the entry's own snapshot; adds the entries of the user with that address.
	 *
	 * @param string $email Email address.
	 * @return int[]
	 */
	public static function entry_ids( $email ) {
		global $wpdb;

		$email = trim( $email );
		if ( '' === $email || ! is_email( $email ) ) {
			return [];
		}

		$values  = esc_sql( Database::table( 'entry_values' ) );
		$entries = esc_sql( Database::table( 'entries' ) );

		$matches = $wpdb->get_results( $wpdb->prepare( "SELECT v.entry_id, v.field, e.schema_hash FROM {$values} v INNER JOIN {$entries} e ON e.id = v.entry_id WHERE v.value = %s", $email ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own tables; names built from $wpdb->prefix.

		$ids = [];
		foreach ( is_array( $matches ) ? $matches : [] as $match ) {
			$schema = Schema_Store::get( (string) $match['schema_hash'] );
			$field  = $schema ? $schema->field( (string) $match['field'] ) : null;
			// Fail safe: without a snapshot (corrupt data, C-4.4) or the field in it, an exact match of the address is personal data.
			if ( null === $field || ( is_array( $field ) && 'email' === ( $field['type'] ?? '' ) ) ) {
				$ids[] = (int) $match['entry_id'];
			}
		}

		$user = get_user_by( 'email', $email );
		if ( $user instanceof \WP_User ) {
			$by_user = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$entries} WHERE user_id = %d", (int) $user->ID ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table; name built from $wpdb->prefix.
			$ids     = array_merge( $ids, array_map( 'intval', is_array( $by_user ) ? $by_user : [] ) );
		}

		$ids = array_values( array_unique( $ids ) );
		sort( $ids );
		return $ids;
	}

	/**
	 * Delete the mail log rows of some entries.
	 *
	 * @param int[] $entry_ids Entry IDs (at most PER_PAGE).
	 * @return int Rows deleted.
	 */
	private static function erase_entry_mail_log( array $entry_ids ) {
		global $wpdb;

		if ( ! $entry_ids ) {
			return 0;
		}
		$likes = [];
		foreach ( $entry_ids as $id ) {
			$likes[] = '%' . $wpdb->esc_like( '"entry":' . (int) $id . ',' ) . '%';
			$likes[] = '%' . $wpdb->esc_like( '"entry":' . (int) $id . '}' ) . '%';
		}

		$delete = [];
		foreach ( self::mail_rows( 'context', $likes ) as $row ) {
			$context = json_decode( (string) $row['context'], true );
			if ( is_array( $context ) && in_array( (int) ( $context['entry'] ?? 0 ), $entry_ids, true ) ) {
				$delete[] = (int) $row['id'];
			}
		}
		return self::delete_log_rows( $delete );
	}

	/**
	 * Delete the mail log rows that name an address: as a recipient or in a header, or inside the subject, body
	 * or error.
	 *
	 * @param string $email Email address.
	 * @return int Rows deleted.
	 */
	private static function erase_mail_log( $email ) {
		global $wpdb;

		if ( '' === trim( $email ) || ! is_email( trim( $email ) ) ) {
			return 0;
		}
		$email = trim( $email );
		$whole = '/(?<![A-Za-z0-9._%+-])' . preg_quote( $email, '/' ) . '(?![A-Za-z0-9_-]|\.[A-Za-z0-9])/i';

		$delete = [];
		foreach ( self::mail_rows( 'context', [ '%' . $wpdb->esc_like( $email ) . '%' ] ) as $row ) {
			$context = json_decode( (string) $row['context'], true );
			if ( ! is_array( $context ) ) {
				continue;
			}
			$text = implode( "\n", array_filter( [ $context['subject'] ?? '', $context['body'] ?? '', $context['error'] ?? '' ], 'is_string' ) );
			if ( self::lists_address( $context, $email ) || 1 === preg_match( $whole, $text ) ) {
				$delete[] = (int) $row['id'];
			}
		}
		return self::delete_log_rows( $delete );
	}

	/**
	 * The mail log rows sent to an address, oldest first.
	 *
	 * @param string $email Email address.
	 * @return array<int, array<string, mixed>>
	 */
	private static function sent_to( $email ) {
		global $wpdb;

		if ( '' === $email || ! is_email( $email ) ) {
			return [];
		}
		return array_values(
			array_filter(
				self::mail_rows( 'context', [ '%' . $wpdb->esc_like( $email ) . '%' ] ),
				static function ( $row ) use ( $email ) {
					$context = json_decode( (string) $row['context'], true );
					return is_array( $context ) && isset( $context['to'] ) && self::lists_address( $context['to'], $email );
				}
			)
		);
	}

	/**
	 * Mail log rows whose column matches one of some LIKE patterns, oldest first.
	 *
	 * @param string   $column Column name.
	 * @param string[] $likes  Escaped LIKE patterns.
	 * @return array<int, array<string, mixed>>
	 */
	private static function mail_rows( $column, array $likes ) {
		global $wpdb;

		$where = implode( ' OR ', array_fill( 0, count( $likes ), '%i LIKE %s' ) );
		$args  = [ Database::table( 'log' ) ];
		foreach ( $likes as $like ) {
			array_push( $args, $column, $like );
		}
		$suppress = $wpdb->suppress_errors();
		$rows     = $wpdb->get_results( $wpdb->prepare( "SELECT id, level, context, created_gmt FROM %i WHERE type = 'mail' AND ({$where}) ORDER BY id ASC", $args ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Own table; one argument per placeholder.
		$wpdb->suppress_errors( $suppress );

		return is_array( $rows ) ? $rows : [];
	}

	/**
	 * Delete log rows by ID.
	 *
	 * @param int[] $ids Row IDs.
	 * @return int Rows deleted.
	 */
	private static function delete_log_rows( array $ids ) {
		global $wpdb;

		if ( ! $ids ) {
			return 0;
		}
		$marks    = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );
		$suppress = $wpdb->suppress_errors();
		$deleted  = (int) $wpdb->query( $wpdb->prepare( "DELETE FROM %i WHERE id IN ({$marks})", array_merge( [ Database::table( 'log' ) ], $ids ) ) ); // phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Own table; IDs are placeholders.
		$wpdb->suppress_errors( $suppress );

		return $deleted;
	}

	/**
	 * Whether any string in a decoded log context is, or is a comma list holding, the address (not a longer address that contains it).
	 *
	 * @param mixed  $node  Decoded JSON.
	 * @param string $email Address.
	 * @return bool
	 */
	private static function lists_address( $node, $email ) {
		if ( is_array( $node ) ) {
			foreach ( $node as $child ) {
				if ( self::lists_address( $child, $email ) ) {
					return true;
				}
			}
			return false;
		}
		if ( ! is_string( $node ) ) {
			return false;
		}
		foreach ( explode( ',', $node ) as $part ) {
			$part = trim( (string) preg_replace( '/^\s*(?:reply-to|cc|bcc|from)\s*:/i', '', $part ) );
			if ( 1 === preg_match( '/<([^>]+)>$/', $part, $found ) ) {
				$part = $found[1];
			}
			if ( 0 === strcasecmp( $part, $email ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The name/value rows of one exported entry: every field with its label, then what else is stored about it.
	 *
	 * @param array<string, mixed> $entry Entries_Repository::get().
	 * @return array<int, array{name:string, value:string}>
	 */
	private static function export_rows( array $entry ) {
		$schema = Schema_Store::get( (string) $entry['schema_hash'] );
		$form   = Form_Index::get_row( (string) $entry['form_id'] );

		$rows = [
			[
				'name'  => __( 'Form', 'formwright' ),
				'value' => is_array( $form ) ? (string) $form['title'] : '',
			],
			[
				'name'  => __( 'Submitted (UTC)', 'formwright' ),
				'value' => (string) $entry['created_gmt'],
			],
		];
		foreach ( Entry_Presenter::fields( $schema, $entry['values'] ) as $field ) {
			$rows[] = [
				'name'  => (string) $field['label'],
				'value' => implode( ', ', wp_list_pluck( $field['values'], 'value' ) ),
			];
		}
		if ( ! empty( $entry['ip'] ) ) {
			$rows[] = [
				'name'  => __( 'IP address', 'formwright' ),
				'value' => (string) $entry['ip'],
			];
		}
		if ( ! empty( $entry['user_agent'] ) ) {
			$rows[] = [
				'name'  => __( 'User agent', 'formwright' ),
				'value' => (string) $entry['user_agent'],
			];
		}
		foreach ( Entry_Notes::for_entry( (int) $entry['id'] ) as $note ) {
			$rows[] = [
				/* translators: %s: date and time. */
				'name'  => sprintf( __( 'Note (%s UTC)', 'formwright' ), $note['date_gmt'] ),
				'value' => ( '' !== $note['author'] ? $note['author'] . ': ' : '' ) . $note['text'],
			];
		}
		return $rows;
	}

	/**
	 * Suggest text for the site's privacy policy.
	 *
	 * @return void
	 */
	public static function add_policy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		wp_add_privacy_policy_content( 'Formwright', wp_kses_post( wpautop( self::policy_text() ) ) );
	}

	/**
	 * The suggested policy text.
	 *
	 * @return string
	 */
	public static function policy_text() {
		$days = Settings::get_value( 'general.retention_days', 0 );

		$text  = '<h2>' . __( 'Contact forms (Formwright)', 'formwright' ) . '</h2>';
		$text .= '<p class="privacy-policy-tutorial">' . __( 'Suggested text. Review it and adjust it to how you use your forms.', 'formwright' ) . '</p>';
		$text .= '<p>' . __( 'When you send a form on this site, we store what you typed in each field together with the date and time and the page the form was on. If you are logged in, your user account is stored with it. Your IP address and your browser\'s user agent are not stored unless the site owner has turned that on.', 'formwright' ) . '</p>';
		if ( is_int( $days ) && $days > 0 ) {
			/* translators: %d: number of days. */
			$text .= '<p>' . sprintf( _n( 'Entries are deleted automatically %d day after they are received.', 'Entries are deleted automatically %d days after they are received.', $days, 'formwright' ), $days ) . '</p>';
		} else {
			$text .= '<p>' . __( 'Entries are kept until the site owner deletes them.', 'formwright' ) . '</p>';
		}
		$text .= '<p>' . __( 'The form can email a notification of your message to the site owner. Delivery records (the time, the recipients and the subject) are kept for 30 days.', 'formwright' ) . '</p>';
		if ( true === Settings::get_value( 'email.log_bodies' ) ) {
			$text .= '<p>' . __( 'Those records also keep the text of each email, which can include what you typed.', 'formwright' ) . '</p>';
		}
		$text .= '<p>' . __( 'To protect the form against spam, the form uses a hidden field and a timing check, and your requests are counted for a short time using a hashed form of your IP address. No data is sent to an external service.', 'formwright' ) . '</p>';
		$text .= '<p>' . __( 'You can ask the site owner for a copy of the entries that contain your email address, or to erase them.', 'formwright' ) . '</p>';
		return $text;
	}
}
