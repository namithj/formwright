<?php
/**
 * The All forms screen.
 *
 * @package Formwright
 */

namespace Formwright;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Forms_Screen
 *
 * admin.php?page=formwright-forms: every form of the form index in a WP_List_Table. Read only; forms are edited
 * in the block editor. The library's core list stays for bulk actions.
 */
class Forms_Screen {

	/**
	 * Menu slug.
	 */
	const SLUG = 'formwright-forms';

	/**
	 * Screen Options user option and its default.
	 */
	const PER_PAGE_OPTION  = 'formwright_forms_per_page';
	const PER_PAGE_DEFAULT = 20;

	/**
	 * The table, built on load-{hook} so that its columns are known to Screen Options.
	 *
	 * @var Forms_List_Table|null
	 */
	private static $table = null;

	/**
	 * Hook what has to exist before the screen loads.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'set_screen_option_' . self::PER_PAGE_OPTION, [ self::class, 'save_per_page' ], 10, 3 );
	}

	/**
	 * Accept the Screen Options page size.
	 *
	 * @param mixed  $status Current value.
	 * @param string $option Option name.
	 * @param mixed  $value  Submitted value.
	 * @return int
	 */
	public static function save_per_page( $status, $option, $value ) {
		unset( $status, $option );
		return max( 1, min( 100, (int) $value ) );
	}

	/**
	 * URL of the list.
	 *
	 * @param array<string, string|int> $args Query arguments; empty values are left out.
	 * @return string
	 */
	public static function url( array $args = [] ) {
		return add_query_arg( array_map( 'rawurlencode', array_map( 'strval', array_filter( $args ) ) ), admin_url( 'admin.php?page=' . self::SLUG ) );
	}

	/**
	 * Prepare the table.
	 *
	 * @return void
	 */
	public static function load() {
		require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
		add_screen_option(
			'per_page',
			[
				'default' => self::PER_PAGE_DEFAULT,
				'option'  => self::PER_PAGE_OPTION,
			]
		);
		self::$table = new Forms_List_Table();
	}

	/**
	 * Print the screen.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! Access::can( 'formwright_view_entries' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'formwright' ), '', [ 'response' => 403 ] );
		}
		if ( null === self::$table ) {
			self::load();
		}
		$table = self::$table;
		$table->prepare_items();
		$library = 'post_type=' . Form_Library::POST_TYPE;
		?>
		<div class="wrap formwright-forms">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'All forms', 'formwright' ); ?></h1>
			<?php if ( current_user_can( 'edit_posts' ) ) : ?>
				<a href="<?php echo esc_url( admin_url( 'post-new.php?' . $library ) ); ?>" class="page-title-action"><?php esc_html_e( 'Add form', 'formwright' ); ?></a>
			<?php endif; ?>
			<hr class="wp-header-end">
			<?php $table->views(); ?>
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>">
				<?php
				foreach ( $table->kept_arguments() as $name => $value ) {
					echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
				}
				$table->search_box( __( 'Search forms', 'formwright' ), 'formwright-forms-search' );
				$table->display();
				?>
			</form>
			<?php if ( current_user_can( 'edit_posts' ) ) : ?>
				<p><a href="<?php echo esc_url( admin_url( 'edit.php?' . $library ) ); ?>"><?php esc_html_e( 'Manage library forms (trash, restore)', 'formwright' ); ?></a></p>
			<?php endif; ?>
		</div>
		<?php
	}
}
