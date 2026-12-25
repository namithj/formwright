<?php
/**
 * The reusable forms library and its embeds.
 *
 * @package Formwright
 */

namespace Formwright;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the private library post type and render its forms in their own source.
 */
class Form_Library {

	const POST_TYPE = 'formwright_form';
	const BLOCK     = 'formwright/form-ref';

	/**
	 * Cassette CMF configuration for the library.
	 *
	 * @return array<string,mixed>
	 */
	public static function config() {
		return [
			'id'   => self::POST_TYPE,
			'args' => [
				'labels'              => [
					'name'          => __( 'Forms', 'formwright' ),
					'singular_name' => __( 'Form', 'formwright' ),
					'all_items'     => __( 'All forms', 'formwright' ),
					'add_new'       => __( 'Add form', 'formwright' ),
					'add_new_item'  => __( 'Add form', 'formwright' ),
					'edit_item'     => __( 'Edit form', 'formwright' ),
				],
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_menu'        => false,
				'show_in_rest'        => true,
				'rewrite'             => false,
				'query_var'           => false,
				'has_archive'         => false,
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'supports'            => [ 'title', 'editor', 'revisions' ],
				'template'            => [ [ Field_Types::FORM_BLOCK, [], Block_Configs::form_template() ] ],
				'template_lock'       => 'all',
			],
		];
	}

	/**
	 * Register embeds and the REST read guard.
	 */
	public static function init(): void {
		add_shortcode( 'formwright', [ self::class, 'shortcode' ] );
		add_filter( 'use_block_editor_for_post_type', [ self::class, 'use_block_editor' ], 101, 2 );
		add_filter( 'use_block_editor_for_post', [ self::class, 'use_block_editor' ], 101, 2 );
		add_filter( 'rest_pre_dispatch', [ self::class, 'guard_rest_read' ], 10, 3 );
		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', [ self::class, 'columns' ] );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', [ self::class, 'shortcode_column' ], 10, 2 );
	}

	/**
	 * The library needs the block editor even when Classic Editor is the site default.
	 *
	 * @param bool            $enabled Current editor choice.
	 * @param string|\WP_Post $post    Post type or post being edited.
	 * @return bool
	 */
	public static function use_block_editor( $enabled, $post ) {
		return self::POST_TYPE === ( $post instanceof \WP_Post ? $post->post_type : $post ) || $enabled;
	}

	/**
	 * Require access to edit posts before reading the library via REST.
	 *
	 * @param mixed            $result  Pre-dispatch result.
	 * @param \WP_REST_Server  $server  Server.
	 * @param \WP_REST_Request $request Request.
	 * @return mixed
	 */
	public static function guard_rest_read( $result, $server, $request ) {
		unset( $server );
		if ( preg_match( '#^/wp/v2/formwright_form(?:/|$)#iD', $request->get_route() ) && ! current_user_can( 'edit_posts' ) ) {
			return new \WP_Error( 'rest_forbidden', __( 'You are not allowed to read the forms library.', 'formwright' ), [ 'status' => rest_authorization_required_code() ] );
		}
		return $result;
	}

	/**
	 * Add the shortcode column to the core library list.
	 *
	 * @param string[] $columns Core columns.
	 * @return string[]
	 */
	public static function columns( $columns ) {
		$columns['shortcode'] = __( 'Shortcode', 'formwright' );
		return $columns;
	}

	/**
	 * The shortcode of a library form.
	 *
	 * @param int $id Library post ID.
	 * @return string
	 */
	public static function shortcode_text( $id ) {
		return '[formwright id="' . (int) $id . '"]';
	}

	/**
	 * Print selectable shortcode text.
	 *
	 * @param string $column Column name.
	 * @param int    $id     Library post ID.
	 */
	public static function shortcode_column( $column, $id ): void {
		if ( 'shortcode' === $column ) {
			printf( '<input type="text" class="regular-text" readonly aria-label="%s" value="%s">', esc_attr__( 'Form shortcode', 'formwright' ), esc_attr( self::shortcode_text( $id ) ) );
		}
	}

	/**
	 * Render the Form Reference block.
	 *
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string
	 */
	public static function block( $attributes ) {
		$ref = Source_Ref::post( (int) ( $attributes['ref'] ?? 0 ) );
		return null === $ref ? '' : self::render( $ref );
	}

	/**
	 * Render a library post ID or an indexed form ID.
	 *
	 * @param array<string,mixed>|string $attributes Shortcode attributes.
	 * @return string
	 */
	public static function shortcode( $attributes ) {
		$id = (string) ( $attributes['id'] ?? '' );
		if ( ctype_digit( $id ) ) {
			$ref = Source_Ref::post( (int) $id );
			if ( null !== $ref ) {
				return self::render( $ref );
			}
		} elseif ( Uuid::is_valid( $id ) ) {
			$row = Form_Index::get_row( $id );
			if ( null !== $row && Form_Index::STATUS_DELETED !== $row['status'] ) {
				return self::render( $row['source'], $id );
			}
		}
		return self::missing();
	}

	/**
	 * Render only the selected form block, never the rest of the owner post.
	 *
	 * @param string $ref     Owner source.
	 * @param string $form_id Effective ID, or empty to select the library's root form.
	 * @return string
	 */
	private static function render( $ref, $form_id = '' ) {
		if ( null !== Form_Renderer::current_context() ) {
			return '';
		}

		$state = Source_Loader::state( $ref );
		if ( null === $state || ( '' === $form_id && self::POST_TYPE !== ( $state['post_type'] ?? '' ) ) ) {
			return self::missing();
		}

		$editor = 'post' === $state['kind'] && current_user_can( 'edit_post', $state['post_id'] );
		$open   = 'post' === $state['kind'] ? Submission::post_is_open( $state ) : ! empty( $state['active'] );
		// Synced and registered patterns also need an open placement in the index.
		if ( '' !== $form_id && ( 'wp_block' === ( $state['post_type'] ?? '' ) || 'pattern' === $state['kind'] ) ) {
			$open = Submission::is_open(
				new Form_Schema(
					[
						'source'  => $ref,
						'form_id' => $form_id,
					]
				)
			);
		}
		if ( ! $open && ! $editor ) {
			return '';
		}

		$source = Source_Loader::load( $ref );
		if ( null === $source ) {
			return self::missing();
		}
		$forms = Block_Walker::forms( $source['blocks'] );
		foreach ( Form_Index::plan( $ref, $forms ) as $entry ) {
			if ( '' !== $form_id && $form_id !== $entry['effective'] ) {
				continue;
			}
			$html = Source_Stack::render_embed( $ref, $entry['block'], $entry['ordinal'] );
			if ( ! $open ) {
				$html = '<p class="formwright-notice">' . esc_html__( 'This form is not public and cannot receive submissions.', 'formwright' ) . '</p>' . $html;
			}
			return $html;
		}
		return self::missing();
	}

	/**
	 * Give administrators a hint when the referenced form cannot be found.
	 *
	 * @return string
	 */
	private static function missing() {
		return current_user_can( 'manage_options' ) ? '<!-- Formwright: referenced form not found. -->' : '';
	}
}
