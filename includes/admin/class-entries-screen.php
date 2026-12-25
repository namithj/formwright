<?php
/**
 * The Entries screen: the list table, the single-entry screen and the actions on an entry.
 *
 * @package Formwright
 */

namespace Formwright;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Entries_Screen
 *
 * Forms → Entries is a standard WordPress list table (Entries_List_Table) and, behind a link, one screen per entry
 * (admin.php?page=formwright&action=view&entry=ID) laid out like an edit screen. The controller is hooked to
 * "load-{hook}" so an action runs before any output: every action is a GET link with a nonce of its own
 * (formwright-{action}-entry_{id}), asks Access::can() for the capability it needs, changes the entry through
 * Entries_Repository and redirects back with a "message" query argument that becomes a dismissible notice.
 * Trash and spam notices carry an Undo link. The single-entry screen lists the entry's emails (with Resend) and notes;
 * those two forms post to admin-post.php (Mail_Resend, Entry_Notes). "&view=mail-log" shows the mail log.
 *
 * Visitor values reach the page only through escaping (esc_html, esc_url, esc_attr) after Entry_Presenter::visible_text().
 * Opening a new entry marks it as read when the user may edit entries: the same as most form plugins do, so the unread
 * count means "not opened yet". An action's redirect (message in the URL) never marks anything read.
 */
class Entries_Screen {

	/**
	 * The page (menu slug).
	 */
	const PAGE = 'formwright';

	/**
	 * The user option behind "Number of items per page".
	 */
	const PER_PAGE_OPTION = 'formwright_entries_per_page';

	/**
	 * Entries per page unless the user chose otherwise.
	 */
	const PER_PAGE_DEFAULT = 20;

	/**
	 * Most entries per page (the repository's own limit).
	 */
	const PER_PAGE_MAX = 100;

	/**
	 * The actions on an entry: the capability each needs.
	 */
	const ACTIONS = [
		'read'    => 'formwright_edit_entries',
		'unread'  => 'formwright_edit_entries',
		'star'    => 'formwright_edit_entries',
		'unstar'  => 'formwright_edit_entries',
		'spam'    => 'formwright_edit_entries',
		'unspam'  => 'formwright_edit_entries',
		'trash'   => 'formwright_edit_entries',
		'untrash' => 'formwright_edit_entries',
		'delete'  => 'formwright_delete_entries',
	];

	/**
	 * The list table of this request, built on load so Screen Options can list its columns.
	 *
	 * @var Entries_List_Table|null
	 */
	private static $table = null;

	/**
	 * The entry of the single-entry screen, as Entries_Repository::get() returns it.
	 *
	 * @var array<string, mixed>|null
	 */
	private static $entry = null;

	/**
	 * The mail log table, when the request asks for the mail log.
	 *
	 * @var Mail_Log_List_Table|null
	 */
	private static $log_table = null;

	/**
	 * Hook what does not depend on the screen being shown.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'set_screen_option_' . self::PER_PAGE_OPTION, [ self::class, 'save_per_page' ], 10, 3 );
		add_filter( 'removable_query_args', [ self::class, 'removable_query_args' ] );
	}

	/**
	 * Validate the "Number of items per page" screen option.
	 *
	 * @param mixed  $keep   The value to keep (false: nothing).
	 * @param string $option Option name.
	 * @param mixed  $value  Submitted value.
	 * @return int
	 */
	public static function save_per_page( $keep, $option, $value ) {
		unset( $keep, $option );
		return max( 1, min( self::PER_PAGE_MAX, (int) $value ) );
	}

	/**
	 * Query arguments WordPress may strip from the address bar after a notice.
	 *
	 * @param string[] $args Argument names.
	 * @return string[]
	 */
	public static function removable_query_args( $args ) {
		$args   = is_array( $args ) ? $args : [];
		$args[] = 'fw_undo';
		$args[] = 'fw_to';
		$args[] = 'fw_bulk';
		return $args;
	}

	/**
	 * The "load-{hook}" callback: run an action, or prepare the list or the entry screen.
	 *
	 * @return void
	 */
	public static function load() {
		self::$table     = null;
		self::$entry     = null;
		self::$log_table = null;

		if ( ! Access::can( 'formwright_view_entries' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to view entries.', 'formwright' ), '', [ 'response' => 403 ] );
		}
		if ( isset( $_GET['view'] ) && 'mail-log' === $_GET['view'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing.
			self::load_mail_log();
			return;
		}

		self::run_bulk();

		$action = self::request_action();

		if ( isset( self::ACTIONS[ $action ] ) ) {
			self::run_action( $action );
			return;
		}

		if ( 'view' === $action ) {
			self::load_view();
			return;
		}

		self::load_list();
	}

	/**
	 * The page callback.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! Access::can( 'formwright_view_entries' ) ) {
			return;
		}
		if ( null !== self::$log_table ) {
			self::render_mail_log( self::$log_table );
			return;
		}
		if ( null !== self::$entry ) {
			self::render_view( self::$entry );
			return;
		}
		self::render_list();
	}

	/**
	 * Styles of the screen.
	 *
	 * @return void
	 */
	public static function enqueue() {
		$path = plugin_dir_path( FORMWRIGHT_FILE ) . 'includes/admin/entries.css';
		wp_enqueue_style( 'formwright-admin-entries', plugins_url( 'includes/admin/entries.css', FORMWRIGHT_FILE ), [ 'dashicons' ], is_readable( $path ) ? (string) filemtime( $path ) : FORMWRIGHT_VERSION );
		wp_style_add_data( 'formwright-admin-entries', 'rtl', 'replace' );
	}

	/**
	 * URL of the list, with some query arguments (empty values are left out).
	 *
	 * @param array<string, string|int> $args Arguments.
	 * @return string
	 */
	public static function list_url( array $args = [] ) {
		$args = array_filter(
			$args,
			static function ( $value ) {
				return '' !== (string) $value;
			}
		);
		return add_query_arg( array_merge( [ 'page' => self::PAGE ], urlencode_deep( $args ) ), admin_url( 'admin.php' ) );
	}

	/**
	 * URL of the screen of one entry.
	 *
	 * @param int $id Entry ID.
	 * @return string
	 */
	public static function view_url( $id ) {
		return add_query_arg(
			[
				'page'   => self::PAGE,
				'action' => 'view',
				'entry'  => (int) $id,
			],
			admin_url( 'admin.php' )
		);
	}

	/**
	 * URL of an action on an entry, with its nonce. Not escaped: the caller uses esc_url().
	 *
	 * @param string               $action Action (a key of ACTIONS).
	 * @param int                  $id     Entry ID.
	 * @param array<string, mixed> $extra  More arguments.
	 * @return string
	 */
	public static function action_url( $action, $id, array $extra = [] ) {
		$url = add_query_arg(
			array_merge(
				[
					'page'   => self::PAGE,
					'action' => $action,
					'entry'  => (int) $id,
				],
				$extra
			),
			admin_url( 'admin.php' )
		);
		return add_query_arg( '_wpnonce', wp_create_nonce( self::nonce_action( $action, $id ) ), $url );
	}

	/**
	 * Nonce action of an action on an entry.
	 *
	 * @param string $action Action.
	 * @param int    $id     Entry ID.
	 * @return string
	 */
	private static function nonce_action( $action, $id ) {
		return 'formwright-' . $action . '-entry_' . (int) $id;
	}

	/**
	 * The actions an entry offers the current user, in order: key => label.
	 *
	 * @param string $status  Entry status (new, read, spam, trash).
	 * @param bool   $starred Whether it is starred.
	 * @param int    $entry_id Entry ID when checking a row.
	 * @return array<string, string>
	 */
	public static function available_actions( $status, $starred, $entry_id = 0 ) {
		$out  = [];
		$edit = Access::can( 'formwright_edit_entries', null, $entry_id );

		if ( $edit ) {
			if ( 'new' === $status ) {
				$out['read'] = __( 'Mark as read', 'formwright' );
			} elseif ( 'read' === $status ) {
				$out['unread'] = __( 'Mark as unread', 'formwright' );
			}
			if ( 'new' === $status || 'read' === $status ) {
				$out[ $starred ? 'unstar' : 'star' ] = $starred ? __( 'Unstar', 'formwright' ) : __( 'Star', 'formwright' );
				$out['spam']                         = __( 'Spam', 'formwright' );
			}
			if ( 'spam' === $status ) {
				$out['unspam'] = __( 'Not spam', 'formwright' );
			}
			if ( 'trash' === $status ) {
				$out['untrash'] = __( 'Restore', 'formwright' );
			} else {
				$out['trash'] = __( 'Trash', 'formwright' );
			}
		}
		if ( 'trash' === $status && Access::can( 'formwright_delete_entries', null, $entry_id ) ) {
			$out['delete'] = __( 'Delete permanently', 'formwright' );
		}
		return $out;
	}

	/**
	 * The "action" query argument.
	 *
	 * @return string
	 */
	private static function request_action() {
		return isset( $_GET['action'] ) && is_string( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing; each action checks its nonce.
	}

	/**
	 * The "entry" query argument.
	 *
	 * @return int
	 */
	private static function request_entry() {
		return isset( $_GET['entry'] ) ? absint( wp_unslash( $_GET['entry'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing; each action checks its nonce.
	}

	/**
	 * Build the list table and its Screen Options.
	 *
	 * @return void
	 */
	private static function load_list() {
		require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
		require_once __DIR__ . '/class-entries-list-table.php';

		add_screen_option(
			'per_page',
			[
				'label'   => __( 'Number of items per page:', 'formwright' ),
				'default' => self::PER_PAGE_DEFAULT,
				'option'  => self::PER_PAGE_OPTION,
			]
		);

		self::$table = new Entries_List_Table();
		self::help_tab();
		self::$table->prepare_items();
	}

	/**
	 * Build the mail log table.
	 *
	 * @return void
	 */
	private static function load_mail_log() {
		require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
		require_once __DIR__ . '/class-mail-log-list-table.php';

		self::$log_table = new Mail_Log_List_Table();
		self::$log_table->prepare_items();
	}

	/**
	 * Print the mail log screen.
	 *
	 * @param Mail_Log_List_Table $table Prepared table.
	 * @return void
	 */
	private static function render_mail_log( Mail_Log_List_Table $table ) {
		$transport = Mail_Transport::detect();
		?>
		<div class="wrap formwright-mail-log">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Mail log', 'formwright' ); ?></h1>
			<hr class="wp-header-end">
			<p class="formwright-back"><a href="<?php echo esc_url( self::list_url() ); ?>">&larr; <?php esc_html_e( 'Back to Entries', 'formwright' ); ?></a></p>
			<p><?php esc_html_e( 'Four different things: an entry listed under Entries was stored on your site. "Accepted by WordPress mail" means the message was handed over for sending. "Failed" means sending reported a transport error. Only the recipient can confirm that a message arrived.', 'formwright' ); ?></p>
			<p><?php esc_html_e( 'Log rows are deleted after 30 days.', 'formwright' ); ?></p>
			<?php if ( '' === $transport ) : ?>
				<div class="notice notice-info inline"><p><?php esc_html_e( 'Tip: this site seems to send mail with the server\'s own mail function, which many inboxes reject or file as spam. Sending through an authenticated mail server (SMTP) or a mail service is usually more reliable.', 'formwright' ); ?></p></div>
			<?php else : ?>
				<?php /* translators: %s: plugin name, or "another plugin". */ ?>
				<p><?php echo esc_html( sprintf( __( 'Mail delivery on this site is handled by %s.', 'formwright' ), $transport ) ); ?></p>
			<?php endif; ?>
			<form method="get">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE ); ?>">
				<input type="hidden" name="view" value="mail-log">
				<?php $table->display(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Load the entry of the single-entry screen, marking it read.
	 *
	 * @return void
	 */
	private static function load_view() {
		$entry = Entries_Repository::get( self::request_entry() );
		if ( null === $entry ) {
			self::not_found();
		}

		// An action's redirect carries a message: opening again after "Mark as unread" must not undo it.
		$after_action = isset( $_GET['message'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only routing.
		if ( 'new' === $entry['status'] && ! $after_action && Access::can( 'formwright_edit_entries' ) ) {
			Entries_Repository::update( $entry['id'], [ 'status' => 'read' ] );
			$entry['status'] = 'read';
		}

		self::$entry = $entry;
		self::help_tab();
		wp_add_inline_script( 'common', 'document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest(".formwright-print");if(b){e.preventDefault();window.print();}});' );
	}

	/**
	 * Stop with "no such entry".
	 *
	 * @return void
	 */
	private static function not_found() {
		wp_die(
			esc_html__( 'There is no such entry. It may have been deleted.', 'formwright' ),
			esc_html__( 'Entry not found', 'formwright' ),
			[
				'response'  => 404,
				'link_url'  => esc_url( self::list_url() ),
				'link_text' => esc_html__( 'Back to Entries', 'formwright' ),
			]
		);
	}

	/**
	 * A short help tab.
	 *
	 * @return void
	 */
	private static function help_tab() {
		$screen = get_current_screen();
		if ( ! $screen instanceof \WP_Screen ) {
			return;
		}
		$screen->add_help_tab(
			[
				'id'      => 'formwright-entries-overview',
				'title'   => __( 'Overview', 'formwright' ),
				'content' => '<p>' . esc_html__( 'Every submission of your forms is listed here, newest first. Opening an entry marks it as read. Entries moved to the Trash stay there until you delete them permanently or the retention period in the privacy settings removes them.', 'formwright' ) . '</p>',
			]
		);
	}

	/**
	 * Run an action on an entry, then redirect.
	 *
	 * @param string $action Action (a key of ACTIONS).
	 * @return void
	 */
	private static function run_action( $action ) {
		$id = self::request_entry();

		if ( ! Access::can( self::ACTIONS[ $action ], null, $id ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'formwright' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( self::nonce_action( $action, $id ) );

		$entry = Entries_Repository::get( $id );
		if ( null === $entry ) {
			self::not_found();
		}

		$previous = 'read' === $entry['status'] ? 'read' : 'new';
		$restore  = isset( $_GET['fw_to'] ) && is_string( $_GET['fw_to'] ) && 'read' === sanitize_key( wp_unslash( $_GET['fw_to'] ) ) ? 'read' : 'new';
		self::apply_action( $action, $id, $restore );
		$extra = in_array( $action, [ 'spam', 'trash' ], true ) ? [
			'fw_undo' => $id,
			'fw_to'   => $previous,
		] : [];

		$stay = isset( $_GET['from'] ) && is_string( $_GET['from'] ) && 'view' === sanitize_key( wp_unslash( $_GET['from'] ) ) && ! in_array( $action, [ 'trash', 'delete' ], true );
		if ( $stay ) {
			$target = add_query_arg( 'message', $action, self::view_url( $id ) );
		} else {
			$target = add_query_arg( array_merge( [ 'message' => $action ], $extra ), self::list_url( self::back_args() ) );
		}
		wp_safe_redirect( $target );
		exit;
	}

	/**
	 * Process one nonce-protected bulk request and redirect to the same list.
	 */
	private static function run_bulk(): void {
		if ( ! isset( $_POST['entry_ids'] ) || ! is_array( $_POST['entry_ids'] ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Action name is read before checking the bulk nonce.
		$action = isset( $_POST['action'] ) && is_string( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : '';
		if ( '-1' === $action || '' === $action ) {
			$action = isset( $_POST['action2'] ) && is_string( $_POST['action2'] ) ? sanitize_key( wp_unslash( $_POST['action2'] ) ) : '';
		}
		// phpcs:enable
		if ( ! isset( self::ACTIONS[ $action ] ) ) {
			return;
		}
		check_admin_referer( 'bulk-entries' );

		$changed = 0;
		foreach ( array_unique( array_map( 'intval', array_filter( wp_unslash( $_POST['entry_ids'] ), 'is_scalar' ) ) ) as $id ) {
			if ( ! Access::can( self::ACTIONS[ $action ], null, $id ) ) {
				continue;
			}
			$entry = Entries_Repository::get( $id );
			if ( null !== $entry && isset( self::available_actions( $entry['status'], (bool) $entry['starred'], $id )[ $action ] ) && self::apply_action( $action, $id, 'new', $entry['status'] ) ) {
				++$changed;
			}
		}

		wp_safe_redirect( self::list_url( [ 'fw_bulk' => $changed ] + self::back_args() ) );
		exit;
	}

	/**
	 * Apply a validated entry action.
	 *
	 * @param string $action Action key.
	 * @param int    $id     Entry ID.
	 * @param string      $restore Status used for undo.
	 * @param string|null $expected_status Status the bulk request selected.
	 * @return bool Whether the write succeeded.
	 */
	private static function apply_action( $action, $id, $restore = 'new', $expected_status = null ) {
		$changes = [
			'read'    => [ 'status' => 'read' ],
			'unread'  => [ 'status' => 'new' ],
			'star'    => [ 'starred' => true ],
			'unstar'  => [ 'starred' => false ],
			'spam'    => [ 'status' => 'spam' ],
			'trash'   => [ 'status' => 'trash' ],
			'unspam'  => [ 'status' => $restore ],
			'untrash' => [ 'status' => $restore ],
		];
		return 'delete' === $action ? Entries_Repository::delete( $id, $expected_status ) : Entries_Repository::update( $id, $changes[ $action ], $expected_status );
	}

	/**
	 * The list arguments (view, form, order, page) of the page the user came from.
	 *
	 * @return array<string, string>
	 */
	private static function back_args() {
		$referer = wp_get_referer();
		if ( ! $referer ) {
			return [];
		}
		parse_str( (string) wp_parse_url( $referer, PHP_URL_QUERY ), $query );
		if ( ! isset( $query['page'] ) || self::PAGE !== $query['page'] || isset( $query['action'] ) ) {
			return [];
		}
		$args = [];
		foreach ( [ 'status', 'form', 'orderby', 'order', 'paged', 's', 'm', 'from', 'to' ] as $key ) {
			if ( isset( $query[ $key ] ) && is_string( $query[ $key ] ) ) {
				$args[ $key ] = $query[ $key ];
			}
		}
		return $args;
	}

	/**
	 * The notice after an action, from the "message" query argument.
	 *
	 * @return string HTML.
	 */
	private static function notice() {
		$count = isset( $_GET['fw_bulk'] ) && is_string( $_GET['fw_bulk'] ) ? absint( $_GET['fw_bulk'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Displays a numeric result.
		if ( null !== $count ) {
			/* translators: %s: number of entries updated. */
			$text = sprintf( _n( '%s entry updated.', '%s entries updated.', $count, 'formwright' ), number_format_i18n( $count ) );
			return '<div class="notice notice-info is-dismissible"><p>' . esc_html( $text ) . '</p></div>';
		}
		$code     = isset( $_GET['message'] ) && is_string( $_GET['message'] ) ? sanitize_key( wp_unslash( $_GET['message'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Shows a fixed message; nothing is changed.
		$text     = [
			'read'        => __( 'Entry marked as read.', 'formwright' ),
			'unread'      => __( 'Entry marked as unread.', 'formwright' ),
			'star'        => __( 'Entry starred.', 'formwright' ),
			'unstar'      => __( 'Star removed.', 'formwright' ),
			'spam'        => __( 'Entry marked as spam.', 'formwright' ),
			'unspam'      => __( 'Entry marked as not spam.', 'formwright' ),
			'trash'       => __( 'Entry moved to the Trash.', 'formwright' ),
			'untrash'     => __( 'Entry restored from the Trash.', 'formwright' ),
			'delete'      => __( 'Entry deleted permanently.', 'formwright' ),

			'note_added'  => __( 'Note added.', 'formwright' ),
			'resend_sent' => __( 'WordPress accepted the email. Only the recipient can confirm that it arrived.', 'formwright' ),
		];
		$problems = [
			'note_empty'         => __( 'The note was not added: it is empty.', 'formwright' ),
			'resend_failed'      => __( 'WordPress could not send the email. The mail log has the reason.', 'formwright' ),
			'resend_held'        => __( 'The email was not sent: a limit on mail to addresses visitors typed in applies (one per address and form in 10 minutes, and daily and hourly caps). Try again later.', 'formwright' ),
			'resend_norecipient' => __( 'The email was not sent: it has no usable recipient.', 'formwright' ),
			'resend_stopped'     => __( 'The email was not sent: other code on this site stopped it.', 'formwright' ),
			'resend_blocked'     => __( 'Spam and trashed entries are never emailed.', 'formwright' ),
			'resend_noform'      => __( 'The email was not sent: the form of this entry can no longer be found where it was submitted.', 'formwright' ),
			'resend_nokey'       => __( 'The email was not sent: the form no longer has this notification, or it is switched off.', 'formwright' ),
			'resend_noentry'     => __( 'There is no such entry. It may have been deleted.', 'formwright' ),
			'resend_denied'      => __( 'Sorry, you are not allowed to do that.', 'formwright' ),
		];
		if ( isset( $problems[ $code ] ) ) {
			return '<div id="message" class="notice notice-error is-dismissible"><p>' . esc_html( $problems[ $code ] ) . '</p></div>';
		}
		if ( ! isset( $text[ $code ] ) ) {
			return '';
		}

		$undo = '';
		$id   = isset( $_GET['fw_undo'] ) ? absint( wp_unslash( $_GET['fw_undo'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The link it builds has its own nonce.
		if ( $id > 0 && in_array( $code, [ 'trash', 'spam' ], true ) && Access::can( 'formwright_edit_entries' ) ) {
			$to   = isset( $_GET['fw_to'] ) && is_string( $_GET['fw_to'] ) && 'read' === sanitize_key( wp_unslash( $_GET['fw_to'] ) ) ? 'read' : 'new'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Whitelisted.
			$undo = ' <a href="' . esc_url( self::action_url( 'trash' === $code ? 'untrash' : 'unspam', $id, [ 'fw_to' => $to ] ) ) . '">' . esc_html__( 'Undo', 'formwright' ) . '</a>';
		}

		return '<div id="message" class="notice notice-success is-dismissible"><p>' . esc_html( $text[ $code ] ) . $undo . '</p></div>';
	}

	/**
	 * Print the list screen.
	 *
	 * @return void
	 */
	private static function render_list() {
		if ( null === self::$table ) {
			return;
		}
		$table = self::$table;
		?>
		<div class="wrap formwright-entries">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'Entries', 'formwright' ); ?></h1>
			<?php if ( Access::can( 'formwright_export_entries' ) ) : ?>
				<?php
				$filters = array_filter(
					$table->query_filters(),
					static function ( $value ) {
						return '' !== $value && false !== $value;
					}
				);
				$url     = add_query_arg( urlencode_deep( $filters ) + [ '_wpnonce' => wp_create_nonce( 'wp_rest' ) ], rest_url( Rest_Public::REST_NAMESPACE . Entries_Export::ROUTE ) );
				?>
				<a class="page-title-action" href="<?php echo esc_url( add_query_arg( 'format', 'csv', $url ) ); ?>"><?php esc_html_e( 'Export CSV', 'formwright' ); ?></a>
				<a class="page-title-action" href="<?php echo esc_url( add_query_arg( 'format', 'json', $url ) ); ?>"><?php esc_html_e( 'Export JSON', 'formwright' ); ?></a>
			<?php endif; ?>
			<hr class="wp-header-end">
			<?php echo wp_kses_post( self::notice() ); ?>
			<?php $table->views(); ?>
			<form id="formwright-entries-filter" method="get">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE ); ?>">
				<?php
				foreach ( $table->kept_arguments() as $name => $value ) {
					echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
				}
				$table->filters();
				?>
			</form>
			<form method="post" action="<?php echo esc_url( self::list_url( $table->view_arguments() ) ); ?>">
				<?php $table->display(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Print the single-entry screen.
	 *
	 * @param array<string, mixed> $entry Entries_Repository::get().
	 * @return void
	 */
	private static function render_view( array $entry ) {
		$detail = Entry_Presenter::detail( $entry );
		$id     = (int) $detail['id'];
		?>
		<div class="wrap formwright-entry">
			<h1 class="wp-heading-inline">
				<?php
				/* translators: %d: entry number. */
				echo esc_html( sprintf( __( 'Entry #%d', 'formwright' ), $id ) );
				?>
			</h1>
			<hr class="wp-header-end">
			<?php echo wp_kses_post( self::notice() ); ?>
			<p class="formwright-back"><a href="<?php echo esc_url( self::list_url() ); ?>">&larr; <?php esc_html_e( 'Back to Entries', 'formwright' ); ?></a></p>

			<div id="poststuff">
				<div id="post-body" class="metabox-holder columns-2">
					<div id="post-body-content">
						<table class="widefat striped formwright-entry-fields">
							<caption class="screen-reader-text"><?php esc_html_e( 'Submitted values', 'formwright' ); ?></caption>
							<tbody>
								<?php foreach ( $detail['fields'] as $field ) : ?>
									<tr>
										<th scope="row"><?php echo esc_html( Entry_Presenter::visible_text( $field['label'] ) ); ?></th>
										<td><?php echo wp_kses_post( self::values_html( $field ) ); ?></td>
									</tr>
								<?php endforeach; ?>
								<?php if ( ! $detail['fields'] ) : ?>
									<tr><td><?php esc_html_e( 'This entry has no values.', 'formwright' ); ?></td></tr>
								<?php endif; ?>
							</tbody>
						</table>
						<?php
						self::render_mails( $detail );
						self::render_notes( $detail );
						?>
					</div>

					<div id="postbox-container-1" class="postbox-container">
						<?php self::render_box( $detail ); ?>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * The label of a notification key.
	 *
	 * @param string $key default, autoresponder or custom:{index}.
	 * @return string
	 */
	private static function key_label( $key ) {
		if ( 'default' === $key ) {
			return __( 'Default notification', 'formwright' );
		}
		if ( 'autoresponder' === $key ) {
			return __( 'Autoresponder', 'formwright' );
		}
		/* translators: %d: position of the notification in the form settings. */
		return sprintf( __( 'Notification %d', 'formwright' ), (int) substr( $key, 7 ) + 1 );
	}

	/**
	 * The emails of the entry, each with a Resend button.
	 *
	 * @param array<string, mixed> $detail Entry_Presenter::detail().
	 * @return void
	 */
	private static function render_mails( array $detail ) {
		$id         = (int) $detail['id'];
		$can_resend = ! in_array( $detail['status'], [ 'spam', 'trash' ], true ) && Access::can( 'formwright_edit_entries', null, $id );
		?>
		<div class="postbox formwright-entry-mails">
			<div class="postbox-header"><h2 class="hndle"><?php esc_html_e( 'Emails sent for this entry', 'formwright' ); ?></h2></div>
			<div class="inside">
				<?php if ( ! $detail['mails'] ) : ?>
					<p><?php esc_html_e( 'No email has been recorded for this entry.', 'formwright' ); ?></p>
				<?php else : ?>
					<?php $can_resend && self::render_resend_question( $id ); ?>
					<table class="widefat striped">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Date', 'formwright' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Email', 'formwright' ); ?></th>
								<th scope="col"><?php esc_html_e( 'To and subject', 'formwright' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Result', 'formwright' ); ?></th>
								<?php if ( $can_resend ) : ?>
									<th scope="col" class="formwright-resend"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'formwright' ); ?></span></th>
								<?php endif; ?>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $detail['mails'] as $mail ) : ?>
								<tr>
									<td><?php echo esc_html( $mail['date_display'] ); ?></td>
									<td>
										<?php echo esc_html( self::key_label( $mail['key'] ) ); ?>
										<?php if ( 'resend' === $mail['kind'] ) : ?>
											<br><?php esc_html_e( '(resent)', 'formwright' ); ?>
										<?php endif; ?>
									</td>
									<td>
										<?php if ( $mail['expired'] ) : ?>
											<?php esc_html_e( 'Log expired', 'formwright' ); ?>
										<?php else : ?>
											<?php echo esc_html( Entry_Presenter::visible_text( implode( ', ', $mail['to'] ) ) ); ?><br>
											<?php echo esc_html( Entry_Presenter::visible_text( $mail['subject'] ) ); ?>
										<?php endif; ?>
									</td>
									<td>
										<?php echo $mail['sent'] ? esc_html__( 'Accepted by WordPress mail', 'formwright' ) : esc_html__( 'Failed', 'formwright' ); ?>
										<?php if ( '' !== $mail['error'] ) : ?>
											<br><?php echo esc_html( Entry_Presenter::visible_text( $mail['error'] ) ); ?>
										<?php endif; ?>
									</td>
									<?php if ( $can_resend ) : ?>
										<td class="formwright-resend">
											<?php self::render_resend_form( $id, $mail['key'], $mail['to'], __( 'Resend', 'formwright' ) ); ?>
										</td>
									<?php endif; ?>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * A button that sends one email again.
	 *
	 * @param int      $id     Entry ID.
	 * @param string   $key    Notification key.
	 * @param string[] $shown  Recipients shown next to the button.
	 * @param string   $button Button text.
	 * @return void
	 */
	private static function render_resend_form( $id, $key, array $shown, $button ) {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( Mail_Resend::ACTION ); ?>">
			<input type="hidden" name="entry" value="<?php echo esc_attr( (string) $id ); ?>">
			<input type="hidden" name="key" value="<?php echo esc_attr( $key ); ?>">
			<input type="hidden" name="shown" value="<?php echo esc_attr( Mail_Resend::fingerprint( $shown ) ); ?>">
			<?php wp_nonce_field( Mail_Resend::nonce_action( $id, $key ), '_wpnonce', false ); ?>
			<button type="submit" class="button button-small"><?php echo esc_html( $button ); ?></button>
		</form>
		<?php
	}

	/**
	 * After Resend, when the email would go to other people than the row showed: ask first.
	 *
	 * @param int $id Entry ID.
	 * @return void
	 */
	private static function render_resend_question( $id ) {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Shows a question; the button it prints has its own nonce.
		$message = isset( $_GET['message'] ) && is_string( $_GET['message'] ) ? sanitize_key( wp_unslash( $_GET['message'] ) ) : '';
		$key     = isset( $_GET['fw_key'] ) && is_string( $_GET['fw_key'] ) ? sanitize_text_field( wp_unslash( $_GET['fw_key'] ) ) : '';
		// phpcs:enable
		$now = 'resend_confirm' === $message ? Mail_Resend::recipients( $id, $key ) : [];
		if ( ! $now ) {
			return;
		}
		?>
		<div class="notice notice-warning inline formwright-resend-question">
			<p>
				<?php
				/* translators: 1: name of the notification, 2: email addresses. */
				echo esc_html( sprintf( __( 'Nothing was sent yet. With the current form settings, "%1$s" goes to %2$s, which is not what the row shows.', 'formwright' ), self::key_label( $key ), Entry_Presenter::visible_text( implode( ', ', $now ) ) ) );
				?>
			</p>
			<?php self::render_resend_form( $id, $key, $now, __( 'Send to the new recipients', 'formwright' ) ); ?>
		</div>
		<?php
	}

	/**
	 * The notes of the entry and the form that adds one.
	 *
	 * @param array<string, mixed> $detail Entry_Presenter::detail().
	 * @return void
	 */
	private static function render_notes( array $detail ) {
		$id      = (int) $detail['id'];
		$can_add = Access::can( 'formwright_edit_entries', null, $id );
		?>
		<div class="postbox formwright-entry-notes<?php echo $detail['notes'] ? '' : ' formwright-no-notes'; ?>">
			<div class="postbox-header"><h2 class="hndle"><?php esc_html_e( 'Notes', 'formwright' ); ?></h2></div>
			<div class="inside">
				<?php foreach ( $detail['notes'] as $note ) : ?>
					<div class="formwright-note">
						<p class="formwright-note-meta">
							<strong><?php echo esc_html( '' !== $note['author'] ? Entry_Presenter::visible_text( $note['author'] ) : __( 'Deleted user', 'formwright' ) ); ?></strong>,
							<time datetime="<?php echo esc_attr( $note['date_gmt'] ); ?>"><?php echo esc_html( $note['date_display'] ); ?></time>
						</p>
						<p><?php echo wp_kses( nl2br( esc_html( Entry_Presenter::visible_text( $note['text'] ) ) ), [ 'br' => [] ] ); ?></p>
					</div>
				<?php endforeach; ?>
				<?php if ( $can_add ) : ?>
					<form method="post" class="formwright-add-note" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="<?php echo esc_attr( Entry_Notes::ACTION ); ?>">
						<input type="hidden" name="entry" value="<?php echo esc_attr( (string) $id ); ?>">
						<?php wp_nonce_field( Entry_Notes::nonce_action( $id ), '_wpnonce', false ); ?>
						<p>
							<label for="formwright-note-text"><?php esc_html_e( 'Add a note (only people who can see entries read it)', 'formwright' ); ?></label>
							<textarea id="formwright-note-text" name="note" class="large-text" rows="3" maxlength="<?php echo esc_attr( (string) Entry_Notes::MAX_LENGTH ); ?>" required></textarea>
						</p>
						<p><button type="submit" class="button"><?php esc_html_e( 'Add note', 'formwright' ); ?></button></p>
					</form>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * The "Entry" box of the single-entry screen.
	 *
	 * @param array<string, mixed> $detail Entry_Presenter::detail().
	 * @return void
	 */
	private static function render_box( array $detail ) {
		$id      = (int) $detail['id'];
		$status  = (string) $detail['status'];
		$starred = (bool) $detail['starred'];
		$labels  = [
			'new'   => __( 'Unread', 'formwright' ),
			'read'  => __( 'Read', 'formwright' ),
			'spam'  => __( 'Spam', 'formwright' ),
			'trash' => __( 'Trash', 'formwright' ),
		];
		$actions = self::available_actions( $status, $starred );
		$keys    = array_keys( $actions );
		$title   = '' !== (string) $detail['form_title'] ? Entry_Presenter::visible_text( $detail['form_title'] ) : __( '(no title)', 'formwright' );
		?>
		<div id="formwright-entry-box" class="postbox">
			<div class="postbox-header"><h2 class="hndle"><?php esc_html_e( 'Entry', 'formwright' ); ?></h2></div>
			<div class="inside">
				<div class="submitbox">
					<div id="minor-publishing">
						<div class="misc-pub-section misc-pub-post-status formwright-meta-status">
							<?php esc_html_e( 'Status:', 'formwright' ); ?>
							<strong class="formwright-entry-status"><?php echo esc_html( $labels[ $status ] ?? $status ); ?></strong>
							<?php self::inline_link( $actions, [ 'read', 'unread', 'unspam' ], $id ); ?>
						</div>
						<div class="misc-pub-section <?php echo $starred ? 'formwright-meta-starred' : 'formwright-meta-unstarred'; ?>">
							<?php esc_html_e( 'Starred:', 'formwright' ); ?>
							<strong><?php echo $starred ? esc_html__( 'Yes', 'formwright' ) : esc_html__( 'No', 'formwright' ); ?></strong>
							<?php self::inline_link( $actions, [ 'star', 'unstar' ], $id ); ?>
						</div>
						<div class="misc-pub-section misc-pub-curtime formwright-meta-date">
							<?php esc_html_e( 'Submitted:', 'formwright' ); ?>
							<strong><time datetime="<?php echo esc_attr( $detail['date_gmt'] ); ?>"><?php echo esc_html( $detail['date_display'] ); ?></time></strong>
						</div>
						<div class="misc-pub-section formwright-meta-form">
							<?php esc_html_e( 'Form:', 'formwright' ); ?>
							<strong><a href="<?php echo esc_url( self::list_url( [ 'form' => (string) $detail['form_id'] ] ) ); ?>"><?php echo esc_html( $title ); ?></a></strong>
						</div>
						<?php if ( ! empty( $detail['source'] ) ) : ?>
							<div class="misc-pub-section formwright-meta-source">
								<?php esc_html_e( 'Sent from:', 'formwright' ); ?>
								<strong>
									<?php if ( '' !== $detail['source']['link'] ) : ?>
										<a href="<?php echo esc_url( $detail['source']['link'] ); ?>"><?php echo esc_html( Entry_Presenter::visible_text( $detail['source']['title'] ) ); ?></a>
									<?php else : ?>
										<?php echo esc_html( Entry_Presenter::visible_text( $detail['source']['title'] ) ); ?>
									<?php endif; ?>
								</strong>
							</div>
						<?php endif; ?>
						<?php if ( ! empty( $detail['user'] ) ) : ?>
							<div class="misc-pub-section formwright-meta-user">
								<?php esc_html_e( 'User:', 'formwright' ); ?>
								<strong><?php echo esc_html( Entry_Presenter::visible_text( $detail['user'] ) ); ?></strong>
							</div>
						<?php endif; ?>
						<?php if ( ! empty( $detail['ip'] ) ) : ?>
							<div class="misc-pub-section formwright-meta-ip">
								<?php esc_html_e( 'IP address:', 'formwright' ); ?>
								<strong><?php echo esc_html( Entry_Presenter::visible_text( $detail['ip'] ) ); ?></strong>
							</div>
						<?php endif; ?>
						<?php if ( ! empty( $detail['user_agent'] ) ) : ?>
							<div class="misc-pub-section formwright-meta-browser formwright-user-agent">
								<?php esc_html_e( 'Browser:', 'formwright' ); ?>
								<strong><?php echo esc_html( Entry_Presenter::visible_text( $detail['user_agent'] ) ); ?></strong>
							</div>
						<?php endif; ?>
					</div>
					<div id="major-publishing-actions">
						<div id="delete-action">
							<?php
							self::inline_link( $actions, [ 'spam' ], $id );
							foreach ( array_intersect( [ 'trash', 'untrash', 'delete' ], $keys ) as $key ) {
								$class = 'untrash' === $key ? '' : 'submitdelete deletion';
								echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( self::action_url( $key, $id, [ 'from' => 'view' ] ) ) . '">' . esc_html( $actions[ $key ] ) . '</a> ';
							}
							?>
						</div>
						<div id="publishing-action">
							<button type="button" class="button formwright-print"><?php esc_html_e( 'Print', 'formwright' ); ?></button>
						</div>
						<div class="clear"></div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Print the first available action of a group as a small link.
	 *
	 * @param array<string, string> $actions Available actions.
	 * @param string[]              $group   Action keys that may stand here.
	 * @param int                   $id      Entry ID.
	 * @return void
	 */
	private static function inline_link( array $actions, array $group, $id ) {
		foreach ( $group as $key ) {
			if ( isset( $actions[ $key ] ) ) {
				echo '<a class="formwright-inline-action" href="' . esc_url( self::action_url( $key, $id, [ 'from' => 'view' ] ) ) . '">' . esc_html( $actions[ $key ] ) . '</a> ';
				return;
			}
		}
	}

	/**
	 * The values of one field as escaped HTML: text, a list of values, a link for a validated address or URL.
	 *
	 * @param array<string, mixed> $field One item of Entry_Presenter::fields().
	 * @return string
	 */
	public static function values_html( array $field ) {
		$items = [];
		foreach ( $field['values'] as $item ) {
			$text = Entry_Presenter::visible_text( $item['value'] );
			if ( '' === $text ) {
				continue;
			}
			$html = nl2br( esc_html( $text ) );
			if ( ! empty( $item['is_email'] ) ) {
				$html = '<a href="' . esc_url( 'mailto:' . $item['value'], [ 'mailto' ] ) . '">' . $html . '</a>';
			} elseif ( ! empty( $item['is_link'] ) ) {
				$html = '<a href="' . esc_url( $item['value'], [ 'http', 'https' ] ) . '" rel="noopener noreferrer" target="_blank">' . $html . '</a>';
			}
			$items[] = $html;
		}

		if ( ! $items ) {
			return '<span aria-hidden="true">&mdash;</span><span class="screen-reader-text">' . esc_html__( 'No answer', 'formwright' ) . '</span>';
		}
		if ( 1 === count( $items ) ) {
			return $items[0];
		}
		return '<ul class="formwright-values"><li>' . implode( '</li><li>', $items ) . '</li></ul>';
	}
}
