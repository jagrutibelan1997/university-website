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
		'slug'          => $post->post_name,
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

/**
 * Retrieve sanitized repeater content sections for a Program detail page.
 *
 * Handles missing, malformed, or incomplete sections safely without PHP warnings.
 *
 * @param int $program_id Program post ID.
 * @return array<int, array<string, mixed>>
 */
function university_get_program_detail_sections( $program_id ) {
	$program_id = absint( $program_id );
	if ( $program_id <= 0 ) {
		return array();
	}

	$raw_sections = get_post_meta( $program_id, '_program_content_sections', true );
	if ( ! is_array( $raw_sections ) || empty( $raw_sections ) ) {
		return array();
	}

	$program_title = wp_strip_all_tags( get_the_title( $program_id ) );
	$sections      = array();

	foreach ( $raw_sections as $section ) {
		if ( ! is_array( $section ) ) {
			continue;
		}

		$title = isset( $section['title'] ) && is_scalar( $section['title'] )
			? trim( sanitize_text_field( (string) $section['title'] ) )
			: '';

		$description = isset( $section['description'] ) && is_scalar( $section['description'] )
			? trim( wp_kses_post( (string) $section['description'] ) )
			: '';

		$image_id  = isset( $section['image_id'] ) ? absint( $section['image_id'] ) : 0;
		$image_url = '';
		$image_alt = '' !== $title ? $title : $program_title;

		if ( $image_id > 0 && wp_attachment_is_image( $image_id ) ) {
			$stored_alt = trim( sanitize_text_field( (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) ) );
			if ( '' !== $stored_alt ) {
				$image_alt = $stored_alt;
			}
		} else {
			$image_id = 0;
			if ( isset( $section['image_url'] ) && is_scalar( $section['image_url'] ) ) {
				$candidate_url = esc_url_raw( trim( (string) $section['image_url'] ) );
				if ( '' !== $candidate_url ) {
					$image_url = $candidate_url;
				}
			}
		}

		if ( '' === $title && '' === $description && 0 === $image_id && '' === $image_url ) {
			continue;
		}

		$sections[] = array(
			'title'       => $title,
			'description' => $description,
			'image_id'    => $image_id,
			'image_url'   => $image_url,
			'image_alt'   => $image_alt,
		);
	}

	return $sections;
}

/**
 * Return the configurable Apply Now URL for a Program without hardcoding IDs.
 *
 * @param int $program_id Program post ID.
 * @return string
 */
function university_get_program_apply_url( $program_id ) {
	$program_id = absint( $program_id );
	$permalink  = $program_id > 0 ? get_permalink( $program_id ) : false;

	if ( ! $permalink ) {
		$archive_url = get_post_type_archive_link( 'program' );
		$permalink   = $archive_url ? $archive_url : home_url( '/programmes/' );
	}

	$default_url = add_query_arg( 'apply', '1', $permalink ) . '#university-lead-modal';

	/**
	 * Filter the Apply Now destination URL for a program.
	 *
	 * @param string $default_url Default Apply Now URL opening the enquiry modal.
	 * @param int    $program_id  Program post ID.
	 */
	return (string) apply_filters( 'university_program_apply_url', $default_url, $program_id );
}

/**
 * Retrieve related Program post IDs sharing the current program's program-type terms.
 *
 * @param int $program_id Current Program post ID.
 * @param int $limit      Maximum number of related programs to return.
 * @return array<int, int>
 */
function university_get_related_programs( $program_id, $limit = 3 ) {
	$program_id = absint( $program_id );
	$limit      = max( 1, absint( $limit ) );

	if ( $program_id <= 0 ) {
		return array();
	}

	$terms      = get_the_terms( $program_id, 'program-type' );
	$term_ids   = ( is_array( $terms ) && ! is_wp_error( $terms ) ) ? wp_list_pluck( $terms, 'term_id' ) : array();
	$query_args = array(
		'post_type'      => 'program',
		'post_status'    => 'publish',
		'posts_per_page' => $limit,
		'post__not_in'   => array( $program_id ),
		'orderby'        => 'title',
		'order'          => 'ASC',
		'fields'         => 'ids',
		'no_found_rows'  => true,
	);

	if ( ! empty( $term_ids ) ) {
		$query_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Bounded small related query.
			array(
				'taxonomy' => 'program-type',
				'field'    => 'term_id',
				'terms'    => array_map( 'absint', $term_ids ),
			),
		);
	}

	$related_ids = get_posts( $query_args );
	return is_array( $related_ids ) ? array_map( 'intval', $related_ids ) : array();
}

/**
 * Retrieve all program-type terms ordered with Undergraduate first, then Postgraduate.
 *
 * @return array<int, WP_Term>
 */
function university_get_ordered_program_types() {
	$terms = get_terms(
		array(
			'taxonomy'   => 'program-type',
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);

	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return array();
	}

	$priority_order = array(
		'undergraduate' => 1,
		'postgraduate'  => 2,
	);

	usort(
		$terms,
		static function ( $a, $b ) use ( $priority_order ) {
			$pa = isset( $priority_order[ $a->slug ] ) ? $priority_order[ $a->slug ] : 99;
			$pb = isset( $priority_order[ $b->slug ] ) ? $priority_order[ $b->slug ] : 99;
			if ( $pa !== $pb ) {
				return $pa <=> $pb;
			}
			return strcmp( (string) $a->name, (string) $b->name );
		}
	);

	return $terms;
}
