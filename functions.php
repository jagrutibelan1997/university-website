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

	if ( is_post_type_archive( 'program' ) || is_tax( 'program-type' ) ) {
		$interactivity_asset_path = get_template_directory() . '/build/frontend-interactivity/index.asset.php';
		if ( file_exists( $interactivity_asset_path ) && function_exists( 'wp_enqueue_script_module' ) ) {
			$interactivity_asset = require $interactivity_asset_path;
			$interactivity_deps  = isset( $interactivity_asset['dependencies'] ) && is_array( $interactivity_asset['dependencies'] )
				? $interactivity_asset['dependencies']
				: array( '@wordpress/interactivity' );
			$interactivity_ver   = isset( $interactivity_asset['version'] ) ? $interactivity_asset['version'] : false;

			wp_enqueue_script_module(
				'university-programs-interactivity',
				get_template_directory_uri() . '/build/frontend-interactivity/index.js',
				$interactivity_deps,
				$interactivity_ver
			);
		}
	}

	$tracking_asset_path = get_template_directory() . '/build/frontend-tracking/index.asset.php';
	if ( file_exists( $tracking_asset_path ) ) {
		$tracking_asset = require $tracking_asset_path;
		$tracking_deps  = isset( $tracking_asset['dependencies'] ) && is_array( $tracking_asset['dependencies'] )
			? $tracking_asset['dependencies']
			: array();
		$tracking_ver   = isset( $tracking_asset['version'] ) ? $tracking_asset['version'] : false;

		wp_enqueue_script(
			'university-programs-tracking',
			get_template_directory_uri() . '/build/frontend-tracking/index.js',
			$tracking_deps,
			$tracking_ver,
			true
		);

		wp_localize_script(
			'university-programs-tracking',
			'universityTrackingConfig',
			array(
				'trackUrl' => esc_url_raw( rest_url( 'programs/v1/track' ) ),
			)
		);
	}

	if ( is_singular( 'program' ) || is_front_page() ) {
		$lead_js_path = get_template_directory() . '/assets/js/lead-modal.js';
		if ( file_exists( $lead_js_path ) ) {
			wp_enqueue_script(
				'university-theme-lead-modal',
				get_template_directory_uri() . '/assets/js/lead-modal.js',
				array(),
				(string) filemtime( $lead_js_path ),
				true
			);

			wp_localize_script(
				'university-theme-lead-modal',
				'universityLeadConfig',
				array(
					'restUrl'           => esc_url_raw( rest_url( 'university/v1/enquiry' ) ),
					'restNonce'         => wp_create_nonce( 'wp_rest' ),
					'modalTitleForm'    => __( 'Enquire About This Programme', 'university-theme' ),
					'modalTitleSuccess' => __( 'Thank You for Your Enquiry', 'university-theme' ),
					'i18n'              => array(
						'nameRequired'    => __( 'Please enter your full name.', 'university-theme' ),
						'nameLength'      => __( 'Name must be between 2 and 100 characters.', 'university-theme' ),
						'emailRequired'   => __( 'Please enter your email address.', 'university-theme' ),
						'emailInvalid'    => __( 'Please enter a valid email address.', 'university-theme' ),
						'phoneRequired'   => __( 'Please enter your phone number.', 'university-theme' ),
						'phoneInvalid'    => __( 'Please enter a valid phone number (7 to 15 digits).', 'university-theme' ),
						'programRequired' => __( 'Please select a valid programme.', 'university-theme' ),
						'fixErrors'       => __( 'Please correct the highlighted fields and try again.', 'university-theme' ),
						'submitting'      => __( 'Submitting...', 'university-theme' ),
						'submitError'     => __( 'Unable to submit enquiry. Please try again.', 'university-theme' ),
					),
				)
			);
		}
	}
}
add_action( 'wp_enqueue_scripts', 'university_enqueue_frontend_assets' );

require_once get_template_directory() . '/inc/post-types.php';
require_once get_template_directory() . '/inc/meta-fields.php';
require_once get_template_directory() . '/inc/routing.php';
require_once get_template_directory() . '/inc/template-helpers.php';
require_once get_template_directory() . '/inc/lead-form.php';
require_once get_template_directory() . '/inc/tracking.php';
require_once get_template_directory() . '/inc/rest-api.php';
require_once get_template_directory() . '/inc/seeder.php';
