<?php
/**
 * Custom REST API endpoints for Interactivity API program filtering and click tracking.
 *
 * @package University_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Build breadcrumb items for a program archive or taxonomy filter state.
 *
 * @param string $filter_slug Active filter slug (`all`, `undergraduate`, `postgraduate`, etc.).
 * @return array<int, array<string, mixed>>
 */
function university_get_archive_filter_breadcrumbs( $filter_slug ) {
	$archive_url = get_post_type_archive_link( 'program' );
	if ( ! $archive_url ) {
		$archive_url = home_url( '/programmes/' );
	}

	$crumbs = array(
		array(
			'label'   => __( 'Home', 'university-theme' ),
			'url'     => home_url( '/' ),
			'current' => false,
		),
	);

	if ( 'all' === $filter_slug || '' === $filter_slug ) {
		$crumbs[] = array(
			'label'   => __( 'Programmes', 'university-theme' ),
			'url'     => '',
			'current' => true,
		);
		return $crumbs;
	}

	$term       = get_term_by( 'slug', $filter_slug, 'program-type' );
	$term_label = ( $term instanceof WP_Term ) ? $term->name : ucfirst( $filter_slug );

	$crumbs[] = array(
		'label'   => __( 'Programmes', 'university-theme' ),
		'url'     => $archive_url,
		'current' => false,
	);
	$crumbs[] = array(
		'label'   => $term_label,
		'url'     => '',
		'current' => true,
	);

	return $crumbs;
}

/**
 * Register REST routes for `/programs/v1/list` and `/programs/v1/track`.
 *
 * @return void
 */
function university_register_program_rest_routes() {
	register_rest_route(
		'programs/v1',
		'/list',
		array(
			'methods'             => WP_REST_Server::READABLE,
			'callback'            => 'university_handle_rest_programs_list',
			'permission_callback' => '__return_true',
			'args'                => array(
				'type' => array(
					'required'          => false,
					'type'              => 'string',
					'default'           => 'all',
					'sanitize_callback' => 'sanitize_title',
				),
			),
		)
	);

	register_rest_route(
		'programs/v1',
		'/track',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'university_handle_rest_program_track',
			'permission_callback' => 'university_track_permission_callback',
		)
	);
}
add_action( 'rest_api_init', 'university_register_program_rest_routes' );

/**
 * Handle `GET /wp-json/programs/v1/list` for zero-reload Interactivity API filtering.
 *
 * Uses the exact same reusable `university_render_program_card()` component from Task 5.
 *
 * @param WP_REST_Request $request REST request instance.
 * @return WP_REST_Response|WP_Error
 */
function university_handle_rest_programs_list( $request ) {
	$raw_type = (string) $request->get_param( 'type' );
	$type     = sanitize_title( $raw_type );
	if ( '' === $type ) {
		$type = 'all';
	}

	$allowed_terms = function_exists( 'university_get_program_type_slugs' )
		? university_get_program_type_slugs()
		: array( 'undergraduate', 'postgraduate' );

	if ( 'all' !== $type && ! in_array( $type, $allowed_terms, true ) ) {
		return new WP_Error(
			'university_invalid_program_filter',
			__( 'Invalid programme filter requested.', 'university-theme' ),
			array( 'status' => 400 )
		);
	}

	$query_args = array(
		'post_type'      => 'program',
		'post_status'    => 'publish',
		'posts_per_page' => 12,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'fields'         => 'ids',
	);

	$archive_url = get_post_type_archive_link( 'program' );
	if ( ! $archive_url ) {
		$archive_url = home_url( '/programmes/' );
	}

	$heading   = __( 'Programmes', 'university-theme' );
	$route_url = $archive_url;

	if ( 'all' !== $type ) {
		$term = get_term_by( 'slug', $type, 'program-type' );
		if ( ! ( $term instanceof WP_Term ) ) {
			return new WP_Error(
				'university_invalid_program_filter',
				__( 'Programme category not found.', 'university-theme' ),
				array( 'status' => 404 )
			);
		}

		$query_args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Bounded small taxonomy filter.
			array(
				'taxonomy' => 'program-type',
				'field'    => 'slug',
				'terms'    => $type,
			),
		);

		$heading = sprintf(
			/* translators: %s: Program type term name. */
			__( '%s Programmes', 'university-theme' ),
			$term->name
		);

		$term_link = get_term_link( $term, 'program-type' );
		if ( ! is_wp_error( $term_link ) ) {
			$route_url = $term_link;
		}
	}

	$program_ids = get_posts( $query_args );
	if ( ! is_array( $program_ids ) ) {
		$program_ids = array();
	}

	ob_start();
	foreach ( $program_ids as $program_id ) {
		university_render_program_card( (int) $program_id );
	}
	$cards_html = ob_get_clean();

	ob_start();
	if ( function_exists( 'university_render_program_breadcrumbs' ) ) {
		university_render_program_breadcrumbs( university_get_archive_filter_breadcrumbs( $type ) );
	}
	$breadcrumbs_html = ob_get_clean();

	$site_name      = get_bloginfo( 'name' );
	$document_title = '' !== $site_name ? $heading . ' – ' . $site_name : $heading;

	return new WP_REST_Response(
		array(
			'activeFilter'    => $type,
			'heading'         => $heading,
			'documentTitle'   => wp_strip_all_tags( $document_title ),
			'url'             => esc_url_raw( $route_url ),
			'count'           => count( $program_ids ),
			'cardsHtml'       => $cards_html,
			'breadcrumbsHtml' => $breadcrumbs_html,
		),
		200
	);
}

/**
 * Permission callback for public click tracking (`POST /wp-json/programs/v1/track`).
 *
 * Public unauthenticated visitors (including cached pages) must be able to log click events,
 * so this endpoint intentionally permits public POST requests while enforcing:
 * - Maximum request body size (4096 bytes)
 * - Hashed-IP transient rate limiting (120 events/minute; raw IP is never logged)
 * - Strict payload schema validation and unknown-key stripping in the handler
 *
 * @param WP_REST_Request $request REST request instance.
 * @return true|WP_Error
 */
function university_track_permission_callback( $request ) {
	$raw_body = $request->get_body();
	if ( is_string( $raw_body ) && strlen( $raw_body ) > 4096 ) {
		return new WP_Error(
			'university_track_payload_too_large',
			__( 'Tracking payload exceeds maximum allowed size.', 'university-theme' ),
			array( 'status' => 413 )
		);
	}

	$remote_addr = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$ip          = filter_var( $remote_addr, FILTER_VALIDATE_IP ) ? (string) $remote_addr : 'unknown';
	$rate_key    = 'university_trk_rate_' . substr( wp_hash( $ip ), 0, 24 );
	$count       = (int) get_transient( $rate_key );

	if ( $count >= 120 ) {
		return new WP_Error(
			'university_track_rate_limited',
			__( 'Too many tracking requests. Please slow down.', 'university-theme' ),
			array( 'status' => 429 )
		);
	}

	set_transient( $rate_key, $count + 1, MINUTE_IN_SECONDS );

	return true;
}

/**
 * Validate and sanitize a raw JSON tracking payload strictly.
 *
 * Strips unknown keys, rejects invalid types/events/oversized payloads, and removes PII fields.
 *
 * @param string $raw_body Raw JSON request body.
 * @return array<string, mixed>|WP_Error Sanitized tracking record or WP_Error.
 */
function university_validate_tracking_payload( $raw_body ) {
	if ( ! is_string( $raw_body ) || '' === trim( $raw_body ) ) {
		return new WP_Error(
			'university_track_empty_body',
			__( 'Tracking payload is required.', 'university-theme' ),
			array( 'status' => 400 )
		);
	}

	if ( strlen( $raw_body ) > 4096 ) {
		return new WP_Error(
			'university_track_payload_too_large',
			__( 'Tracking payload exceeds maximum allowed size.', 'university-theme' ),
			array( 'status' => 413 )
		);
	}

	$decoded = json_decode( $raw_body, true );
	if ( ! is_array( $decoded ) || JSON_ERROR_NONE !== json_last_error() || array_is_list( $decoded ) ) {
		return new WP_Error(
			'university_track_invalid_json',
			__( 'Tracking payload must be a valid JSON object.', 'university-theme' ),
			array( 'status' => 400 )
		);
	}

	$substr = function_exists( 'mb_substr' ) ? 'mb_substr' : 'substr';

	$type = isset( $decoded['type'] ) && is_scalar( $decoded['type'] )
		? sanitize_key( (string) $decoded['type'] )
		: '';

	if ( 'click' !== $type ) {
		return new WP_Error(
			'university_track_invalid_type',
			__( 'Invalid tracking event type.', 'university-theme' ),
			array( 'status' => 400 )
		);
	}

	$event = isset( $decoded['event'] ) && is_scalar( $decoded['event'] )
		? sanitize_key( (string) $decoded['event'] )
		: '';

	$allowed_events = function_exists( 'university_get_allowed_tracking_events' )
		? university_get_allowed_tracking_events()
		: array();

	if ( '' === $event || ! preg_match( '/^[a-z0-9_]{2,50}$/', $event ) || ! in_array( $event, $allowed_events, true ) ) {
		return new WP_Error(
			'university_track_invalid_event',
			__( 'Invalid tracking event name.', 'university-theme' ),
			array( 'status' => 400 )
		);
	}

	$raw_label = '';
	if ( isset( $decoded[ $event ] ) && is_array( $decoded[ $event ] ) && isset( $decoded[ $event ]['label'] ) && is_scalar( $decoded[ $event ]['label'] ) ) {
		$raw_label = (string) $decoded[ $event ]['label'];
	} elseif ( isset( $decoded['label'] ) && is_scalar( $decoded['label'] ) ) {
		$raw_label = (string) $decoded['label'];
	}

	$label = $substr( trim( sanitize_text_field( $raw_label ) ), 0, 120 );
	if ( '' === $label ) {
		return new WP_Error(
			'university_track_missing_label',
			__( 'Tracking label is required.', 'university-theme' ),
			array( 'status' => 400 )
		);
	}

	$content_data = array();
	if ( isset( $decoded['content_data'] ) ) {
		if ( ! is_array( $decoded['content_data'] ) ) {
			return new WP_Error(
				'university_track_invalid_content_data',
				__( 'content_data must be an object.', 'university-theme' ),
				array( 'status' => 400 )
			);
		}

		// Explicitly allow-list content_data keys and strip everything else.
		foreach ( array( 'sectionName', 'uiComponent', 'programSlug', 'filter' ) as $allowed_key ) {
			if ( isset( $decoded['content_data'][ $allowed_key ] ) && is_scalar( $decoded['content_data'][ $allowed_key ] ) ) {
				$clean_val = $substr( trim( sanitize_text_field( (string) $decoded['content_data'][ $allowed_key ] ) ), 0, 120 );
				if ( '' !== $clean_val ) {
					$content_data[ $allowed_key ] = $clean_val;
				}
			}
		}
	}

	$page_url = '';
	if ( isset( $decoded['page_url'] ) && is_scalar( $decoded['page_url'] ) ) {
		$candidate = esc_url_raw( trim( (string) $decoded['page_url'] ) );
		if ( '' !== $candidate ) {
			// Strip query strings and fragments so no accidental URL tokens/PII are logged.
			$parsed   = wp_parse_url( $candidate );
			$scheme   = isset( $parsed['scheme'] ) ? $parsed['scheme'] : '';
			$host     = isset( $parsed['host'] ) ? $parsed['host'] : '';
			$port     = isset( $parsed['port'] ) ? ':' . (int) $parsed['port'] : '';
			$path     = isset( $parsed['path'] ) ? $parsed['path'] : '/';
			if ( in_array( $scheme, array( 'http', 'https' ), true ) && '' !== $host ) {
				$page_url = $substr( $scheme . '://' . $host . $port . $path, 0, 300 );
			}
		}
	}

	// Detect stripped unknown top-level keys (for transparency without storing their values).
	$allowed_top_keys = array( 'type', 'event', $event, 'label', 'content_data', 'page_url' );
	$unknown_keys     = array_diff( array_keys( $decoded ), $allowed_top_keys );

	return array(
		'type'          => $type,
		'event'         => $event,
		'label'         => $label,
		'page_url'      => $page_url,
		'content_data'  => $content_data,
		'stripped_keys' => count( $unknown_keys ),
	);
}

/**
 * Handle `POST /wp-json/programs/v1/track`.
 *
 * @param WP_REST_Request $request REST request instance.
 * @return WP_REST_Response|WP_Error
 */
function university_handle_rest_program_track( $request ) {
	$validated = university_validate_tracking_payload( $request->get_body() );
	if ( is_wp_error( $validated ) ) {
		return $validated;
	}

	$stripped_keys = isset( $validated['stripped_keys'] ) ? (int) $validated['stripped_keys'] : 0;
	unset( $validated['stripped_keys'] );

	$written = university_write_tracking_log( $validated );
	if ( is_wp_error( $written ) ) {
		return new WP_Error(
			'university_track_log_failed',
			__( 'Tracking log storage is temporarily unavailable.', 'university-theme' ),
			array( 'status' => 500 )
		);
	}

	return new WP_REST_Response(
		array(
			'logged'        => true,
			'event'         => $validated['event'],
			'stripped_keys' => $stripped_keys,
		),
		201
	);
}
