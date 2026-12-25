<?php
/**
 * The All forms list table.
 *
 * @package Formwright
 */

namespace Formwright;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Forms_List_Table
 *
 * Views by status, search by title, a location filter, sortable title, entries and last entry. The data is
 * Forms_Data's. Loaded on the All forms screen only, after wp-admin/includes/class-wp-list-table.php.
 */
class Forms_List_Table extends \WP_List_Table {

	/**
	 * Current view (a key of Forms_Data::VIEWS).
	 *
	 * @var string
	 */
	private $view = 'all';

	/**
	 * Location filter (one of Forms_Data::TYPES, or '').
	 *
	 * @var string
	 */
	private $type = '';

	/**
	 * Search words.
	 *
	 * @var string
	 */
	private $search = '';

	/**
	 * Sorted column (a key of Forms_Data::ORDER_BY) or ''.
	 *
	 * @var string
	 */
	private $orderby = '';

	/**
	 * Sort direction.
	 *
	 * @var string
	 */
	private $order = 'asc';

	/**
	 * Set up the table.
	 */
	public function __construct() {
		parent::__construct(
			[
				'singular' => 'form',
				'plural'   => 'forms',
				'ajax'     => false,
			]
		);
	}

	/**
	 * Read the request and one page of forms.
	 *
	 * @return void
	 */
	public function prepare_items() {
		$this->read_request();

		$per_page = max( 1, min( 100, (int) $this->get_items_per_page( Forms_Screen::PER_PAGE_OPTION, Forms_Screen::PER_PAGE_DEFAULT ) ) );
		$args     = [
			'view'     => $this->view,
			'type'     => $this->type,
			'search'   => $this->search,
			'orderby'  => $this->orderby,
			'order'    => $this->order,
			'page'     => $this->get_pagenum(),
			'per_page' => $per_page,
		];
		$page     = Forms_Data::query( $args );

		// A page past the end: show the last one.
		if ( $page['total'] > 0 && ! $page['rows'] ) {
			$args['page']      = (int) ceil( $page['total'] / $per_page );
			$page              = Forms_Data::query( $args );
			$_REQUEST['paged'] = $args['page'];
		}

		$this->items = Forms_Data::describe( $page['rows'] );
		$this->set_pagination_args(
			[
				'total_items' => $page['total'],
				'per_page'    => $per_page,
			]
		);
	}

	/**
	 * Read the view, filter, search and order from the query string (each validated).
	 *
	 * @return void
	 */
	private function read_request() {
		$values = [];
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Filters and sorting of a read-only list.
		foreach ( [ 'status', 'location', 's', 'orderby', 'order' ] as $name ) {
			$values[ $name ] = isset( $_GET[ $name ] ) && is_string( $_GET[ $name ] ) ? trim( wp_check_invalid_utf8( wp_unslash( $_GET[ $name ] ) ) ) : '';
		}
		// phpcs:enable

		$this->view    = isset( Forms_Data::VIEWS[ $values['status'] ] ) ? $values['status'] : 'all';
		$this->type    = in_array( $values['location'], Forms_Data::TYPES, true ) ? $values['location'] : '';
		$this->search  = mb_substr( $values['s'], 0, 500, 'UTF-8' );
		$this->orderby = isset( Forms_Data::ORDER_BY[ $values['orderby'] ] ) ? $values['orderby'] : '';
		$this->order   = 'desc' === strtolower( $values['order'] ) ? 'desc' : 'asc';
	}

	/**
	 * Hidden fields the filter form keeps: the view and the sort.
	 *
	 * @return array<string, string>
	 */
	public function kept_arguments() {
		$kept = [];
		if ( 'all' !== $this->view ) {
			$kept['status'] = $this->view;
		}
		if ( '' !== $this->orderby ) {
			$kept['orderby'] = $this->orderby;
			$kept['order']   = $this->order;
		}
		return $kept;
	}

	/**
	 * The columns.
	 *
	 * @return array<string, string>
	 */
	public function get_columns() {
		return [
			'title'      => esc_html__( 'Title', 'formwright' ),
			'locations'  => esc_html__( 'Shown in', 'formwright' ),
			'shortcode'  => esc_html__( 'Shortcode', 'formwright' ),
			'owner'      => esc_html__( 'Owner', 'formwright' ),
			'recipients' => esc_html__( 'Recipients', 'formwright' ),
			'entries'    => esc_html__( 'Entries', 'formwright' ),
			'last_entry' => esc_html__( 'Last entry', 'formwright' ),
			'status'     => esc_html__( 'Status', 'formwright' ),
		];
	}

	/**
	 * Sortable columns.
	 *
	 * @return array<string, array<int, mixed>>
	 */
	protected function get_sortable_columns() {
		return [
			'title'      => [ 'title', false, '', '', 'asc' ],
			'entries'    => [ 'entries', true ],
			'last_entry' => [ 'last_entry', true ],
		];
	}

	/**
	 * The column that carries the row actions.
	 *
	 * @return string
	 */
	protected function get_default_primary_column_name() {
		return 'title';
	}

	/**
	 * Views with counts.
	 *
	 * @return array<string, string>
	 */
	protected function get_views() {
		$counts = Forms_Data::view_counts();
		$labels = [
			'all'      => __( 'All', 'formwright' ),
			'live'     => __( 'Live', 'formwright' ),
			'not_live' => __( 'Not live', 'formwright' ),
			'deleted'  => __( 'Deleted', 'formwright' ),
		];
		$views  = [];
		foreach ( $labels as $slug => $label ) {
			$url            = Forms_Screen::url( [ 'status' => 'all' === $slug ? '' : $slug ] );
			$current        = $slug === $this->view ? ' class="current" aria-current="page"' : '';
			$views[ $slug ] = '<a href="' . esc_url( $url ) . '"' . $current . '>' . esc_html( $label ) . ' <span class="count">(' . esc_html( number_format_i18n( $counts[ $slug ] ) ) . ')</span></a>';
		}
		return $views;
	}

	/**
	 * The location filter.
	 *
	 * @param string $which "top" or "bottom".
	 * @return void
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}
		$types = [
			'post'          => __( 'Posts and pages', 'formwright' ),
			'template'      => __( 'Templates', 'formwright' ),
			'template_part' => __( 'Template parts', 'formwright' ),
			'pattern'       => __( 'Patterns', 'formwright' ),
			'widget'        => __( 'Widgets', 'formwright' ),
		];
		?>
		<div class="alignleft actions">
			<label for="formwright-filter-location" class="screen-reader-text"><?php esc_html_e( 'Filter by location type', 'formwright' ); ?></label>
			<select name="location" id="formwright-filter-location">
				<option value=""><?php esc_html_e( 'All locations', 'formwright' ); ?></option>
				<?php foreach ( $types as $type => $label ) : ?>
					<option value="<?php echo esc_attr( $type ); ?>"<?php selected( $this->type, $type ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php submit_button( __( 'Filter', 'formwright' ), '', 'filter_action', false, [ 'id' => 'formwright-forms-filter-submit' ] ); ?>
		</div>
		<?php
	}

	/**
	 * The message of an empty table.
	 *
	 * @return void
	 */
	public function no_items() {
		if ( 'all' !== $this->view || '' !== $this->type || '' !== $this->search ) {
			esc_html_e( 'No forms found.', 'formwright' );
			return;
		}
		esc_html_e( 'No forms yet.', 'formwright' );
		if ( current_user_can( 'edit_posts' ) ) {
			echo ' <a href="' . esc_url( admin_url( 'post-new.php?post_type=' . Form_Library::POST_TYPE ) ) . '">' . esc_html__( 'Create your first form', 'formwright' ) . '</a>';
		}
	}

	/**
	 * Title, linked to the editor of its owner (else to its entries).
	 *
	 * @param array<string, mixed> $item Forms_Data::describe() item.
	 * @return string
	 */
	protected function column_title( $item ) {
		$edit = (string) ( $item['owner']['edit_url'] ?? '' );
		$url  = '' !== $edit ? $edit : Entries_Screen::list_url( [ 'form' => $item['form_id'] ] );
		return '<strong><a class="row-title" href="' . esc_url( $url ) . '">' . esc_html( self::text( $item['title'] ) ) . '</a></strong>';
	}

	/**
	 * Where the form shows.
	 *
	 * @param array<string, mixed> $item Item.
	 * @return string
	 */
	protected function column_locations( $item ) {
		if ( ! $item['locations'] ) {
			return esc_html__( 'Nowhere', 'formwright' );
		}
		return implode( '<br>', array_map( [ self::class, 'location_html' ], $item['locations'] ) );
	}

	/**
	 * The shortcode of a library form, ready to copy.
	 *
	 * @param array<string, mixed> $item Item.
	 * @return string
	 */
	protected function column_shortcode( $item ) {
		if ( '' === $item['shortcode'] ) {
			return '&#8212;';
		}
		return '<input type="text" class="widefat code" readonly aria-label="' . esc_attr__( 'Form shortcode', 'formwright' ) . '" value="' . esc_attr( $item['shortcode'] ) . '">';
	}

	/**
	 * The source the form belongs to.
	 *
	 * @param array<string, mixed> $item Item.
	 * @return string
	 */
	protected function column_owner( $item ) {
		return null === $item['owner'] ? '&#8212;' : self::location_html( $item['owner'] );
	}

	/**
	 * Recipients, with a badge on addresses outside the site's domain.
	 *
	 * @param array<string, mixed> $item Item.
	 * @return string
	 */
	protected function column_recipients( $item ) {
		if ( ! $item['recipients_known'] ) {
			return esc_html__( 'Unknown', 'formwright' );
		}
		if ( ! $item['recipients'] ) {
			return esc_html__( 'None', 'formwright' );
		}
		$lines = [];
		foreach ( $item['recipients'] as $recipient ) {
			$line = esc_html( $recipient['visitor'] ? __( "Visitor's address", 'formwright' ) : Entry_Presenter::visible_text( $recipient['address'] ) );
			if ( $recipient['external'] ) {
				$line .= ' <span class="formwright-external"><span class="dashicons dashicons-warning" aria-hidden="true"></span>' . esc_html__( 'Outside your domain', 'formwright' ) . '</span>';
			}
			$lines[] = $line;
		}
		return implode( '<br>', $lines );
	}

	/**
	 * Entry count, linked to the entries.
	 *
	 * @param array<string, mixed> $item Item.
	 * @return string
	 */
	protected function column_entries( $item ) {
		return '<a href="' . esc_url( Entries_Screen::list_url( [ 'form' => $item['form_id'] ] ) ) . '">' . esc_html( number_format_i18n( $item['entries'] ) ) . '</a>';
	}

	/**
	 * Date of the newest entry.
	 *
	 * @param array<string, mixed> $item Item.
	 * @return string
	 */
	protected function column_last_entry( $item ) {
		if ( '' === $item['last_entry'] ) {
			return '&#8212;';
		}
		return '<time datetime="' . esc_attr( Entry_Presenter::iso( $item['last_entry'] ) ) . '">' . esc_html( Entry_Presenter::display( $item['last_entry'] ) ) . '</time>';
	}

	/**
	 * Status label.
	 *
	 * @param array<string, mixed> $item Item.
	 * @return string
	 */
	protected function column_status( $item ) {
		$labels = [
			Form_Index::STATUS_LIVE     => __( 'Live', 'formwright' ),
			Form_Index::STATUS_NOT_LIVE => __( 'Not live', 'formwright' ),
			Form_Index::STATUS_DELETED  => __( 'Deleted', 'formwright' ),
		];
		return esc_html( $labels[ $item['status'] ] ?? $item['status'] );
	}

	/**
	 * Row actions: Edit and View entries.
	 *
	 * @param array<string, mixed> $item        Item.
	 * @param string               $column_name Column.
	 * @param string               $primary     Primary column.
	 * @return string
	 */
	protected function handle_row_actions( $item, $column_name, $primary ) {
		if ( $primary !== $column_name ) {
			return '';
		}
		$actions = [];
		if ( '' !== (string) ( $item['owner']['edit_url'] ?? '' ) ) {
			$actions['edit'] = '<a href="' . esc_url( $item['owner']['edit_url'] ) . '">' . esc_html__( 'Edit', 'formwright' ) . '</a>';
		}
		$actions['entries'] = '<a href="' . esc_url( Entries_Screen::list_url( [ 'form' => $item['form_id'] ] ) ) . '">' . esc_html__( 'View entries', 'formwright' ) . '</a>';
		return $this->row_actions( $actions );
	}

	/**
	 * One location: its title, linked when it may be edited, and its kind.
	 *
	 * @param array<string, mixed> $location Forms_Data location.
	 * @return string
	 */
	private static function location_html( array $location ) {
		$html = esc_html( self::text( $location['title'] ) );
		if ( '' !== $location['edit_url'] ) {
			$html = '<a href="' . esc_url( $location['edit_url'] ) . '">' . $html . '</a>';
		}
		return '' !== $location['label'] ? $html . ' <span class="description">(' . esc_html( $location['label'] ) . ')</span>' : $html;
	}

	/**
	 * A title for display.
	 *
	 * @param string $title Title, possibly empty.
	 * @return string Unescaped.
	 */
	private static function text( $title ) {
		return '' !== $title ? Entry_Presenter::visible_text( $title ) : __( '(no title)', 'formwright' );
	}
}
