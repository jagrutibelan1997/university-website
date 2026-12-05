<?php
/**
 * University Theme functions and definitions.
 *
 * @package University_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Set up theme defaults and register support for WordPress features.
 *
 * @return void
 */
function university_theme_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
}
add_action( 'after_setup_theme', 'university_theme_setup' );

/**
 * Enqueue frontend theme stylesheets.
 *
 * @return void
 */
function university_enqueue_frontend_assets() {
	wp_enqueue_style(
		'university-theme-style',
		get_stylesheet_uri(),
		array(),
		wp_get_theme()->get( 'Version' )
	);

	$programs_css_path = get_template_directory() . '/assets/css/programs.css';
	if ( file_exists( $programs_css_path ) ) {
		wp_enqueue_style(
			'university-theme-programs',
			get_template_directory_uri() . '/assets/css/programs.css',
			array( 'university-theme-style' ),
			(string) filemtime( $programs_css_path )
		);
	}
}
add_action( 'wp_enqueue_scripts', 'university_enqueue_frontend_assets' );

require_once get_template_directory() . '/inc/post-types.php';
require_once get_template_directory() . '/inc/meta-fields.php';
require_once get_template_directory() . '/inc/routing.php';
require_once get_template_directory() . '/inc/template-helpers.php';
require_once get_template_directory() . '/inc/seeder.php';
