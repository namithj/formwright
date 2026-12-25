<?php // phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.Security.NonceVerification -- The tests build the requests themselves.
/**
 * Tests for the mail log, resend, the failure banner, the test email and transport detection.
 *
 * @package Formwright
 */

require_once dirname( __DIR__ ) . '/includes/class-fw-admin-test-case.php';

use Formwright\Clock;
use Formwright\Database;
use Formwright\Entries_Screen;
use Formwright\Entry_Presenter;
use Formwright\Log;
use Formwright\Mail_Failure_Notice;
use Formwright\Mail_Refs;
use Formwright\Mail_Resend;
use Formwright\Mail_Test;
use Formwright\Mail_Transport;
use Formwright\Mailer;
use Formwright\Submission_Context;

/**
 * Class MailLogTest
 *
 * @group mail
 * @group security
 */
class MailLogTest extends FW_Admin_Test_Case {

	/**
	 * Attributes with the default, a custom and an autoresponder mail.
	 */
	const ATTRS = [
		'notifications' => [
			[
				'enabled' => false,
				'to'      => 'off@example.com',
			],
			[
				'enabled' => true,
				'to'      => 'team@example.com',
				'subject' => 'From {field:name}',
				'body'    => '{field:message}',
			],
		],
		'autoresponder' => [
			'enabled' => true,
			'toField' => 'email',
			'subject' => 'Thanks {field:name}',
			'body'    => 'Got it',
			'format'  => 'plain',
		],
	];

	/**
	 * Fresh mailer and request.
	 *
	 * @return void
	 */
	public function set_up() {
		parent::set_up();
		$this->capture_exits();
		reset_phpmailer_instance();
		$this->make_form( null, self::ATTRS );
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
		Clock::unfreeze();
		reset_phpmailer_instance();
		parent::tear_down();
	}

	/**
	 * Store an entry and notify.
	 *
	 * @param array $values Values.
	 * @return int Entry ID.
	 */
	private function notified( array $values = [] ) {
		$id = $this->add_entry( $values );
		Mailer::notify(
			new Submission_Context(
				$this->schema(),
				null,
				[
					'values'   => array_merge( $this->good(), $values ),
					'entry_id' => $id,
				]
			)
		);
		return $id;
	}

	/**
	 * Mail log rows with decoded context.
	 *
	 * @return array
	 */
	private function mail_rows() {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM %i WHERE type = 'mail' ORDER BY id", Database::table( 'log' ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Test read.
		foreach ( $rows as &$row ) {
			$row['context'] = json_decode( $row['context'], true );
		}
		return $rows;
	}

	/**
	 * Number of mails handed to the mock mailer.
	 *
	 * @return int
	 */
	private function sent_count() {
		return count( tests_retrieve_phpmailer_instance()->mock_sent );
	}

	/**
	 * Make every send fail inside PHPMailer.
	 *
	 * @return Closure The hooked callback.
	 */
	private function break_mail() {
		$broken = static function ( $phpmailer ) {
			$phpmailer->clearAllRecipients();
		};
		add_action( 'phpmailer_init', $broken );
		return $broken;
	}

	/**
	 * Load and render a Formwright entries page.
	 *
	 * @param array $get Query arguments.
	 * @return string
	 */
	private function screen( array $get ) {
		$_GET     = array_merge( [ 'page' => 'formwright' ], $get );
		$_REQUEST = $_GET;
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The screen being shown.
		$GLOBALS['hook_suffix'] = 'toplevel_page_formwright';
		set_current_screen( 'toplevel_page_formwright' );
		Entries_Screen::load();
		ob_start();
		Entries_Screen::render();
		return (string) ob_get_clean();
	}

	/**
	 * Every attempt has its key, recipients, subject, headers and a reference on the entry; no body.
	 *
	 * @return void
	 */
	public function test_log_rows_and_references() {
		$id   = $this->notified();
		$rows = $this->mail_rows();

		$this->assertSame( [ 'default', 'custom:1', 'autoresponder' ], array_column( array_column( $rows, 'context' ), 'key' ) );
		$this->assertSame( [ 'team@example.com' ], $rows[1]['context']['to'] );
		$this->assertSame( 'From Ada Lovelace', $rows[1]['context']['subject'] );
		$this->assertSame( 'notification', $rows[1]['context']['kind'] );
		$this->assertFalse( $rows[1]['context']['visitor'] );
		$this->assertTrue( $rows[2]['context']['visitor'] );
		$this->assertNotEmpty( preg_grep( '/^From: /', $rows[1]['context']['headers'] ) );
		foreach ( $rows as $row ) {
			$this->assertArrayNotHasKey( 'body', $row['context'] );
			$this->assertSame( 'info', $row['level'] );
		}

		$mails = Mail_Refs::for_entry( $id );
		$this->assertSame( [ true, true, true ], array_column( $mails, 'sent' ) );
		$this->assertSame( [ false, false, false ], array_column( $mails, 'expired' ) );
		$this->assertSame( [ 'team@example.com' ], $mails[1]['to'] );
	}

	/**
	 * Bodies are logged only while the setting is on.
	 *
	 * @return void
	 */
	public function test_body_only_with_the_setting() {
		$this->set_settings( [ 'email' => [ 'log_bodies' => true ] ] );
		$this->notified();
		$this->assertStringContainsString( 'Hello there', $this->mail_rows()[1]['context']['body'] );
	}

	/**
	 * A transport error is logged with its reason and referenced as failed.
	 *
	 * @return void
	 */
	public function test_failure_through_wp_mail_failed() {
		$this->break_mail();
		$id = $this->notified();

		$row = $this->mail_rows()[0];
		$this->assertSame( 'error', $row['level'] );
		$this->assertStringContainsString( 'wp_mail_failed', $row['context']['error'] );
		$this->assertSame( [ false, false, false ], array_column( Mail_Refs::for_entry( $id ), 'sent' ) );
	}

	/**
	 * Nothing is referenced for a mail without a stored entry.
	 *
	 * @return void
	 */
	public function test_no_reference_without_an_entry() {
		Mailer::notify( new Submission_Context( $this->schema(), null, [ 'values' => $this->good() ] ) );

		$this->assertCount( 3, $this->mail_rows() );
		$this->assertSame( [], $this->rows( 'entry_meta' ) );
	}

	/**
	 * The logged recipients are what was passed to wp_mail() after the filter.
	 *
	 * @return void
	 */
	public function test_recipients_after_the_filter() {
		add_filter(
			'formwright_before_send_mail',
			static function ( $mail ) {
				$mail['to']        = [ 'changed@example.com' ];
				$mail['headers'][] = 'Bcc: hidden@example.com';
				return $mail;
			}
		);
		$this->notified();

		$this->assertSame( [ 'changed@example.com', 'hidden@example.com' ], $this->mail_rows()[1]['context']['to'] );
	}

	/**
	 * A pruned log leaves the reference, shown as expired; notes survive.
	 *
	 * @return void
	 */
	public function test_expired_log() {
		$id = $this->notified();
		Formwright\Entry_Notes::add( $id, 'Called them', $this->be_admin() );
		Clock::freeze( Clock::now() + 31 * DAY_IN_SECONDS );
		Log::prune();

		$this->assertSame( [ true, true, true ], array_column( Mail_Refs::for_entry( $id ), 'expired' ) );
		$this->assertStringContainsString(
			'Log expired',
			$this->screen(
				[
					'action' => 'view',
					'entry'  => $id,
				]
			)
		);
		$this->assertCount( 1, Formwright\Entry_Notes::for_entry( $id ) );
	}

	/**
	 * Resend uses the form's current recipient and records who did it.
	 *
	 * @return void
	 */
	public function test_resend_uses_current_settings() {
		$id      = $this->notified();
		$admin   = $this->be_admin();
		$attrs   = self::ATTRS;
		$post_id = (int) substr( $this->source, 5 );

		$attrs['notifications'][1]['to'] = 'fixed@example.com';
		wp_update_post(
			[
				'ID'           => $post_id,
				'post_content' => wp_slash( $this->form_markup( $this->form_id, $this->default_inner(), $attrs ) ),
			]
		);
		Formwright\Form_Index::flush_cache();

		$hooks = 0;
		add_action(
			'formwright_mail_sent',
			static function () use ( &$hooks ) {
				++$hooks;
			}
		);
		$this->assertSame( 'sent', Mail_Resend::resend( $id, 'custom:1' ) );

		$rows = $this->mail_rows();
		$last = end( $rows )['context'];
		$this->assertSame( [ 'fixed@example.com' ], $last['to'] );
		$this->assertSame( 'From Ada Lovelace', $last['subject'] );
		$this->assertSame( 'resend', $last['kind'] );
		$this->assertSame( $admin, $last['user'] );
		$this->assertSame( 1, $hooks );
		$this->assertCount( 4, Mail_Refs::for_entry( $id ) );
	}

	/**
	 * Resend is refused for spam, trash, a missing or switched-off key, and a missing form.
	 *
	 * @return void
	 */
	public function test_resend_refusals() {
		$id = $this->add_entry();
		$this->be_admin();

		$this->assertSame( 'nokey', Mail_Resend::resend( $id, 'custom:0' ), 'Switched off.' );
		$this->assertSame( 'nokey', Mail_Resend::resend( $id, 'custom:9' ) );
		$this->assertSame( 'nokey', Mail_Resend::resend( $id, 'bad key' ) );
		foreach ( [ 'spam', 'trash' ] as $status ) {
			Formwright\Entries_Repository::update( $id, [ 'status' => $status ] );
			$this->assertSame( 'blocked', Mail_Resend::resend( $id, 'default' ) );
		}
		Formwright\Entries_Repository::update( $id, [ 'status' => 'read' ] );
		wp_delete_post( (int) substr( $this->source, 5 ), true );
		Formwright\Form_Index::flush_cache();
		$this->assertSame( 'noform', Mail_Resend::resend( $id, 'default' ) );
		$this->assertSame( 0, $this->sent_count() );
	}

	/**
	 * Visitor-addressed resends go through the limits.
	 *
	 * @return void
	 */
	public function test_resend_keeps_the_visitor_limits() {
		$id = $this->notified();
		$this->be_admin();
		$before = $this->sent_count();

		$this->assertSame( 'held', Mail_Resend::resend( $id, 'autoresponder' ) );
		$this->assertSame( $before, $this->sent_count() );
	}

	/**
	 * Multi-value fields come back as lists.
	 *
	 * @return void
	 */
	public function test_resend_multi_value_fields() {
		$inner = $this->default_inner() . $this->field_markup(
			'checkboxes',
			[
				'name'    => 'topics',
				'label'   => 'Topics',
				'options' => [
					[
						'value' => 'a',
						'label' => 'Alpha',
					],
					[
						'value' => 'b',
						'label' => 'Beta',
					],
				],
			]
		);
		$this->make_form( $inner );
		$id = $this->add_entry( [ 'topics' => [ 'a', 'b' ] ] );
		$this->be_admin();

		$this->assertSame( 'sent', Mail_Resend::resend( $id, 'default' ) );
		$body = quoted_printable_decode( tests_retrieve_phpmailer_instance()->mock_sent[0]['body'] );
		$this->assertStringContainsString( 'Topics: a, b', $body );
	}

	/**
	 * The handler needs the capability and the nonce of that entry and key.
	 *
	 * @return void
	 */
	public function test_resend_handler_permission_and_nonce() {
		$id = $this->add_entry();

		$this->be_role( 'editor' );
		$this->assertSame( 'denied', Mail_Resend::resend( $id, 'default' ) );
		$_POST    = [
			'entry' => (string) $id,
			'key'   => 'default',
		];
		$_REQUEST = $_POST + [ '_wpnonce' => wp_create_nonce( Mail_Resend::nonce_action( $id, 'default' ) ) ];
		try {
			Mail_Resend::handle();
			$this->fail( 'Refused.' );
		} catch ( FW_Test_Die $e ) {
			$this->assertSame( 403, $e->status );
		}

		$this->be_admin();
		$_POST['shown'] = Mail_Resend::fingerprint( Mail_Resend::recipients( $id, 'default' ) );
		$_REQUEST       = $_POST + [ '_wpnonce' => wp_create_nonce( Mail_Resend::nonce_action( $id, 'custom:1' ) ) ];
		try {
			Mail_Resend::handle();
			$this->fail( 'Wrong nonce.' );
		} catch ( FW_Test_Die $e ) {
			$this->assertSame( 0, $this->sent_count() );
		}

		$_REQUEST = $_POST + [ '_wpnonce' => wp_create_nonce( Mail_Resend::nonce_action( $id, 'default' ) ) ];
		try {
			Mail_Resend::handle();
			$this->fail( 'Redirects.' );
		} catch ( FW_Test_Redirect $e ) {
			$this->assertStringContainsString( 'message=resend_sent', $e->location );
		}
		$this->assertSame( 1, $this->sent_count() );
	}

	/**
	 * After notifications were moved, the same position can mean another recipient: nothing is sent until that is confirmed.
	 *
	 * @return void
	 */
	public function test_resend_asks_before_new_recipients() {
		$id   = $this->notified();
		$sent = $this->sent_count();
		$this->be_admin();
		$shown = array_values(
			array_filter(
				Mail_Refs::for_entry( $id ),
				static function ( $mail ) {
					return 'custom:1' === $mail['key'];
				}
			)
		)[0]['to'];

		$attrs                           = self::ATTRS;
		$attrs['notifications'][1]['to'] = 'someone-else@example.com';
		wp_update_post(
			[
				'ID'           => (int) substr( $this->source, 5 ),
				'post_content' => wp_slash( $this->form_markup( $this->form_id, $this->default_inner(), $attrs ) ),
			]
		);
		Formwright\Form_Index::flush_cache();

		$press = function ( array $recipients ) use ( $id ) {
			$_POST    = [
				'entry' => (string) $id,
				'key'   => 'custom:1',
				'shown' => Mail_Resend::fingerprint( $recipients ),
			];
			$_REQUEST = $_POST + [ '_wpnonce' => wp_create_nonce( Mail_Resend::nonce_action( $id, 'custom:1' ) ) ];
			try {
				Mail_Resend::handle();
			} catch ( FW_Test_Redirect $e ) {
				return $e->location;
			}
			return '';
		};

		$this->assertNotSame( [], $shown );
		$location = $press( $shown );
		$this->assertStringContainsString( 'message=resend_confirm', $location );
		$this->assertSame( $sent, $this->sent_count(), 'Nothing is sent before the question is answered.' );

		wp_parse_str( (string) wp_parse_url( $location, PHP_URL_QUERY ), $query );
		$this->assertStringContainsString( 'goes to someone-else@example.com', $this->screen( $query ) );

		$this->assertStringContainsString( 'message=resend_sent', $press( [ 'Someone-Else@example.com' ] ) );
		$this->assertSame( $sent + 1, $this->sent_count() );
	}

	/**
	 * The entry screen and the mail log show visitor values as text.
	 *
	 * @return void
	 */
	public function test_screens_escape() {
		$id = $this->notified( [ 'name' => '"><svg onload=alert(1)>' ] );
		$this->be_admin();
		$this->set_settings( [ 'email' => [ 'log_bodies' => true ] ] );

		$view = $this->screen(
			[
				'action' => 'view',
				'entry'  => $id,
			]
		);
		$this->assertStringContainsString( 'Emails sent for this entry', $view );
		$this->assertStringContainsString( 'formwright_resend', $view );
		$this->assertStringNotContainsString( '<svg onload', $view );

		$log = $this->screen( [ 'view' => 'mail-log' ] );
		$this->assertStringContainsString( 'team@example.com', $log );
		$this->assertStringContainsString( 'Accepted by WordPress mail', $log );
		$this->assertStringNotContainsString( '<svg onload', $log );

		$this->assertStringContainsString(
			'No emails in the log',
			$this->screen(
				[
					'view'   => 'mail-log',
					'result' => 'failed',
				]
			)
		);
		$this->assertStringNotContainsString(
			'No emails in the log',
			$this->screen(
				[
					'view'   => 'mail-log',
					'result' => 'accepted',
					'form'   => $this->form_id,
				]
			)
		);

		$detail = Entry_Presenter::detail( Formwright\Entries_Repository::get( $id ) );
		$this->assertCount( 3, $detail['mails'] );
		$this->assertArrayNotHasKey( 'body', $detail['mails'][0] );
		$this->assertArrayNotHasKey( 'headers', $detail['mails'][0] );
		$this->assertSame( [], $detail['notes'] );
	}

	/**
	 * Print the banner on a screen.
	 *
	 * @param string $screen Screen ID.
	 * @return string
	 */
	private function banner( $screen = 'toplevel_page_formwright' ) {
		set_current_screen( $screen );
		ob_start();
		Mail_Failure_Notice::render();
		return (string) ob_get_clean();
	}

	/**
	 * The banner needs the capability, a Formwright screen, the setting and a recent failure; a new failure shows it again.
	 *
	 * @return void
	 */
	public function test_failure_banner() {
		$this->be_admin();
		$this->assertSame( '', $this->banner(), 'No failure.' );
		$broken = $this->break_mail();
		$this->notified();
		remove_action( 'phpmailer_init', $broken );

		$this->assertStringContainsString( 'result=failed', $this->banner() );
		$this->assertSame( '', $this->banner( 'dashboard' ) );

		preg_match( '/log=(\d+)/', $this->banner(), $found );
		$_GET     = [ 'log' => $found[1] ];
		$_REQUEST = [ '_wpnonce' => wp_create_nonce( Mail_Failure_Notice::ACTION ) ];
		try {
			Mail_Failure_Notice::dismiss();
		} catch ( FW_Test_Redirect $e ) {
			$this->assertNotSame( '', $e->location );
		}
		$this->assertSame( '', $this->banner(), 'Dismissed.' );

		Log::add( 'mail', 'error', 'Another failure.' );
		$this->assertNotSame( '', $this->banner() );

		$this->set_settings( [ 'email' => [ 'failure_banner' => false ] ] );
		$this->assertSame( '', $this->banner() );
		$this->set_settings( [ 'email' => [ 'failure_banner' => true ] ] );

		$this->be_role( 'editor' );
		$this->assertSame( '', $this->banner() );

		$this->be_admin();
		Clock::freeze( Clock::now() + DAY_IN_SECONDS + 60 );
		$this->assertSame( '', $this->banner(), 'Older than a day.' );
	}

	/**
	 * Without a third-party mail hook nothing is detected; with one it is "another plugin".
	 *
	 * @return void
	 */
	public function test_transport_detection() {
		$this->assertSame( '', Mail_Transport::detect() );
		add_filter( 'pre_wp_mail', '__return_null' );
		$this->assertSame( '', Mail_Transport::detect(), 'A WordPress function is not a transport.' );
		$this->break_mail();
		$this->assertSame( 'another plugin', Mail_Transport::detect() );
	}

	/**
	 * The test mail goes to the current user, is logged as "test" and reports acceptance only.
	 *
	 * @return void
	 */
	public function test_test_email() {
		$admin    = $this->be_admin();
		$_REQUEST = [ '_wpnonce' => wp_create_nonce( Mail_Test::ACTION ) ];
		try {
			Mail_Test::handle();
			$this->fail( 'Redirects.' );
		} catch ( FW_Test_Redirect $e ) {
			$this->assertStringContainsString( 'formwright_test=sent', $e->location );
		}

		$this->assertSame( get_userdata( $admin )->user_email, tests_retrieve_phpmailer_instance()->mock_sent[0]['to'][0][0] );
		$context = $this->mail_rows()[0]['context'];
		$this->assertSame( 'test', $context['kind'] );
		$this->assertSame( $admin, $context['user'] );

		$this->be_role( 'editor' );
		$_REQUEST = [ '_wpnonce' => wp_create_nonce( Mail_Test::ACTION ) ];
		try {
			Mail_Test::handle();
			$this->fail( 'Refused.' );
		} catch ( FW_Test_Die $e ) {
			$this->assertSame( 1, $this->sent_count() );
		}
	}
}
