<?php
/**
 * Tests for the All forms screen, its data and the forms REST additions.
 *
 * @package Formwright
 */

require_once dirname( __DIR__ ) . '/includes/class-fw-admin-test-case.php';

use Formwright\Admin_Menu;
use Formwright\Entries_Repository;
use Formwright\Form_Index;
use Formwright\Forms_Data;
use Formwright\Forms_Screen;

/**
 * Class FormsScreenTest
 *
 * @group admin
 * @group security
 */
class FormsScreenTest extends FW_Admin_Test_Case {

	/**
	 * Leave no request behind.
	 *
	 * @return void
	 */
	public function tear_down() {
		$_GET     = [];
		$_REQUEST = [];
		parent::tear_down();
	}

	/**
	 * Load and render the screen for a query string.
	 *
	 * @param array<string, string> $get Query arguments.
	 * @return string
	 */
	private function screen( array $get = [] ) {
		$get      = array_merge( [ 'page' => 'formwright-forms' ], $get );
		$_GET     = $get;
		$_REQUEST = $get;
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The hook suffix of the screen being shown.
		$GLOBALS['hook_suffix'] = 'forms_page_formwright-forms';
		set_current_screen( 'forms_page_formwright-forms' );
		Forms_Screen::load();
		ob_start();
		Forms_Screen::render();
		return (string) ob_get_clean();
	}

	/**
	 * Add a form on a page of its own and remember its ID.
	 *
	 * @param string $title Form title ('' for none).
	 * @param array  $attrs Other form attributes.
	 * @param array  $post  Post fields.
	 * @return string Form ID.
	 */
	private function form( $title, array $attrs = [], array $post = [] ) {
		if ( '' !== $title ) {
			$attrs['title'] = $title;
		}
		$this->make_form( null, $attrs, $post );
		return $this->form_id;
	}

	/**
	 * The data of one form for the current user.
	 *
	 * @param string $form_id Form ID.
	 * @return array<string, mixed>
	 */
	private function data( $form_id ) {
		foreach ( Forms_Data::describe( Forms_Data::query( [ 'view' => 'any' ] )['rows'] ) as $item ) {
			if ( $item['form_id'] === $form_id ) {
				return $item;
			}
		}
		$this->fail( 'No such form.' );
	}

	/**
	 * Form IDs of a query, in order.
	 *
	 * @param array<string, mixed> $args Forms_Data::query() arguments.
	 * @return string[]
	 */
	private function ids( array $args ) {
		return wp_list_pluck( Forms_Data::query( $args )['rows'], 'form_id' );
	}

	/**
	 * Views, counts, search and the deleted view.
	 *
	 * @return void
	 */
	public function test_views_search_and_deleted() {
		wp_delete_post( (int) substr( $this->source, 5 ), true ); // The set_up form becomes "deleted".
		$gone  = $this->form_id;
		$live  = $this->form( 'Alpha contact' );
		$draft = $this->form( 'Beta 100% quote', [], [ 'post_status' => 'draft' ] );
		$this->be_admin();

		$counts = Forms_Data::view_counts();
		$this->assertSame(
			[
				'all'      => 2,
				'live'     => 1,
				'not_live' => 1,
				'deleted'  => 1,
			],
			$counts
		);
		$this->assertSame( [ $live, $draft ], $this->ids( [] ) );
		$this->assertSame( [ $live ], $this->ids( [ 'view' => 'live' ] ) );
		$this->assertSame( [ $draft ], $this->ids( [ 'view' => 'not_live' ] ) );
		$this->assertSame( [ $gone ], $this->ids( [ 'view' => 'deleted' ] ) );
		$this->assertSame( [ $draft ], $this->ids( [ 'search' => '100%' ] ) );
		$this->assertSame( [], $this->ids( [ 'search' => '1_0' ] ), 'LIKE wildcards are literal.' );

		$html = $this->screen( [ 'status' => 'deleted' ] );
		$this->assertStringContainsString( 'Unknown', $html, 'A deleted form has no current recipients.' );
		$this->assertSame( [], $this->data( $gone )['recipients'] );

		$html = $this->screen( [ 's' => 'alpha' ] );
		$this->assertStringContainsString( 'Alpha contact', $html );
		$this->assertStringNotContainsString( 'Beta 100% quote', $html );
		$this->assertStringContainsString( 'post-new.php?post_type=formwright_form', $html );
		$this->assertStringContainsString( 'edit.php?post_type=formwright_form', $html );
	}

	/**
	 * Sorting by title, entries and last entry; anything else falls back to the title.
	 *
	 * @return void
	 */
	public function test_sort_whitelist() {
		wp_delete_post( (int) substr( $this->source, 5 ), true );
		$a = $this->form( 'A' );
		$this->add_entry( [], [ 'created_gmt' => '2027-01-03 00:00:00' ] );
		$b = $this->form( 'B' );
		$this->add_entry( [], [ 'created_gmt' => '2027-01-01 00:00:00' ] );
		$this->add_entry( [], [ 'created_gmt' => '2027-01-02 00:00:00' ] );
		$this->add_entry(
			[],
			[
				'status'      => 'spam',
				'created_gmt' => '2027-01-09 00:00:00',
			]
		);
		$this->be_admin();

		$this->assertSame(
			[ $b, $a ],
			$this->ids(
				[
					'orderby' => 'title',
					'order'   => 'desc',
				]
			)
		);
		$this->assertSame(
			[ $b, $a ],
			$this->ids(
				[
					'orderby' => 'entries',
					'order'   => 'desc',
				]
			)
		);
		$this->assertSame(
			[ $a, $b ],
			$this->ids(
				[
					'orderby' => 'last_entry',
					'order'   => 'desc',
				]
			)
		);
		$this->assertSame(
			[ $a, $b ],
			$this->ids(
				[
					'orderby' => 'form_id; DROP TABLE x',
					'order'   => 'sideways',
				]
			)
		);
		$this->assertSame( 2, $this->data( $b )['entries'], 'Spam is not counted.' );
		$this->assertSame( '2027-01-02 00:00:00', $this->data( $b )['last_entry'] );

		$page = Forms_Data::query(
			[
				'per_page' => 1,
				'page'     => 2,
			]
		);
		$this->assertSame( 2, $page['total'] );
		$this->assertSame( [ $b ], wp_list_pluck( $page['rows'], 'form_id' ) );
		$this->assertStringContainsString( '>B</a>', $this->screen( [ 'paged' => '9' ] ) );
	}

	/**
	 * The location filter, and widgets as locations.
	 *
	 * @return void
	 */
	public function test_type_filter_and_widget_location() {
		$post_form = $this->form_id;
		$widget_id = wp_generate_uuid4();
		register_sidebar( [ 'id' => 'fw-test' ] );
		update_option( 'widget_block', [ 3 => [ 'content' => $this->form_markup( $widget_id, $this->default_inner(), [ 'title' => 'In a widget' ] ) ] ] );
		update_option( 'sidebars_widgets', [ 'fw-test' => [ 'block-3' ] ] );
		Form_Index::reindex_widgets();
		$this->be_admin();

		$this->assertSame( [ $widget_id ], $this->ids( [ 'type' => 'widget' ] ) );
		$this->assertSame( [ $post_form ], $this->ids( [ 'type' => 'post' ] ) );
		$this->assertSame( [], $this->ids( [ 'type' => 'template' ] ) );
		$item = $this->data( $widget_id );
		$this->assertSame( 'Widget area', $item['locations'][0]['title'] );
		$this->assertTrue( $item['recipients_known'] );

		$this->map_caps( [ 'formwright_view_entries' => 'edit_posts' ] );
		$this->be_role( 'contributor' );
		$this->assertSame( 'Hidden location', $this->data( $widget_id )['locations'][0]['title'] );
		unregister_sidebar( 'fw-test' );
	}

	/**
	 * A template of the active theme is named, linked and read for its recipients.
	 *
	 * @return void
	 */
	public function test_template_source() {
		switch_theme( 'twentytwentyfive' );
		$form_id = wp_generate_uuid4();
		$this->be_admin();
		$post_id = wp_insert_post(
			wp_slash(
				[
					'post_type'    => 'wp_template',
					'post_status'  => 'publish',
					'post_name'    => 'page',
					'post_title'   => 'Page template',
					'post_content' => $this->form_markup( $form_id, $this->default_inner(), [ 'title' => 'T' ] ),
					'tax_input'    => [ 'wp_theme' => [ 'twentytwentyfive' ] ],
				]
			),
			true
		);
		$this->assertIsInt( $post_id );
		wp_set_post_terms( $post_id, 'twentytwentyfive', 'wp_theme' );
		Form_Index::index_source( 'template:twentytwentyfive//page' );

		$item = $this->data( $form_id );
		$this->assertSame( 'Page template', $item['owner']['title'] );
		$this->assertStringContainsString( 'site-editor.php', $item['owner']['edit_url'] );
		$this->assertTrue( $item['recipients_known'] );
		$this->assertContains( $form_id, $this->ids( [ 'type' => 'template' ] ) );
		$this->assertNotContains( $form_id, $this->ids( [ 'type' => 'template_part' ] ) );
	}

	/**
	 * Without read_post, private and draft titles show nowhere: not as location, form title, search hit or REST value.
	 *
	 * @return void
	 */
	public function test_private_and_draft_titles_are_hidden() {
		$private = $this->form(
			'',
			[],
			[
				'post_status' => 'private',
				'post_title'  => 'Secret merger',
			]
		);
		$draft   = $this->form(
			'Own form title',
			[],
			[
				'post_status' => 'draft',
				'post_title'  => 'Secret layoffs',
			]
		);
		$this->be_admin();
		$this->assertSame( 'Secret merger', $this->data( $private )['title'] );
		$this->assertSame( 'Secret layoffs', $this->data( $draft )['owner']['title'] );
		$this->assertContains( $private, $this->ids( [ 'search' => 'merger' ] ) );

		$this->map_caps( [ 'formwright_view_entries' => 'edit_posts' ] );
		$this->be_role( 'contributor' );
		$this->assertSame( '', $this->data( $private )['title'] );
		$this->assertSame( 'Own form title', $this->data( $draft )['title'] );
		$this->assertTrue( $this->data( $draft )['owner']['hidden'] );
		$this->assertSame( '', $this->data( $draft )['owner']['edit_url'] );
		$this->assertSame( [], $this->ids( [ 'search' => 'merger' ] ) );

		$html = $this->screen();
		$this->assertStringContainsString( 'Hidden location', $html );
		$this->assertStringNotContainsString( 'Secret', $html );
		$this->assertStringNotContainsString( 'Secret', wp_json_encode( $this->call( 'GET', '/forms' )->get_data() ) );
	}

	/**
	 * Recipients of the current form: default, To, Cc, Bcc, the visitor's address, and the off-domain flag.
	 *
	 * @return void
	 */
	public function test_recipients() {
		update_option( 'home', 'https://www.example.org' );
		$form = $this->form(
			'Mail',
			[
				'notifications' => [
					[
						'to'  => 'Team <team@example.org>, {field:email}, x-{field:email}, {field:name}',
						'cc'  => 'ops@mail.example.org',
						'bcc' => 'spy@notexample.org; TEAM@example.org',
					],
					[
						'enabled' => false,
						'to'      => 'off@elsewhere.test',
					],
				],
				'autoresponder' => [
					'enabled' => true,
					'toField' => 'email',
				],
			]
		);
		$this->be_admin();

		$found = [];
		foreach ( $this->data( $form )['recipients'] as $recipient ) {
			$found[ $recipient['visitor'] ? 'visitor' : strtolower( $recipient['address'] ) ] = $recipient['external'];
		}
		$this->assertSame(
			[
				strtolower( get_option( 'admin_email' ) ) => Forms_Data::is_external( get_option( 'admin_email' ) ),
				'team@example.org'                        => false,
				'ops@mail.example.org'                    => false,
				'spy@notexample.org'                      => true,
				'visitor'                                 => false,
			],
			$found
		);

		$html = $this->screen();
		$this->assertStringContainsString( 'Visitor&#039;s address', $html );
		$this->assertStringContainsString( 'Outside your domain', $html );
		$this->assertStringNotContainsString( 'off@elsewhere.test', $html );

		update_option( 'home', 'https://shop.example.org' );
		$this->assertTrue( Forms_Data::is_external( 'a@example.org' ), 'The parent of the site host is not a subdomain of it.' );
		$this->assertFalse( Forms_Data::is_external( 'a@eu.SHOP.example.org' ) );
	}

	/**
	 * Titles are text, direction overrides are made visible.
	 *
	 * @return void
	 */
	public function test_escaping() {
		$this->form( "\"><svg onload=alert(1)>\u{202E}", [], [ 'post_title' => '<script>alert(2)</script>' ] );
		$this->be_admin();

		$html = $this->screen( [ 's' => '' ] );
		$this->assertStringNotContainsString( '<svg', $html );
		$this->assertStringNotContainsString( '<script>alert', $html );
		$this->assertStringContainsString( '[U+202E]', $html );
		$this->assertStringNotContainsString( '"><x', $this->screen( [ 's' => '"><x' ] ) );
	}

	/**
	 * A library form shows its shortcode; a form on a page, or one in the Trash, shows none.
	 *
	 * @return void
	 */
	public function test_shortcode_column() {
		$page = $this->form( 'On a page' );
		$this->be_admin();
		$this->assertSame( '', $this->data( $page )['shortcode'] );

		// The test case removes custom post types before each test.
		$config = \Formwright\Form_Library::config();
		register_post_type( $config['id'], $config['args'] );
		$library = $this->form( 'In the library', [], [ 'post_type' => \Formwright\Form_Library::POST_TYPE ] );
		$post_id = (int) substr( $this->source, strlen( 'post:' ) );
		$this->be_admin(); // form() leaves nobody logged in.
		$shortcode = '[formwright id="' . $post_id . '"]';
		$this->assertSame( $shortcode, $this->data( $library )['shortcode'] );
		$this->assertStringContainsString( 'value="' . esc_attr( $shortcode ) . '"', $this->screen() );

		wp_trash_post( $post_id );
		$this->assertStringNotContainsString( esc_attr( $shortcode ), $this->screen() );
	}

	/**
	 * A source that cannot be resolved is listed without recipients.
	 *
	 * @return void
	 */
	public function test_unresolvable_source() {
		global $wpdb;
		$wpdb->update( \Formwright\Database::table( 'forms' ), [ 'source' => 'template:gone-theme//page' ], [ 'form_id' => $this->form_id ] );
		$this->be_admin();
		$this->assertFalse( $this->data( $this->form_id )['recipients_known'] );
		$this->assertStringContainsString( 'Unknown', $this->screen() );
	}

	/**
	 * GET /forms keeps form_id, title and counts and adds the rest; forms with only entries stay listed.
	 *
	 * @return void
	 */
	public function test_rest_additions_and_permissions() {
		global $wpdb;
		$this->add_entry( [], [ 'created_gmt' => '2027-01-02 03:04:05' ] );
		$orphan = wp_generate_uuid4();
		$wpdb->insert(
			\Formwright\Database::table( 'entries' ),
			[
				'form_id'     => $orphan,
				'status'      => 'new',
				'created_gmt' => '2027-01-01 00:00:00',
			]
		);
		$this->be_admin();

		$items = array_column( $this->call( 'GET', '/forms' )->get_data(), null, 'form_id' );
		$mine  = $items[ $this->form_id ];
		$this->assertSame( [ 'form_id', 'title', 'counts', 'status', 'owner', 'locations', 'recipients', 'entries', 'last_entry' ], array_keys( $mine ) );
		$this->assertSame( 'live', $mine['status'] );
		$this->assertSame( 1, $mine['entries'] );
		$this->assertSame( 1, $mine['counts']['new'] );
		$this->assertSame( '2027-01-02T03:04:05Z', $mine['last_entry'] );
		$this->assertSame( [ 'type', 'title', 'edit_url', 'hidden' ], array_keys( $mine['locations'][0] ) );
		$this->assertSame( 'deleted', $items[ $orphan ]['status'] );
		$this->assertSame( 1, $items[ $orphan ]['entries'] );
		$this->assertSame( '2027-01-01T00:00:00Z', $items[ $orphan ]['last_entry'] );

		wp_set_current_user( 0 );
		$this->assertSame( 401, $this->call( 'GET', '/forms' )->get_status() );
		$this->be_role( 'editor' );
		$this->assertSame( 403, $this->call( 'GET', '/forms' )->get_status() );
	}

	/**
	 * "All forms" goes to the new screen for those who may view entries, else to the library list.
	 *
	 * @return void
	 */
	public function test_menu_by_capability() {
		foreach (
			[
				'administrator' => 'formwright-forms',
				'contributor'   => 'edit.php?post_type=formwright_form',
			] as $role => $target
		) {
			global $menu, $submenu, $admin_page_hooks, $_registered_pages, $_parent_pages;
			// phpcs:disable WordPress.WP.GlobalVariablesOverride.Prohibited -- Fresh admin menu state for the test.
			$menu              = [];
			$submenu           = [];
			$admin_page_hooks  = [];
			$_registered_pages = [];
			$_parent_pages     = [];
			// phpcs:enable
			$this->be_role( $role );
			Admin_Menu::add_menu();
			$this->assertSame( $target, array_column( $submenu['formwright'], 2, 0 )['All forms'], $role );
		}

		$this->be_role( 'contributor' );
		$this->expectException( 'WPDieException' );
		Forms_Screen::render();
	}

	/**
	 * The number of queries does not grow with the number of forms.
	 *
	 * @return void
	 */
	public function test_constant_query_count() {
		$this->add_entry();
		$admin = $this->be_admin();
		$count = function () use ( $admin ) {
			global $wpdb;
			wp_cache_flush();
			Form_Index::flush_cache();
			wp_set_current_user( $admin );
			$this->screen(); // Warm what is loaded once per request (options, user).
			wp_cache_flush();
			wp_set_current_user( $admin );
			$before = $wpdb->num_queries;
			$this->screen();
			return $wpdb->num_queries - $before;
		};
		$this->form( 'One more' );
		$admin = $this->be_admin();
		$two   = $count();
		for ( $i = 0; $i < 10; $i++ ) {
			$this->form( 'Form ' . $i, [], [ 'post_status' => 0 === $i % 2 ? 'draft' : 'publish' ] );
			$this->add_entry();
		}
		$admin = $this->be_admin();
		$this->assertLessThanOrEqual( $two, $count() );
	}
}
