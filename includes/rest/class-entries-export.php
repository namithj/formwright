<?php
/**
 * Download a filtered view of entries.
 *
 * @package Formwright
 */

namespace Formwright;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stream CSV and JSON without writing a file on the server.
 */
class Entries_Export {

	const ROUTE = '/entries/export';

	/**
	 * Register the authenticated download.
	 */
	public static function register(): void {
		register_rest_route(
			Rest_Public::REST_NAMESPACE,
			self::ROUTE,
			[
				'methods'             => 'GET',
				'callback'            => [ self::class, 'response' ],
				'permission_callback' => [ self::class, 'permission' ],
				'args'                => [
					'format'  => [
						'type'    => 'string',
						'enum'    => [ 'csv', 'json' ],
						'default' => 'csv',
					],
					'bom'     => [
						'type'    => 'boolean',
						'default' => false,
					],
					'form'    => [
						'type'              => 'string',
						'validate_callback' => [ Rest_Entries::class, 'validate_form' ],
					],
					'status'  => [
						'type' => 'string',
						'enum' => array_merge( Entries_Repository::STATUSES, [ '', 'all' ] ),
					],
					'starred' => [ 'type' => 'boolean' ],
					'order'   => [
						'type' => 'string',
						'enum' => [ 'asc', 'desc' ],
					],
					's'       => [
						'type'      => 'string',
						'maxLength' => 500,
					],
					'm'       => [
						'type'    => 'string',
						'pattern' => '^[0-9]{6}$',
					],
					'from'    => [
						'type'    => 'string',
						'pattern' => '^[0-9]{4}-[0-9]{2}-[0-9]{2}$',
					],
					'to'      => [
						'type'    => 'string',
						'pattern' => '^[0-9]{4}-[0-9]{2}-[0-9]{2}$',
					],
				],
			]
		);
		add_filter( 'rest_pre_serve_request', [ self::class, 'serve' ], 10, 3 );
	}

	/**
	 * Require the export capability.
	 *
	 * @return true|\WP_Error
	 */
	public static function permission() {
		return Rest_Entries::require_cap( 'formwright_export_entries' );
	}

	/**
	 * Attachment headers (the body is written once the REST server sends these).
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function response( $request ) {
		$csv      = 'csv' === $request['format'];
		$response = new \WP_REST_Response( [] );
		$response->header( 'Content-Type', $csv ? 'text/csv; charset=UTF-8' : 'application/json; charset=UTF-8' );
		$response->header( 'Content-Disposition', 'attachment; filename="formwright-entries.' . ( $csv ? 'csv' : 'json' ) . '"' );
		$response->header( 'X-Content-Type-Options', 'nosniff' );
		Rest_Public::no_store( $response );
		return $response;
	}

	/**
	 * Serve a successfully authenticated REST export.
	 *
	 * @param bool              $served   Whether another callback served it.
	 * @param \WP_REST_Response $response Response to send.
	 * @param \WP_REST_Request  $request  Request.
	 * @return bool
	 */
	public static function serve( $served, $response, $request ) {
		if ( $served || 200 !== $response->get_status() || '/' . Rest_Public::REST_NAMESPACE . self::ROUTE !== $response->get_matched_route() || 'HEAD' === $request->get_method() ) {
			return $served;
		}

		$out = fopen( 'php://output', 'wb' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Direct response stream.
		self::write( $out, $request->get_params() );
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Direct response stream.
		return true;
	}

	/**
	 * Write the export. Header field names use the newest matching snapshot first.
	 *
	 * @param resource            $out  Destination stream.
	 * @param array<string,mixed> $args Validated REST filters and format.
	 */
	public static function write( $out, array $args ): void {
		$csv     = 'json' !== ( $args['format'] ?? '' );
		$last_id = Entries_Repository::last_id();
		$fields  = [];
		foreach ( Entries_Repository::export_rows( $args, $last_id, true ) as $snapshot ) {
			$schema = Form_Schema::from_snapshot( $snapshot['schema'] );
			if ( null !== $schema ) {
				foreach ( $schema->fields as $field ) {
					$name = $field['name'] ?? null;
					if ( Field_Types::is_valid_name( $name ) ) {
						$fields[ $name ] = true;
					}
				}
			}
		}
		$names = array_keys( $fields );
		if ( $csv ) {
			if ( ! empty( $args['bom'] ) ) {
				fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Direct response stream.
			}
			self::csv_row( $out, array_merge( [ 'entry:id', 'form:id', 'entry:date', 'entry:status', 'entry:starred' ], $names ) );
		} else {
			fwrite( $out, '{"columns":' . wp_json_encode( $names ) . ',"entries":[' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Direct response stream.
		}

		$separator = '';
		foreach ( Entries_Repository::export_rows( $args, $last_id ) as $row ) {
			if ( $csv ) {
				$cells = [ $row['id'], $row['form_id'], $row['created_gmt'], $row['status'], $row['starred'] ];
				foreach ( $names as $name ) {
					$cells[] = implode( "\n", $row['values'][ $name ] ?? [] );
				}
				self::csv_row( $out, $cells );
			} else {
				$row['id']      = (int) $row['id'];
				$row['starred'] = (bool) $row['starred'];
				$row['values']  = (object) $row['values'];
				fwrite( $out, $separator . wp_json_encode( $row, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Direct response stream.
				$separator = ',';
			}
		}
		if ( ! $csv ) {
			fwrite( $out, "]}\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Direct response stream.
		}
	}

	/**
	 * Write a CSV row with spreadsheet formula starters escaped.
	 *
	 * @param resource $out   Destination stream.
	 * @param string[] $cells Values.
	 */
	private static function csv_row( $out, array $cells ): void {
		foreach ( $cells as &$cell ) {
			if ( 1 === preg_match( '/^[=+@\-\t\r]/', (string) $cell ) ) {
				$cell = "'" . $cell;
			}
		}
		unset( $cell );
		fputcsv( $out, $cells, ',', '"', '' );
	}
}
