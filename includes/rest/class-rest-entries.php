<?php
/**
 * REST routes of the Entries screen.
 *
 * @package Formwright
 */

namespace Formwright;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Rest_Entries
 *
 * formwright/v1/entries (list), entries/{id} (read, change, delete) and forms (counts for the filters and the All forms data). Every
 * permission callback asks Access::can() for the capability the action needs: a guest gets 401, a logged-in
 * user without the capability 403. Responses are never cached.
 */
class Rest_Entries {

	/**
	 * Page sizes the list accepts.
	 */
	const PER_PAGE = [ 20, 50, 100 ];

	/**
	 * Hook the routes.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', [ self::class, 'register' ] );
	}

	/**
	 * Register the routes.
	 *
	 * @return void
	 */
	public static function register() {
		Entries_Export::register();
		register_rest_route(
			Rest_Public::REST_NAMESPACE,
			'/entries',
			[
				'methods'             => 'GET',
				'callback'            => [ self::class, 'list_entries' ],
				'permission_callback' => [ self::class, 'can_view' ],
				'args'                => [
					'form'     => [
						'type'              => 'string',
						'validate_callback' => [ self::class, 'validate_form' ],
					],
					'status'   => [
						'type' => 'string',
						'enum' => Entries_Repository::STATUSES,
					],
					'page'     => [
						'type'    => 'integer',
						'default' => 1,
						'minimum' => 1,
					],
					'per_page' => [
						'type'    => 'integer',
						'default' => 20,
						'enum'    => self::PER_PAGE,
					],
				],
			]
		);

		register_rest_route(
			Rest_Public::REST_NAMESPACE,
			'/entries/(?P<id>\d+)',
			[
				[
					'methods'             => 'GET',
					'callback'            => [ self::class, 'read_entry' ],
					'permission_callback' => [ self::class, 'can_view' ],
				],
				[
					'methods'             => 'PATCH',
					'callback'            => [ self::class, 'change_entry' ],
					'permission_callback' => [ self::class, 'can_edit' ],
					'args'                => [
						'status'  => [
							'type' => 'string',
							'enum' => Entries_Repository::STATUSES,
						],
						'starred' => [
							'type' => 'boolean',
						],
					],
				],
				[
					'methods'             => 'DELETE',
					'callback'            => [ self::class, 'delete_entry' ],
					'permission_callback' => [ self::class, 'can_delete' ],
				],
			]
		);

		register_rest_route(
			Rest_Public::REST_NAMESPACE,
			'/forms',
			[
				'methods'             => 'GET',
				'callback'            => [ self::class, 'list_forms' ],
				'permission_callback' => [ self::class, 'can_view' ],
			]
		);
	}

	/**
	 * Permission: view entries.
	 *
	 * @return true|\WP_Error
	 */
	public static function can_view() {
		return self::require_cap( 'formwright_view_entries' );
	}

	/**
	 * Permission: edit entries.
	 *
	 * @return true|\WP_Error
	 */
	public static function can_edit() {
		return self::require_cap( 'formwright_edit_entries' );
	}

	/**
	 * Permission: delete entries.
	 *
	 * @return true|\WP_Error
	 */
	public static function can_delete() {
		return self::require_cap( 'formwright_delete_entries' );
	}

	/**
	 * The permission answer for a capability: true, or 401 for a guest and 403 for a user without it.
	 *
	 * @param string $cap Formwright capability.
	 * @return true|\WP_Error
	 */
	public static function require_cap( $cap ) {
		if ( Access::can( $cap ) ) {
			return true;
		}
		return new \WP_Error(
			'rest_forbidden',
			__( 'Sorry, you are not allowed to do that.', 'formwright' ),
			[ 'status' => rest_authorization_required_code() ]
		);
	}

	/**
	 * Validate the form filter: empty or an effective formId.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	public static function validate_form( $value ) {
		return is_string( $value ) && ( '' === $value || Uuid::is_valid( $value ) );
	}

	/**
	 * GET /entries.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function list_entries( \WP_REST_Request $request ) {
		$per_page = (int) $request['per_page'];
		$page     = Entries_Repository::query(
			[
				'form'     => (string) $request['form'],
				'status'   => (string) $request['status'],
				'page'     => (int) $request['page'],
				'per_page' => $per_page,
			]
		);

		$response = new \WP_REST_Response( Entry_Presenter::list_items( $page ) );
		$response->header( 'X-WP-Total', (string) $page['total'] );
		$response->header( 'X-WP-TotalPages', (string) (int) ceil( $page['total'] / max( 1, $per_page ) ) );
		Rest_Public::no_store( $response );
		return $response;
	}

	/**
	 * GET /entries/{id}.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function read_entry( \WP_REST_Request $request ) {
		$entry = Entries_Repository::get( (int) $request['id'] );
		if ( null === $entry ) {
			return self::not_found();
		}
		$response = new \WP_REST_Response( Entry_Presenter::detail( $entry ) );
		Rest_Public::no_store( $response );
		return $response;
	}

	/**
	 * PATCH /entries/{id}: status and star.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function change_entry( \WP_REST_Request $request ) {
		$id      = (int) $request['id'];
		$changes = [];
		if ( null !== $request->get_param( 'status' ) ) {
			$changes['status'] = (string) $request->get_param( 'status' );
		}
		if ( null !== $request->get_param( 'starred' ) ) {
			$changes['starred'] = filter_var( $request->get_param( 'starred' ), FILTER_VALIDATE_BOOLEAN );
		}
		if ( ! $changes ) {
			return new \WP_Error( 'rest_missing_callback_param', __( 'Send a status or starred.', 'formwright' ), [ 'status' => 400 ] );
		}
		if ( ! Entries_Repository::update( $id, $changes ) ) {
			return self::not_found();
		}
		if ( Access::can( 'formwright_view_entries' ) ) {
			return self::read_entry( $request );
		}

		// Edit without view: confirm the change only; never echo the submitted values.
		$entry = Entries_Repository::get( $id );
		if ( null === $entry ) {
			return self::not_found();
		}
		$response = new \WP_REST_Response(
			[
				'id'      => $id,
				'status'  => (string) $entry['status'],
				'starred' => 1 === (int) $entry['starred'],
			]
		);
		Rest_Public::no_store( $response );
		return $response;
	}

	/**
	 * DELETE /entries/{id}: permanent, with values and meta.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public static function delete_entry( \WP_REST_Request $request ) {
		$id = (int) $request['id'];
		if ( ! Entries_Repository::delete( $id ) ) {
			return self::not_found();
		}
		$response = new \WP_REST_Response(
			[
				'deleted' => true,
				'id'      => $id,
			]
		);
		Rest_Public::no_store( $response );
		return $response;
	}

	/**
	 * GET /forms: every indexed form (by title), then forms that only have entries left.
	 *
	 * form_id, title and counts are the filter list of 1.0; status, owner, locations, recipients, entries and
	 * last_entry (1.2) come from Forms_Data, as on the All forms screen.
	 *
	 * @return \WP_REST_Response
	 */
	public static function list_forms() {
		$counts = Entries_Repository::counts_by_form();
		$page   = Forms_Data::query( [ 'view' => 'any' ] );

		$items = [];
		$known = [];
		foreach ( Forms_Data::describe( $page['rows'] ) as $form ) {
			$known[ $form['form_id'] ] = true;
			$items[]                   = self::form_item( $form, $counts[ $form['form_id'] ] ?? [] );
		}

		$orphans = array_diff_key( $counts, $known );
		$last    = $orphans ? Entries_Repository::last_by_form() : [];
		foreach ( $orphans as $form_id => $by_status ) {
			$items[] = self::form_item(
				[
					'form_id'    => (string) $form_id,
					'title'      => '',
					'status'     => Form_Index::STATUS_DELETED,
					'owner'      => null,
					'locations'  => [],
					'recipients' => [],
					'entries'    => ( $by_status['new'] ?? 0 ) + ( $by_status['read'] ?? 0 ),
					'last_entry' => $last[ $form_id ] ?? '',
				],
				$by_status
			);
		}

		$response = new \WP_REST_Response( $items );
		Rest_Public::no_store( $response );
		return $response;
	}

	/**
	 * One item of the forms list.
	 *
	 * @param array<string, mixed> $form      Forms_Data::describe() item.
	 * @param array<string, int>   $by_status Counts per status.
	 * @return array<string, mixed>
	 */
	private static function form_item( array $form, array $by_status ) {
		$counts = [];
		foreach ( Entries_Repository::STATUSES as $status ) {
			$counts[ $status ] = $by_status[ $status ] ?? 0;
		}
		$location = static function ( array $place ) {
			return [
				'type'     => $place['type'],
				'title'    => $place['title'],
				'edit_url' => $place['edit_url'],
				'hidden'   => $place['hidden'],
			];
		};
		return [
			'form_id'    => $form['form_id'],
			'title'      => $form['title'],
			'counts'     => $counts,
			'status'     => $form['status'],
			'owner'      => null === $form['owner'] ? null : $location( $form['owner'] ),
			'locations'  => array_map( $location, $form['locations'] ),
			'recipients' => $form['recipients'],
			'entries'    => $form['entries'],
			'last_entry' => '' === $form['last_entry'] ? '' : Entry_Presenter::iso( $form['last_entry'] ),
		];
	}

	/**
	 * The 404 answer.
	 *
	 * @return \WP_Error
	 */
	private static function not_found() {
		return new \WP_Error( 'formwright_entry_not_found', __( 'No such entry.', 'formwright' ), [ 'status' => 404 ] );
	}
}
