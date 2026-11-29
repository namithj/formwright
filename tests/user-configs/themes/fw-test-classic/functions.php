<?php
/**
 * Fixture classic theme: registers the one sidebar the configs place widgets in.
 *
 * @package Formwright
 */

/**
 * Register the sidebar "fw-sidebar".
 *
 * @return void
 */
function fw_test_classic_register_sidebar() {
	register_sidebar(
		[
			'id'            => 'fw-sidebar',
			'name'          => 'FW Sidebar',
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		]
	);
}
add_action( 'widgets_init', 'fw_test_classic_register_sidebar' );
