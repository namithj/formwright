<?php
/**
 * Reading the mail rows of the log.
 *
 * @package Formwright
 */

namespace Formwright;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Mail_Log
 *
 * The "mail" rows of formwright_log as the mail log screen, the entry screen and the failure banner read them.
 * A row's result is one of:
 *
 * - accepted: WordPress mail took the message (level info with recipients). Not proof of delivery.
 * - failed:   the transport reported an error (level error).
 * - skipped:  nothing was passed to WordPress mail, or a recipient was dropped (the rest).
 */
class Mail_Log {

	/**
	 * Results a list can be filtered by.
	 */
	const RESULTS = [ 'accepted', 'failed', 'skipped' ];

	/**
	 * SQL condition of each result. Only fixed text.
	 */
	const CONDITIONS = [
		'accepted' => " AND level = 'info' AND context LIKE '%%\"to\":%%'",
		'failed'   => " AND level = 'error'",
		'skipped'  => " AND level <> 'error' AND ( level = 'warning' OR context NOT LIKE '%%\"to\":%%' )",
	];

	/**
	 * The result of a row.
	 *
	 * @param string               $level   Row level.
	 * @param array<string, mixed> $context Decoded context.
	 * @return string One of RESULTS.
	 */
	public static function result( $level, array $context ) {
		if ( 'error' === $level ) {
			return 'failed';
		}
		return 'info' === $level && ! empty( $context['to'] ) ? 'accepted' : 'skipped';
	}

	/**
	 * One page of mail rows, newest first.
	 *
	 * @param string $result One of RESULTS, or '' for all.
	 * @param string $form   Effective formId, or '' for all.
	 * @param int    $page   1-based.
	 * @param int    $per_page Rows per page.
	 * @return array{total:int, rows:array<int, array<string, mixed>>} Each row: id, form_id, level, message, context (array), created_gmt.
	 */
	public static function query( $result, $form, $page, $per_page ) {
		global $wpdb;

		$table = Database::table( 'log' );
		$where = "type = 'mail'" . ( self::CONDITIONS[ $result ] ?? '' ) . ' AND ( %s = \'\' OR ref = %s )';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Own table; $where holds only fixed text and placeholders.
		$total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE {$where}", $table, $form, $form ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT id, ref, level, message, context, created_gmt FROM %i WHERE {$where} ORDER BY id DESC LIMIT %d OFFSET %d", $table, $form, $form, $per_page, ( max( 1, (int) $page ) - 1 ) * $per_page ), ARRAY_A );
		// phpcs:enable

		$out = [];
		foreach ( is_array( $rows ) ? $rows : [] as $row ) {
			$context = json_decode( (string) $row['context'], true );
			$out[]   = [
				'id'          => (int) $row['id'],
				'form_id'     => (string) $row['ref'],
				'level'       => (string) $row['level'],
				'message'     => (string) $row['message'],
				'context'     => is_array( $context ) ? $context : [],
				'created_gmt' => (string) $row['created_gmt'],
			];
		}
		return [
			'total' => $total,
			'rows'  => $out,
		];
	}

	/**
	 * The formIds that have mail rows.
	 *
	 * @return string[]
	 */
	public static function form_ids() {
		global $wpdb;

		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT ref FROM %i WHERE type = 'mail' AND ref <> ''", Database::table( 'log' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		return array_map( 'strval', is_array( $ids ) ? $ids : [] );
	}

	/**
	 * The contexts of some mail rows.
	 *
	 * @param int[] $ids Row IDs.
	 * @return array<int, array<string, mixed>> Row ID => context. Pruned rows are absent.
	 */
	public static function contexts( array $ids ) {
		global $wpdb;

		$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
		if ( ! $ids ) {
			return [];
		}
		$marks = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT id, context FROM %i WHERE type = 'mail' AND id IN ({$marks})", array_merge( [ Database::table( 'log' ) ], $ids ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Own table; IDs are placeholders.

		$out = [];
		foreach ( is_array( $rows ) ? $rows : [] as $row ) {
			$context = json_decode( (string) $row['context'], true );
			if ( is_array( $context ) ) {
				$out[ (int) $row['id'] ] = $context;
			}
		}
		return $out;
	}

	/**
	 * The newest failure since a moment.
	 *
	 * @param int $since Unix time.
	 * @return int Row ID, 0 when there is none.
	 */
	public static function newest_failure( $since ) {
		global $wpdb;

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT MAX(id) FROM %i WHERE type = 'mail' AND level = 'error' AND created_gmt >= %s", Database::table( 'log' ), gmdate( 'Y-m-d H:i:s', (int) $since ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
	}
}
