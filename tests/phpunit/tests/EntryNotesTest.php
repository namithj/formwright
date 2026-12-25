<?php // phpcs:disable WordPress.Security.NonceVerification -- The tests build the requests themselves.
/**
 * Tests for entry notes and the privacy tools' handling of notes and the mail log.
 *
 * @package Formwright
 */

require_once dirname( __DIR__ ) . '/includes/class-fw-admin-test-case.php';

use Formwright\Database;
use Formwright\Entries_Repository;
use Formwright\Entries_Screen;
use Formwright\Entry_Notes;
use Formwright\Log;
use Formwright\Privacy;

/**
 * Class EntryNotesTest
 *
 * @group admin
 * @group privacy
 * @group security
 */
class EntryNotesTest extends FW_Admin_Test_Case {

	/**
	 * Capture redirects and dies.
	 *
	 * @return void
	 */
	public function set_up() {
		parent::set_up();
		$this->capture_exits();
	}

	/**
	 * Leave no request behind.
	 *
	 * @return void
	 */
	public function tear_down() {
		$_GET     = [];
		$_POST    = [];
		$_REQUEST = [];
		parent::tear_down();
	}

	/**
	 * A mail log row.
	 *
	 * @param array $context Context.
	 * @return int Row ID.
	 */
	private function mail_row( array $context ) {
		return (int) Log::add( 'mail', 'info', 'Notification sent.', $context, $this->form_id );
	}

	/**
	 * IDs of the mail rows.
	 *
	 * @return int[]
	 */
	private function mail_ids() {
		global $wpdb;
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT id FROM %i WHERE type = 'mail' ORDER BY id", Database::table( 'log' ) ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Test read.
	}

	/**
	 * A note is plain text, shown escaped with its author, and printed.
	 *
	 * @return void
	 */
	public function test_add_and_escape() {
		global $wpdb;

		$id    = $this->add_entry();
		$admin = $this->be_admin();

		$_POST    = [
			'entry' => (string) $id,
			'note'  => wp_slash( "Rang O'Brien <script>alert(1)</script>\nagain" ),
		];
		$_REQUEST = $_POST + [ '_wpnonce' => wp_create_nonce( Entry_Notes::nonce_action( $id ) ) ];
		try {
			Entry_Notes::handle();
			$this->fail( 'Redirects.' );
		} catch ( FW_Test_Redirect $e ) {
			$this->assertStringContainsString( 'message=note_added', $e->location );
		}
		$this->assertSame( "Rang O'Brien \nagain", Entry_Notes::for_entry( $id )[0]['text'] );

		// A value written some other way is still only text on the screen.
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Test fixture.
			Database::table( 'entry_meta' ),
			[
				'entry_id'    => $id,
				'meta_key'    => 'note', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Test fixture.
				'meta_value'  => '<script>alert(2)</script>', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Test fixture.
				'user_id'     => $admin,
				'created_gmt' => gmdate( 'Y-m-d H:i:s' ),
			]
		);
		$_GET     = [
			'page'   => 'formwright',
			'action' => 'view',
			'entry'  => (string) $id,
		];
		$_REQUEST = $_GET;
		set_current_screen( 'toplevel_page_formwright' );
		Entries_Screen::load();
		ob_start();
		Entries_Screen::render();
		$page = (string) ob_get_clean();

		$this->assertStringNotContainsString( '<script>alert(2)', $page );
		$this->assertStringContainsString( '&lt;script&gt;alert(2)', $page );
		$this->assertStringContainsString( 'formwright_add_note', $page );
		$this->assertFalse( Entry_Notes::add( $id, "  \n ", $admin ) );
		$this->assertFalse( Entry_Notes::add( 999999, 'No such entry', $admin ) );
		Entry_Notes::add( $id, str_repeat( 'é', Entry_Notes::MAX_LENGTH + 5 ), $admin );
		$notes = Entry_Notes::for_entry( $id );
		$this->assertSame( Entry_Notes::MAX_LENGTH, mb_strlen( end( $notes )['text'], 'UTF-8' ) );
	}

	/**
	 * Only people who may edit entries add notes, with the entry's nonce.
	 *
	 * @return void
	 */
	public function test_permission_and_nonce() {
		$id    = $this->add_entry();
		$other = $this->add_entry();
		$_POST = [
			'entry' => (string) $id,
			'note'  => 'x',
		];

		$this->be_role( 'editor' );
		$_REQUEST = $_POST + [ '_wpnonce' => wp_create_nonce( Entry_Notes::nonce_action( $id ) ) ];
		try {
			Entry_Notes::handle();
			$this->fail( 'Refused.' );
		} catch ( FW_Test_Die $e ) {
			$this->assertSame( 403, $e->status );
		}

		$this->be_admin();
		$_REQUEST = $_POST + [ '_wpnonce' => wp_create_nonce( Entry_Notes::nonce_action( $other ) ) ];
		try {
			Entry_Notes::handle();
			$this->fail( 'Wrong nonce.' );
		} catch ( FW_Test_Die $e ) {
			$this->assertSame( [], Entry_Notes::for_entry( $id ) );
		}
	}

	/**
	 * Notes go with the entry, and are exported.
	 *
	 * @return void
	 */
	public function test_export_and_delete() {
		$id = $this->add_entry();
		Entry_Notes::add( $id, 'Priority customer', $this->be_admin() );

		$export = Privacy::export( 'ada@example.com' );
		$this->assertStringContainsString( 'Priority customer', (string) wp_json_encode( $export['data'] ) );

		Entries_Repository::delete( $id );
		$this->assertSame( [], $this->rows( 'entry_meta' ) );
	}

	/**
	 * The eraser removes the notes and every log row of an erased entry, also when the address is only in the
	 * subject, and rows that hold the address without an entry. Other people's rows stay.
	 *
	 * @return void
	 */
	public function test_erase_mail_log() {
		$id    = $this->add_entry();
		$other = $this->add_entry( [ 'email' => 'bob@example.com' ] );
		Entry_Notes::add( $id, 'Note', $this->be_admin() );

		$this->mail_row(
			[
				'entry'   => $id,
				'to'      => [ 'team@example.com' ],
				'subject' => 'Hello',
			]
		);
		$this->mail_row(
			[
				'entry'   => 0,
				'to'      => [ 'team@example.com' ],
				'subject' => 'From ada@example.com.',
			]
		);
		$this->mail_row(
			[
				'entry'   => 0,
				'to'      => [ 'team@example.com' ],
				'headers' => [ 'Reply-To: ada@example.com' ],
			]
		);
		$keep = [
			$this->mail_row(
				[
					'entry'   => $other,
					'to'      => [ 'team@example.com' ],
					'subject' => 'From bigada@example.com',
				]
			),
			$this->mail_row(
				[
					'entry' => $other * 10 + $id,
					'to'    => [ 'team@example.com' ],
				]
			),
		];

		$result = Privacy::erase( 'ada@example.com' );

		$this->assertTrue( $result['items_removed'] );
		$this->assertSame( $keep, $this->mail_ids() );
		$this->assertSame( [], $this->rows( 'entry_meta' ) );
	}

	/**
	 * The exporter lists the mail sent to the address after the entries, in pages.
	 *
	 * @return void
	 */
	public function test_export_paging() {
		$this->add_entry();
		for ( $i = 0; $i < Privacy::PER_PAGE + 3; $i++ ) {
			$this->mail_row(
				[
					'entry'   => 0,
					'to'      => [ 'ada@example.com' ],
					'subject' => 'Mail ' . $i,
				]
			);
		}
		$this->mail_row(
			[
				'entry'   => 0,
				'to'      => [ 'team@example.com' ],
				'subject' => 'ada@example.com',
			]
		);

		$first  = Privacy::export( 'ada@example.com', 1 );
		$second = Privacy::export( 'ada@example.com', 2 );

		$this->assertCount( Privacy::PER_PAGE, $first['data'] );
		$this->assertFalse( $first['done'] );
		$this->assertCount( 4, $second['data'] );
		$this->assertTrue( $second['done'] );
		$ids = array_column( array_merge( $first['data'], $second['data'] ), 'item_id' );
		$this->assertCount( Privacy::PER_PAGE + 4, array_unique( $ids ) );
		$this->assertSame( Privacy::LOG_GROUP, $second['data'][0]['group_id'] );
	}
}
