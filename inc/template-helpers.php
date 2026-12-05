<?php
/**
 * Reusable frontend template helpers for Programs.
 *
 * @package University_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Retrieve sanitized Program Card data for a given Program post or ID.
 *
 * @param int|WP_Post|null $program Optional Program post object or ID. Defaults to current post in The Loop.
 * @return array<string, mixed>|null Normalized card data, or null if not a valid program post.
 */
function university_get_program_card_data( $program = null ) {
	if ( null === $program ) {
		$post = get_post();
	} elseif ( $program instanceof WP_Post ) {
		$post = $program;
	} else {
		$program_id = is_scalar( $program ) ? (int) $program : 0;
		$post       = ( $program_id > 0 ) ? get_post( $program_id ) : null;
	}

	if ( ! ( $post instanceof WP_Post ) || 'program' !== $post->post_type ) {
		return null;
	}

	$post_id   = (int) $post->ID;
	$raw_title = get_the_title( $post );
	$title     = '' !== trim( wp_strip_all_tags( $raw_title ) )
		? $raw_title
		: __( 'Untitled Programme', 'university-theme' );

	$permalink = get_permalink( $post );
	if ( ! $permalink ) {
		$permalink = home_url( '/programmes/' );
	}

	$thumbnail_id  = (int) get_post_thumbnail_id( $post );
	$thumbnail_alt = '';

	if ( $thumbnail_id > 0 && wp_attachment_is_image( $thumbnail_id ) ) {
		$stored_alt    = trim( sanitize_text_field( (string) get_post_meta( $thumbnail_id, '_wp_attachment_image_alt', true ) ) );
		$thumbnail_alt = '' !== $stored_alt ? $stored_alt : wp_strip_all_tags( $title );
	} else {
		$thumbnail_id = 0;
	}

	$raw_year     = get_post_meta( $post_id, '_program_academic_year', true );
	$raw_duration = get_post_meta( $post_id, '_program_duration', true );

	if ( function_exists( 'university_sanitize_program_text_meta' ) ) {
		$academic_year = university_sanitize_program_text_meta( $raw_year );
		$duration      = university_sanitize_program_text_meta( $raw_duration );
	} else {
		$academic_year = is_scalar( $raw_year ) ? trim( sanitize_text_field( (string) $raw_year ) ) : '';
		$duration      = is_scalar( $raw_duration ) ? trim( sanitize_text_field( (string) $raw_duration ) ) : '';
	}

	return array(
		'id'            => $post_id,
		'title'         => $title,
		'permalink'     => $permalink,
		'thumbnail_id'  => $thumbnail_id,
		'thumbnail_alt' => $thumbnail_alt,
		'academic_year' => $academic_year,
		'duration'      => $duration,
	);
}

/**
 * Render the reusable Program Card template part for a Program post.
 *
 * Displays only the featured image, title, academic year, and duration.
 *
 * @param int|WP_Post|null     $program Optional Program post object or ID. Defaults to current post in The Loop.
 * @param array<string, mixed> $args    Optional rendering options (`heading_tag`, `class`).
 * @return void
 */
function university_render_program_card( $program = null, $args = array() ) {
	$card = university_get_program_card_data( $program );
	if ( null === $card ) {
		return;
	}

	$allowed_headings = array( 'h2', 'h3', 'h4' );
	$heading_tag      = isset( $args['heading_tag'] ) && in_array( $args['heading_tag'], $allowed_headings, true )
		? $args['heading_tag']
		: 'h2';

	$extra_class = isset( $args['class'] ) && is_string( $args['class'] )
		? trim( $args['class'] )
		: '';

	get_template_part(
		'template-parts/program-card',
		null,
		array(
			'program_id'  => $card['id'],
			'card'        => $card,
			'heading_tag' => $heading_tag,
			'class'       => $extra_class,
		)
	);
}
