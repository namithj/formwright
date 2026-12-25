<?php
/**
 * The mails of an entry.
 *
 * @package Formwright
 */

namespace Formwright;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Mail_Refs
 *
 * One entry_meta row "mail_ref" per sent or failed attempt for a stored entry (C-4.7):
 * {"log":(log row ID),"key":"…","kind":"notification|resend","sent":true|false}, user_id the acting user (0 for
 * the submission itself). It holds no address. The details live in the mail log row and go when the log is
 * pruned; the reference stays with the entry and then reads as expired.
 */
class Mail_Refs {

	/**
	 * Meta key.
	 */
	const META_KEY = 'mail_ref';

	/**
	 * Record an attempt. Does nothing for a mail without a stored entry.
	 *
	 * @param int    $entry_id Entry ID.
	 * @param int    $log_id   Mail log row (0 when it could not be written).
	 * @param string $key      Notification key.
	 * @param string $kind     notification or resend.
	 * @param bool   $sent     Whether wp_mail() accepted it.
	 * @param int    $user_id  Acting user.
	 * @return void
	 */
	public static function add( $entry_id, $log_id, $key, $kind, $sent, $user_id = 0 ) {
		global $wpdb;

		if ( (int) $entry_id <= 0 ) {
			return;
		}
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Own table.
			Database::table( 'entry_meta' ),
			[
				'entry_id'    => (int) $entry_id,
				'meta_key'    => self::META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Own table, indexed with entry_id.
				'meta_value'  => (string) wp_json_encode( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Own table.
					[
						'log'  => (int) $log_id,
						'key'  => (string) $key,
						'kind' => (string) $kind,
						'sent' => (bool) $sent,
					]
				),
				'user_id'     => (int) $user_id,
				'created_gmt' => Clock::gmt_mysql(),
			],
			[ '%d', '%s', '%s', '%d', '%s' ]
		);
	}

	/**
	 * The mails of an entry, oldest first, each with what its log row still says.
	 *
	 * @param int $entry_id Entry ID.
	 * @return array<int, array<string, mixed>> date_gmt, key, kind, sent, expired, to (string[]), subject, error. An expired row has empty to, subject and error.
	 */
	public static function for_entry( $entry_id ) {
		global $wpdb;

		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT meta_value, created_gmt FROM %i WHERE entry_id = %d AND meta_key = %s ORDER BY meta_id ASC', Database::table( 'entry_meta' ), (int) $entry_id, self::META_KEY ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.

		$refs = [];
		foreach ( is_array( $rows ) ? $rows : [] as $row ) {
			$ref = json_decode( (string) $row['meta_value'], true );
			if ( is_array( $ref ) ) {
				$refs[] = $ref + [ 'date_gmt' => (string) $row['created_gmt'] ];
			}
		}
		if ( ! $refs ) {
			return [];
		}

		$logs = Mail_Log::contexts( array_map( 'intval', array_column( $refs, 'log' ) ) );

		$out = [];
		foreach ( $refs as $ref ) {
			$context = $logs[ (int) ( $ref['log'] ?? 0 ) ] ?? null;
			// A log ID can be reused after the table is emptied: the row must be about this entry.
			if ( null !== $context && (int) ( $context['entry'] ?? 0 ) !== (int) $entry_id ) {
				$context = null;
			}
			$out[] = [
				'date_gmt' => $ref['date_gmt'],
				'key'      => (string) ( $ref['key'] ?? '' ),
				'kind'     => (string) ( $ref['kind'] ?? '' ),
				'sent'     => true === ( $ref['sent'] ?? false ),
				'expired'  => null === $context,
				'to'       => array_map( 'strval', (array) ( $context['to'] ?? [] ) ),
				'subject'  => (string) ( $context['subject'] ?? '' ),
				'error'    => (string) ( $context['error'] ?? '' ),
			];
		}
		return $out;
	}
}
