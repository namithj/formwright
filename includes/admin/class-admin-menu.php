<?php
/**
 * The Forms menu and the Entries screen.
 *
 * @package Formwright
 */

namespace Formwright;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Admin_Menu
 *
 * Top-level "Forms" with All forms (Forms_Screen) and Entries, a PHP screen (Entries_Screen: a WP_List_Table and a single-entry screen).
 * The Settings submenu is registered by Settings_Page (cassette-cmf) after this menu. Nothing is shown outside these screens: no redirect on activation, no wizard, no notice. The screen IDs
 * contain "formwright", which is how other code recognises a Formwright screen.
 */
class Admin_Menu {

	/**
	 * Menu slug of the Entries screen (also the top-level slug).
	 */
	const SLUG_ENTRIES = 'formwright';

	/**
	 * Hook suffixes of the screens, set while the menu is added.
	 *
	 * @var array<string, string>
	 */
	private static $screens = [];

	/**
	 * Hook the menu and the assets.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', [ self::class, 'add_menu' ] );
		add_action( 'admin_enqueue_scripts', [ self::class, 'enqueue' ] );
		add_filter( 'parent_file', [ self::class, 'library_parent' ] );
		add_filter( 'screen_options_show_screen', [ self::class, 'hide_settings_screen_options' ], 10, 2 );
		add_filter( 'submenu_file', [ self::class, 'library_submenu' ] );
		Entries_Screen::init();
		Forms_Screen::init();
	}

	/**
	 * Hide "Screen Options" on the Settings screen: the cassette-cmf metabox registration adds it, and it has nothing to set there.
	 *
	 * @param bool       $show   Whether to show the Screen Options tab.
	 * @param \WP_Screen $screen Current screen.
	 * @return bool
	 */
	public static function hide_settings_screen_options( $show, $screen ) {
		if ( $screen instanceof \WP_Screen && get_plugin_page_hookname( Settings_Page::MENU_SLUG, Settings_Page::PARENT_SLUG ) === $screen->id ) {
			return false;
		}
		return $show;
	}

	/**
	 * Add the menu.
	 *
	 * @return void
	 */
	public static function add_menu() {
		self::$screens = [];

		$entries = add_menu_page(
			__( 'Entries', 'formwright' ),
			__( 'Forms', 'formwright' ),
			current_user_can( 'edit_posts' ) ? 'edit_posts' : 'formwright_view_entries',
			self::SLUG_ENTRIES,
			[ Entries_Screen::class, 'render' ],
			'dashicons-feedback',
			30
		);
		if ( $entries ) {
			self::$screens['entries'] = $entries;
			add_action( 'load-' . $entries, [ Entries_Screen::class, 'load' ] );
		}

		$library = 'edit.php?post_type=' . Form_Library::POST_TYPE;
		if ( current_user_can( 'formwright_view_entries' ) ) {
			$forms = add_submenu_page( self::SLUG_ENTRIES, __( 'All forms', 'formwright' ), __( 'All forms', 'formwright' ), 'formwright_view_entries', Forms_Screen::SLUG, [ Forms_Screen::class, 'render' ] );
			if ( $forms ) {
				self::$screens['forms'] = $forms;
				add_action( 'load-' . $forms, [ Forms_Screen::class, 'load' ] );
			}
		} else {
			add_submenu_page( self::SLUG_ENTRIES, __( 'All forms', 'formwright' ), __( 'All forms', 'formwright' ), 'edit_posts', $library );
		}
		add_submenu_page( self::SLUG_ENTRIES, __( 'Add form', 'formwright' ), __( 'Add form', 'formwright' ), 'edit_posts', 'post-new.php?post_type=' . Form_Library::POST_TYPE );
		remove_submenu_page( self::SLUG_ENTRIES, self::SLUG_ENTRIES );
		add_submenu_page( self::SLUG_ENTRIES, __( 'Entries', 'formwright' ), __( 'Entries', 'formwright' ), 'formwright_view_entries', self::SLUG_ENTRIES, [ Entries_Screen::class, 'render' ] );
	}

	/**
	 * Highlight Forms on the library's core screens.
	 *
	 * @param string $parent Menu parent.
	 * @return string
	 */
	public static function library_parent( $parent ) {
		$screen = get_current_screen();
		return $screen && Form_Library::POST_TYPE === $screen->post_type ? self::SLUG_ENTRIES : $parent;
	}

	/**
	 * Highlight All forms on the library's core list.
	 *
	 * @param string|null $submenu_file Current submenu.
	 * @return string|null
	 */
	public static function library_submenu( $submenu_file ) {
		$screen = get_current_screen();
		if ( $screen && 'edit' === $screen->base && Form_Library::POST_TYPE === $screen->post_type && current_user_can( 'formwright_view_entries' ) ) {
			return Forms_Screen::SLUG;
		}
		return $submenu_file;
	}

	/**
	 * Load the stylesheet of the All forms and Entries screens.
	 *
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public static function enqueue( $hook_suffix ) {
		if ( in_array( $hook_suffix, [ self::$screens['entries'] ?? null, self::$screens['forms'] ?? null ], true ) ) {
			Entries_Screen::enqueue();
		}
		if ( get_plugin_page_hookname( Settings_Page::MENU_SLUG, Settings_Page::PARENT_SLUG ) === $hook_suffix ) {
			$path = plugin_dir_path( FORMWRIGHT_FILE ) . 'includes/admin/settings.css';
			wp_enqueue_style( 'formwright-admin-settings', plugins_url( 'includes/admin/settings.css', FORMWRIGHT_FILE ), [], is_readable( $path ) ? (string) filemtime( $path ) : FORMWRIGHT_VERSION );
		}
	}
}
