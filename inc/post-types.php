<?php
/**
 * Custom Post Types and Taxonomies for University Theme.
 *
 * @package University_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the 'program' custom post type.
 *
 * @return void
 */
function university_register_program_post_type() {
	$labels = array(
		'name'                  => _x( 'Programs', 'Post type general name', 'university-theme' ),
		'singular_name'         => _x( 'Program', 'Post type singular name', 'university-theme' ),
		'menu_name'             => _x( 'Programs', 'Admin Menu text', 'university-theme' ),
		'name_admin_bar'        => _x( 'Program', 'Add New on Toolbar', 'university-theme' ),
		'add_new'               => __( 'Add New', 'university-theme' ),
		'add_new_item'          => __( 'Add New Program', 'university-theme' ),
		'new_item'              => __( 'New Program', 'university-theme' ),
		'edit_item'             => __( 'Edit Program', 'university-theme' ),
		'view_item'             => __( 'View Program', 'university-theme' ),
		'all_items'             => __( 'All Programs', 'university-theme' ),
		'search_items'          => __( 'Search Programs', 'university-theme' ),
		'parent_item_colon'     => __( 'Parent Programs:', 'university-theme' ),
		'not_found'             => __( 'No programs found.', 'university-theme' ),
		'not_found_in_trash'    => __( 'No programs found in Trash.', 'university-theme' ),
		'featured_image'        => _x( 'Program Featured Image', 'Overrides the "Featured Image" phrase', 'university-theme' ),
		'set_featured_image'    => _x( 'Set featured image', 'Overrides the "Set featured image" phrase', 'university-theme' ),
		'remove_featured_image' => _x( 'Remove featured image', 'Overrides the "Remove featured image" phrase', 'university-theme' ),
		'use_featured_image'    => _x( 'Use as featured image', 'Overrides the "Use as featured image" phrase', 'university-theme' ),
		'archives'              => _x( 'Program archives', 'The post type archive label', 'university-theme' ),
		'filter_items_list'     => _x( 'Filter programs list', 'Screen reader text', 'university-theme' ),
		'items_list_navigation' => _x( 'Programs list navigation', 'Screen reader text', 'university-theme' ),
		'items_list'            => _x( 'Programs list', 'Screen reader text', 'university-theme' ),
	);

	$args = array(
		'labels'             => $labels,
		'public'             => true,
		'publicly_queryable' => true,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'query_var'          => true,
		'rewrite'            => array(
			'slug'       => 'programmes',
			'with_front' => false,
		),
		'capability_type'    => 'post',
		'has_archive'        => 'programmes',
		'hierarchical'       => false,
		'menu_position'      => 20,
		'menu_icon'          => 'dashicons-welcome-learn-more',
		'show_in_rest'       => true,
		'supports'           => array( 'title', 'editor', 'thumbnail', 'custom-fields' ),
		'taxonomies'         => array( 'program-type' ),
	);

	register_post_type( 'program', $args );
}
add_action( 'init', 'university_register_program_post_type' );

/**
 * Register the hierarchical 'program-type' taxonomy for programs.
 *
 * @return void
 */
function university_register_program_type_taxonomy() {
	$labels = array(
		'name'              => _x( 'Program Types', 'taxonomy general name', 'university-theme' ),
		'singular_name'     => _x( 'Program Type', 'taxonomy singular name', 'university-theme' ),
		'search_items'      => __( 'Search Program Types', 'university-theme' ),
		'all_items'         => __( 'All Program Types', 'university-theme' ),
		'parent_item'       => __( 'Parent Program Type', 'university-theme' ),
		'parent_item_colon' => __( 'Parent Program Type:', 'university-theme' ),
		'edit_item'         => __( 'Edit Program Type', 'university-theme' ),
		'update_item'       => __( 'Update Program Type', 'university-theme' ),
		'add_new_item'      => __( 'Add New Program Type', 'university-theme' ),
		'new_item_name'     => __( 'New Program Type Name', 'university-theme' ),
		'menu_name'         => __( 'Program Types', 'university-theme' ),
	);

	$args = array(
		'hierarchical'      => true,
		'labels'            => $labels,
		'show_ui'           => true,
		'show_admin_column' => true,
		'query_var'         => true,
		'show_in_rest'      => true,
		'rewrite'           => array(
			'slug'         => 'programmes',
			'with_front'   => false,
			'hierarchical' => false,
		),
	);

	register_taxonomy( 'program-type', array( 'program' ), $args );
}
add_action( 'init', 'university_register_program_type_taxonomy' );

/**
 * Ensure the required default 'program-type' terms exist idempotently.
 *
 * @return array<string, int> Map of term slug to term_id.
 */
function university_ensure_program_type_terms() {
	$default_terms = array(
		'undergraduate' => __( 'Undergraduate', 'university-theme' ),
		'postgraduate'  => __( 'Postgraduate', 'university-theme' ),
	);

	$term_ids = array();

	foreach ( $default_terms as $slug => $name ) {
		$existing = term_exists( $slug, 'program-type' );

		if ( $existing ) {
			$term_ids[ $slug ] = is_array( $existing ) ? (int) $existing['term_id'] : (int) $existing;
			continue;
		}

		$inserted = wp_insert_term(
			$name,
			'program-type',
			array(
				'slug' => $slug,
			)
		);

		if ( ! is_wp_error( $inserted ) && isset( $inserted['term_id'] ) ) {
			$term_ids[ $slug ] = (int) $inserted['term_id'];
		}
	}

	return $term_ids;
}

/**
 * Initialize default 'program-type' terms once without duplicating work on every request.
 *
 * @return void
 */
function university_maybe_initialize_program_types() {
	if ( get_option( 'university_program_types_initialized' ) ) {
		return;
	}

	if ( ! taxonomy_exists( 'program-type' ) ) {
		return;
	}

	$term_ids = university_ensure_program_type_terms();

	if ( isset( $term_ids['undergraduate'], $term_ids['postgraduate'] ) ) {
		update_option( 'university_program_types_initialized', 1, false );
	}
}
add_action( 'init', 'university_maybe_initialize_program_types', 20 );

/**
 * Register CPT/taxonomy and flush rewrite rules when switching to this theme.
 *
 * @return void
 */
function university_theme_activate_content_types() {
	university_register_program_post_type();
	university_register_program_type_taxonomy();
	university_ensure_program_type_terms();
	if ( function_exists( 'university_register_program_rewrite_rules' ) ) {
		university_register_program_rewrite_rules();
	}
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'university_theme_activate_content_types' );
