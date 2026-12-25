<?php
/**
 * The site-wide view of the forms.
 *
 * @package Formwright
 */

namespace Formwright;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Forms_Data
 *
 * What "All forms" and GET formwright/v1/forms show about each row of the form index: status, the source that
 * owns it, where it shows, who its mail goes to and how many entries it has.
 *
 * The number of queries does not grow with the number of rows: the entries are aggregated in the page query,
 * the posts of all sources and places are primed together and templates are fetched in one go per type.
 *
 * A source or place is named only to a user who may read it. A form without a title of its own carries the
 * title of its source in the index, so that title is hidden from the same users too.
 */
class Forms_Data {

	/**
	 * Entry statuses the entry count and the last entry date are about (not spam, not trash).
	 */
	const COUNTED = [ 'new', 'read' ];

	/**
	 * Status views of the list: the index status, '' for every status except deleted.
	 */
	const VIEWS = [
		'all'      => '',
		'live'     => Form_Index::STATUS_LIVE,
		'not_live' => Form_Index::STATUS_NOT_LIVE,
		'deleted'  => Form_Index::STATUS_DELETED,
	];

	/**
	 * Kinds of location the list can be filtered by (Source_Ref types).
	 */
	const TYPES = [ 'post', 'template', 'template_part', 'pattern', 'widget' ];

	/**
	 * Sortable columns: request value => SQL expression.
	 */
	const ORDER_BY = [
		'title'      => 'f.title',
		'entries'    => 'entries',
		'last_entry' => 'last_entry',
	];

	/**
	 * One page of index rows.
	 *
	 * @param array<string, mixed> $args "view" (a key of VIEWS, or "any" for every row), "search", "type" (one of TYPES),
	 *                                   "orderby" (a key of ORDER_BY), "order" (asc|desc), "page", "per_page" (0: all rows).
	 * @return array{rows:array<int, array<string, mixed>>, total:int}
	 */
	public static function query( array $args = [] ) {
		global $wpdb;

		$view     = (string) ( $args['view'] ?? 'all' );
		$type     = (string) ( $args['type'] ?? '' );
		$search   = (string) ( $args['search'] ?? '' );
		$per_page = max( 0, (int) ( $args['per_page'] ?? 0 ) );
		$page     = max( 1, (int) ( $args['page'] ?? 1 ) );
		$forms    = Database::table( 'forms' );

		$where  = [ '1 = %d' ];
		$params = [ 1 ];
		if ( 'any' !== $view ) {
			$status = self::VIEWS[ $view ] ?? '';
			if ( '' === $status ) {
				$where[]  = 'f.status <> %s';
				$params[] = Form_Index::STATUS_DELETED;
			} else {
				$where[]  = 'f.status = %s';
				$params[] = $status;
			}
		}
		if ( in_array( $type, self::TYPES, true ) ) {
			// The owner, or a place: the places are the only strings in the locations JSON that start with a source type.
			$where[]  = '(f.source LIKE %s OR f.locations LIKE %s)';
			$params[] = $wpdb->esc_like( $type . ':' ) . '%';
			$params[] = '%' . $wpdb->esc_like( '"' . $type . ':' ) . '%';
		}
		if ( '' !== $search ) {
			$like     = '%' . $wpdb->esc_like( $search ) . '%';
			$where[]  = 'f.title LIKE %s';
			$params[] = $like;

			// A title the user is not shown must not be findable either.
			$hidden = self::hidden_title_matches( $like );
			if ( $hidden ) {
				$where[] = 'f.form_id NOT IN (' . implode( ', ', array_fill( 0, count( $hidden ), '%s' ) ) . ')';
				$params  = array_merge( $params, $hidden );
			}
		}

		$orderby = self::ORDER_BY[ (string) ( $args['orderby'] ?? '' ) ] ?? self::ORDER_BY['title'];
		$order   = 'desc' === ( $args['order'] ?? '' ) ? 'DESC' : 'ASC';
		$clause  = implode( ' AND ', $where );

		$total = 0;
		$limit = '';
		if ( $per_page > 0 ) {
			$total = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i AS f WHERE ' . $clause, array_merge( [ $forms ], $params ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- Own table; every value is a placeholder.
			$limit = $wpdb->prepare( ' LIMIT %d OFFSET %d', $per_page, ( $page - 1 ) * $per_page );
		}

		$sql  = 'SELECT f.form_id, f.stored_id, f.source, f.title, f.status, f.locations, COALESCE(e.entries, 0) AS entries, e.last_entry FROM %i AS f'
			. ' LEFT JOIN (SELECT form_id, COUNT(*) AS entries, MAX(created_gmt) AS last_entry FROM %i WHERE status IN (%s, %s) GROUP BY form_id) AS e ON e.form_id = f.form_id'
			. ' WHERE ' . $clause . ' ORDER BY ' . $orderby . ' ' . $order . ', f.form_id ASC' . $limit;
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, array_merge( [ $forms, Database::table( 'entries' ) ], self::COUNTED, $params ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- Own tables; values are placeholders, the order is from a whitelist and the limit is prepared.
		$rows = is_array( $rows ) ? $rows : [];

		return [
			'rows'  => $rows,
			'total' => $per_page > 0 ? $total : count( $rows ),
		];
	}

	/**
	 * Number of forms per view.
	 *
	 * @return array<string, int> Keys of VIEWS.
	 */
	public static function view_counts() {
		global $wpdb;

		$rows   = $wpdb->get_results( $wpdb->prepare( 'SELECT status, COUNT(*) AS total FROM %i GROUP BY status', Database::table( 'forms' ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		$counts = array_fill_keys( array_keys( self::VIEWS ), 0 );
		foreach ( is_array( $rows ) ? $rows : [] as $row ) {
			$view = array_search( (string) $row['status'], self::VIEWS, true );
			if ( false !== $view && 'all' !== $view ) {
				$counts[ $view ] += (int) $row['total'];
			}
			if ( Form_Index::STATUS_DELETED !== $row['status'] ) {
				$counts['all'] += (int) $row['total'];
			}
		}
		return $counts;
	}

	/**
	 * Describe rows of query() for the current user.
	 *
	 * @param array<int, array<string, mixed>> $rows Rows.
	 * @return array<int, array<string, mixed>> Per row, in order: form_id, title, status, owner (a location or null), locations,
	 *                                          recipients (address, visitor, external), recipients_known, entries, last_entry.
	 */
	public static function describe( array $rows ) {
		$places = [];
		$refs   = [];
		foreach ( $rows as $index => $row ) {
			$locations        = json_decode( (string) $row['locations'], true );
			$locations        = is_array( $locations ) ? $locations : [];
			$list             = isset( $locations['places'] ) && is_array( $locations['places'] ) ? $locations['places'] : [];
			$places[ $index ] = [
				'places'  => array_values( array_filter( $list, [ Source_Ref::class, 'is_valid' ] ) ),
				'ordinal' => (int) ( $locations['ordinal'] ?? 0 ),
			];
			foreach ( array_merge( [ (string) $row['source'] ], $places[ $index ]['places'] ) as $ref ) {
				if ( Source_Ref::is_valid( $ref ) ) {
					$refs[ $ref ] = true;
				}
			}
		}
		$refs      = array_keys( $refs );
		$templates = self::prime( $refs );

		$located = [];
		foreach ( $refs as $ref ) {
			$located[ $ref ] = self::location( $ref, $templates );
		}

		$forms = [];
		$items = [];
		foreach ( $rows as $index => $row ) {
			$source     = (string) $row['source'];
			$recipients = null;
			if ( Form_Index::STATUS_DELETED !== $row['status'] ) {
				if ( ! array_key_exists( $source, $forms ) ) {
					$forms[ $source ] = self::source_forms( $source, $templates );
				}
				$schema = self::current_schema( $forms[ $source ], $places[ $index ]['ordinal'], $row );
				if ( null !== $schema ) {
					$recipients = self::recipients( $schema );
				}
			}

			$items[] = [
				'form_id'          => (string) $row['form_id'],
				'title'            => self::title( (string) $row['title'], $source ),
				'status'           => (string) $row['status'],
				'owner'            => $located[ $source ] ?? null,
				'shortcode'        => self::shortcode( $source ),
				'locations'        => array_map(
					static function ( $ref ) use ( $located ) {
						return $located[ $ref ];
					},
					$places[ $index ]['places']
				),
				'recipients'       => $recipients ?? [],
				'recipients_known' => null !== $recipients,
				'entries'          => (int) $row['entries'],
				'last_entry'       => empty( $row['last_entry'] ) ? '' : (string) $row['last_entry'],
			];
		}
		return $items;
	}

	/**
	 * The shortcode of a library form the current user may read, or '' for any other form.
	 *
	 * @param string $source Owner source.
	 * @return string
	 */
	private static function shortcode( $source ) {
		$parsed = Source_Ref::parse( $source );
		$post   = null !== $parsed && 'post' === $parsed['type'] ? get_post( $parsed['post_id'] ) : null;
		if ( ! $post instanceof \WP_Post || Form_Library::POST_TYPE !== $post->post_type || 'trash' === $post->post_status || ! current_user_can( 'read_post', $post->ID ) ) {
			return '';
		}
		return Form_Library::shortcode_text( $post->ID );
	}

	/**
	 * Whether an address is outside the site's domain: not the site's host (without "www.") and not a subdomain of it.
	 *
	 * @param string $address Email address.
	 * @return bool
	 */
	public static function is_external( $address ) {
		$host = strtolower( rtrim( (string) wp_parse_url( home_url(), PHP_URL_HOST ), '.' ) );
		$host = (string) preg_replace( '/^www\./', '', $host );
		if ( function_exists( 'idn_to_ascii' ) && preg_match( '/[^\x20-\x7E]/', $host ) ) {
			$ascii = idn_to_ascii( $host );
			$host  = false === $ascii ? $host : $ascii;
		}
		$at     = strrpos( (string) $address, '@' );
		$domain = false === $at ? '' : strtolower( rtrim( substr( (string) $address, $at + 1 ), '.' ) );

		return $domain !== $host && substr( $domain, -strlen( '.' . $host ) ) !== '.' . $host;
	}

	/**
	 * IDs of the forms whose title matches a search but is hidden from the current user.
	 *
	 * @param string $like Escaped LIKE pattern.
	 * @return string[]
	 */
	private static function hidden_title_matches( $like ) {
		global $wpdb;

		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT form_id, source, title FROM %i WHERE title LIKE %s AND source LIKE %s', Database::table( 'forms' ), $like, 'post:%' ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Own table.
		$rows = is_array( $rows ) ? $rows : [];
		self::prime( array_map( 'strval', wp_list_pluck( $rows, 'source' ) ) );

		$hidden = [];
		foreach ( $rows as $row ) {
			if ( '' === self::title( (string) $row['title'], (string) $row['source'] ) ) {
				$hidden[] = (string) $row['form_id'];
			}
		}
		return $hidden;
	}

	/**
	 * The indexed title, or '' when it is the title of a post the current user may not read.
	 *
	 * @param string $title  Title in the index.
	 * @param string $source Owner source.
	 * @return string
	 */
	private static function title( $title, $source ) {
		$parsed = Source_Ref::parse( $source );
		if ( '' === $title || null === $parsed || 'post' !== $parsed['type'] ) {
			return $title;
		}
		$post = get_post( $parsed['post_id'] );
		if ( ! $post instanceof \WP_Post ) {
			// A permanently deleted post: what it was can no longer be checked.
			return current_user_can( 'read_private_posts' ) ? $title : '';
		}
		return current_user_can( 'read_post', $post->ID ) || $post->post_title !== $title ? $title : '';
	}

	/**
	 * Load the posts and templates of many references at once.
	 *
	 * @param string[] $refs Source references.
	 * @return array<string, \WP_Block_Template> Templates and parts of the active theme, by reference.
	 */
	private static function prime( array $refs ) {
		$posts = [];
		$slugs = [];
		foreach ( $refs as $ref ) {
			$parsed = Source_Ref::parse( $ref );
			if ( null === $parsed ) {
				continue;
			}
			if ( 'post' === $parsed['type'] ) {
				$posts[] = $parsed['post_id'];
			} elseif ( isset( $parsed['theme'] ) && get_stylesheet() === $parsed['theme'] ) {
				$slugs[ $parsed['type'] ][] = $parsed['slug'];
			}
		}
		if ( $posts ) {
			_prime_post_caches( array_unique( $posts ), false, false );
		}

		$templates = [];
		foreach ( $slugs as $type => $list ) {
			foreach ( get_block_templates( [ 'slug__in' => array_values( array_unique( $list ) ) ], 'template' === $type ? 'wp_template' : 'wp_template_part' ) as $template ) {
				$templates[ $type . ':' . $template->id ] = $template;
			}
		}
		return $templates;
	}

	/**
	 * A source or place as the current user may see it.
	 *
	 * @param string                             $ref       Source reference.
	 * @param array<string, \WP_Block_Template> $templates Result of prime().
	 * @return array{type:string, label:string, title:string, edit_url:string, hidden:bool}
	 */
	private static function location( $ref, array $templates ) {
		$parsed = Source_Ref::parse( $ref );
		$hidden = [
			'type'     => 'hidden',
			'label'    => '',
			'title'    => __( 'Hidden location', 'formwright' ),
			'edit_url' => '',
			'hidden'   => true,
		];
		$item   = [
			'type'     => $parsed['type'],
			'label'    => '',
			'title'    => '',
			'edit_url' => '',
			'hidden'   => false,
		];

		if ( 'post' === $parsed['type'] ) {
			$post = get_post( $parsed['post_id'] );
			if ( ! $post instanceof \WP_Post || ! current_user_can( 'read_post', $post->ID ) ) {
				return $hidden;
			}
			$type             = get_post_type_object( $post->post_type );
			$item['label']    = $type ? (string) $type->labels->singular_name : '';
			$item['title']    = '' !== $post->post_title ? (string) $post->post_title : __( '(no title)', 'formwright' );
			$item['edit_url'] = current_user_can( 'edit_post', $post->ID ) ? (string) get_edit_post_link( $post->ID, 'raw' ) : '';
			return $item;
		}

		// Templates, patterns and widgets have no read_post: they are named to users who may edit the theme.
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return $hidden;
		}

		switch ( $parsed['type'] ) {
			case 'template':
			case 'template_part':
				$template      = $templates[ $ref ] ?? null;
				$item['label'] = 'template' === $parsed['type'] ? __( 'Template', 'formwright' ) : __( 'Template part', 'formwright' );
				$item['title'] = null !== $template && is_string( $template->title ) && '' !== $template->title ? $template->title : $parsed['slug'];
				if ( null !== $template ) {
					$item['edit_url'] = add_query_arg(
						[
							'postType' => 'template' === $parsed['type'] ? 'wp_template' : 'wp_template_part',
							'postId'   => rawurlencode( $parsed['id'] ),
							'canvas'   => 'edit',
						],
						admin_url( 'site-editor.php' )
					);
				}
				break;
			case 'pattern':
				$pattern       = \WP_Block_Patterns_Registry::get_instance()->get_registered( $parsed['id'] );
				$item['label'] = __( 'Pattern', 'formwright' );
				$item['title'] = ! empty( $pattern['title'] ) ? (string) $pattern['title'] : $parsed['id'];
				break;
			case 'widget':
				$item['label']    = __( 'Widget', 'formwright' );
				$item['title']    = __( 'Widget area', 'formwright' );
				$item['edit_url'] = admin_url( 'widgets.php' );
				break;
		}
		return $item;
	}

	/**
	 * The form blocks of a source.
	 *
	 * @param string                             $ref       Source reference.
	 * @param array<string, \WP_Block_Template> $templates Result of prime().
	 * @return array<int, array{ordinal:int, block:array<string, mixed>}> Empty when the source cannot be loaded.
	 */
	private static function source_forms( $ref, array $templates ) {
		$parsed = Source_Ref::parse( $ref );
		if ( null === $parsed ) {
			return [];
		}
		if ( isset( $parsed['theme'] ) ) {
			return isset( $templates[ $ref ] ) ? Block_Walker::forms( parse_blocks( (string) $templates[ $ref ]->content ) ) : [];
		}
		$loaded = Source_Loader::load( $ref );
		return null === $loaded ? [] : Block_Walker::forms( $loaded['blocks'] );
	}

	/**
	 * The schema of a row's form as its source has it now.
	 *
	 * Built from the block at the row's position, without the lookups of Schema_Resolver::resolve().
	 *
	 * @param array<int, array{ordinal:int, block:array<string, mixed>}> $forms   Form blocks of the source.
	 * @param int                                                       $ordinal Position recorded in the index.
	 * @param array<string, mixed>                                      $row     Index row.
	 * @return Form_Schema|null
	 */
	private static function current_schema( array $forms, $ordinal, array $row ) {
		$stored = (string) $row['stored_id'];
		$match  = null;
		foreach ( $forms as $form ) {
			$same = '' === $stored || ( $form['block']['attrs']['formId'] ?? '' ) === $stored;
			if ( $same && $form['ordinal'] === $ordinal ) {
				$match = $form;
				break;
			}
			if ( $same && '' !== $stored && null === $match ) {
				$match = $form;
			}
		}
		return null === $match ? null : Schema_Resolver::build( $match['block'], (string) $row['form_id'], $stored, (string) $row['source'] );
	}

	/**
	 * Who the form's mail goes to, as the form is now: the default recipient, To, Cc and Bcc of the enabled
	 * notifications and the autoresponder. Read the way Merge_Tags::recipient_tags() sends.
	 *
	 * @param Form_Schema $schema Current schema.
	 * @return array<int, array{address:string, visitor:bool, external:bool}> A visitor's address is one item with an empty address.
	 */
	private static function recipients( Form_Schema $schema ) {
		$attr      = $schema->attributes;
		$templates = [];

		if ( ! empty( $attr['useDefaultNotification'] ) ) {
			$to          = trim( (string) Settings::get_value( 'email.notification_to' ) );
			$templates[] = '' !== $to ? $to : (string) get_option( 'admin_email' );
		}
		foreach ( is_array( $attr['notifications'] ?? null ) ? $attr['notifications'] : [] as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$row = array_merge( Field_Types::notification_defaults(), $row );
			if ( empty( $row['enabled'] ) ) {
				continue;
			}
			array_push( $templates, $row['to'], $row['cc'], $row['bcc'] );
		}
		$reply = $attr['autoresponder'] ?? [];
		if ( true === ( $reply['enabled'] ?? false ) && Field_Types::is_valid_name( $reply['toField'] ?? null ) ) {
			$templates[] = '{field:' . $reply['toField'] . '}';
		}

		$found   = [];
		$visitor = false;
		foreach ( $templates as $template ) {
			$parts = preg_split( '/[,;]/', is_string( $template ) ? $template : '' );
			foreach ( false === $parts ? [] : $parts as $part ) {
				$part = trim( $part );
				if ( false !== strpos( $part, '{' ) ) {
					if ( 1 === preg_match( '/^\{field:([A-Za-z0-9_-]{1,64})\}$/D', $part, $m ) && 'email' === ( $schema->field( $m[1] )['type'] ?? '' ) ) {
						$visitor = true;
					}
					continue;
				}
				if ( 1 === preg_match( '/<([^<>]+)>\s*$/', $part, $m ) ) {
					$part = trim( $m[1] );
				}
				$address = is_email( $part );
				if ( false !== $address ) {
					$found[ strtolower( $address ) ] = $address;
				}
			}
		}

		$recipients = [];
		foreach ( $found as $address ) {
			$recipients[] = [
				'address'  => $address,
				'visitor'  => false,
				'external' => self::is_external( $address ),
			];
		}
		if ( $visitor ) {
			$recipients[] = [
				'address'  => '',
				'visitor'  => true,
				'external' => false,
			];
		}
		return $recipients;
	}
}
