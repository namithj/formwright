<?php
/**
 * The mail log list table.
 *
 * @package Formwright
 */

namespace Formwright;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Mail_Log_List_Table
 *
 * The mail rows of the log, newest first, with a result and a form filter (Mail_Log). Every value is printed as
 * text after Entry_Presenter::visible_text(). Loaded on the mail log screen only, after
 * wp-admin/includes/class-wp-list-table.php.
 */
class Mail_Log_List_Table extends \WP_List_Table {

	/**
	 * Rows per page.
	 */
	const PER_PAGE = 20;

	/**
	 * Result filter.
	 *
	 * @var string
	 */
	private $result = '';

	/**
	 * Form filter.
	 *
	 * @var string
	 */
	private $form = '';

	/**
	 * Titles of the forms that have rows.
	 *
	 * @var array<string, string>
	 */
	private $titles = [];

	/**
	 * Set up the table.
	 */
	public function __construct() {
		parent::__construct(
			[
				'singular' => 'email',
				'plural'   => 'emails',
				'ajax'     => false,
			]
		);
	}

	/**
	 * Read the request and one page of rows.
	 *
	 * @return void
	 */
	public function prepare_items() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Filters of a read-only list.
		$result = isset( $_GET['result'] ) && is_string( $_GET['result'] ) ? sanitize_key( wp_unslash( $_GET['result'] ) ) : '';
		$form   = isset( $_GET['form'] ) && is_string( $_GET['form'] ) ? sanitize_text_field( wp_unslash( $_GET['form'] ) ) : '';
		// phpcs:enable
		$this->result = in_array( $result, Mail_Log::RESULTS, true ) ? $result : '';
		$this->form   = Uuid::is_valid( $form ) ? $form : '';

		$this->titles = Entry_Presenter::form_titles( Mail_Log::form_ids() );
		$page         = Mail_Log::query( $this->result, $this->form, $this->get_pagenum(), self::PER_PAGE );

		$this->items           = $page['rows'];
		$this->_column_headers = [ $this->get_columns(), [], [], 'date' ];
		$this->set_pagination_args(
			[
				'total_items' => $page['total'],
				'per_page'    => self::PER_PAGE,
			]
		);
	}

	/**
	 * The columns.
	 *
	 * @return array<string, string>
	 */
	public function get_columns() {
		return [
			'date'    => esc_html__( 'Date', 'formwright' ),
			'form'    => esc_html__( 'Form', 'formwright' ),
			'to'      => esc_html__( 'To', 'formwright' ),
			'subject' => esc_html__( 'Subject', 'formwright' ),
			'result'  => esc_html__( 'Result', 'formwright' ),
			'entry'   => esc_html__( 'Entry', 'formwright' ),
		];
	}

	/**
	 * The result and form filters.
	 *
	 * @param string $which top or bottom.
	 * @return void
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}
		$titles = $this->titles;
		asort( $titles, SORT_NATURAL | SORT_FLAG_CASE );
		?>
		<div class="alignleft actions">
			<label for="formwright-log-result" class="screen-reader-text"><?php esc_html_e( 'Filter by result', 'formwright' ); ?></label>
			<select name="result" id="formwright-log-result">
				<option value=""><?php esc_html_e( 'All results', 'formwright' ); ?></option>
				<?php foreach ( Mail_Log::RESULTS as $result ) : ?>
					<option value="<?php echo esc_attr( $result ); ?>"<?php selected( $this->result, $result ); ?>><?php echo esc_html( self::result_label( $result ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<label for="formwright-log-form" class="screen-reader-text"><?php esc_html_e( 'Filter by form', 'formwright' ); ?></label>
			<select name="form" id="formwright-log-form">
				<option value=""><?php esc_html_e( 'All forms', 'formwright' ); ?></option>
				<?php foreach ( $titles as $form_id => $title ) : ?>
					<option value="<?php echo esc_attr( $form_id ); ?>"<?php selected( $this->form, $form_id ); ?>><?php echo esc_html( self::form_label( $title ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php submit_button( __( 'Filter', 'formwright' ), '', 'filter_action', false ); ?>
		</div>
		<?php
	}

	/**
	 * A result, in words.
	 *
	 * @param string $result One of Mail_Log::RESULTS.
	 * @return string
	 */
	private static function result_label( $result ) {
		$labels = [
			'accepted' => __( 'Accepted by WordPress mail', 'formwright' ),
			'failed'   => __( 'Failed', 'formwright' ),
			'skipped'  => __( 'Skipped or dropped', 'formwright' ),
		];
		return $labels[ $result ] ?? $result;
	}

	/**
	 * A form title as text.
	 *
	 * @param string $title Stored title.
	 * @return string
	 */
	private static function form_label( $title ) {
		return '' !== $title ? Entry_Presenter::visible_text( $title ) : __( '(no title)', 'formwright' );
	}

	/**
	 * The date.
	 *
	 * @param array<string, mixed> $item Row.
	 * @return string
	 */
	protected function column_date( $item ) {
		return esc_html( Entry_Presenter::display( $item['created_gmt'] ) );
	}

	/**
	 * The form.
	 *
	 * @param array<string, mixed> $item Row.
	 * @return string
	 */
	protected function column_form( $item ) {
		if ( 'test' === ( $item['context']['kind'] ?? '' ) ) {
			return esc_html__( 'Test email', 'formwright' );
		}
		if ( '' === $item['form_id'] ) {
			return '&mdash;';
		}
		return esc_html( self::form_label( $this->titles[ $item['form_id'] ] ?? '' ) );
	}

	/**
	 * The recipients.
	 *
	 * @param array<string, mixed> $item Row.
	 * @return string
	 */
	protected function column_to( $item ) {
		$to = implode( ', ', array_filter( (array) ( $item['context']['to'] ?? [] ), 'is_string' ) );
		return '' !== $to ? esc_html( Entry_Presenter::visible_text( $to ) ) : '&mdash;';
	}

	/**
	 * The subject.
	 *
	 * @param array<string, mixed> $item Row.
	 * @return string
	 */
	protected function column_subject( $item ) {
		$subject = $item['context']['subject'] ?? '';
		return is_string( $subject ) && '' !== $subject ? esc_html( Entry_Presenter::visible_text( $subject ) ) : '&mdash;';
	}

	/**
	 * The result, with the error or the reason.
	 *
	 * @param array<string, mixed> $item Row.
	 * @return string
	 */
	protected function column_result( $item ) {
		$result = Mail_Log::result( $item['level'], $item['context'] );
		$html   = '<strong>' . esc_html( self::result_label( $result ) ) . '</strong>';
		if ( 'resend' === ( $item['context']['kind'] ?? '' ) ) {
			$user  = get_userdata( (int) ( $item['context']['user'] ?? 0 ) );
			$html .= '<br>' . ( $user
				/* translators: %s: user name. */
				? esc_html( sprintf( __( 'Resent by %s', 'formwright' ), Entry_Presenter::visible_text( $user->display_name ) ) )
				: esc_html__( 'Resent', 'formwright' ) );
		}
		if ( 'accepted' !== $result ) {
			$error = $item['context']['error'] ?? '';
			$html .= '<br>' . esc_html( Entry_Presenter::visible_text( is_string( $error ) && '' !== $error ? $error : $item['message'] ) );
		}
		return $html;
	}

	/**
	 * A link to the entry.
	 *
	 * @param array<string, mixed> $item Row.
	 * @return string
	 */
	protected function column_entry( $item ) {
		$id = (int) ( $item['context']['entry'] ?? 0 );
		/* translators: %d: entry number. */
		return $id > 0 ? '<a href="' . esc_url( Entries_Screen::view_url( $id ) ) . '">' . esc_html( sprintf( __( 'Entry #%d', 'formwright' ), $id ) ) . '</a>' : '&mdash;';
	}

	/**
	 * The message of an empty table.
	 *
	 * @return void
	 */
	public function no_items() {
		esc_html_e( 'No emails in the log.', 'formwright' );
	}
}
