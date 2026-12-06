<?php
/**
 * Custom rewrite rules, query variables, contextual titles, and breadcrumbs for Programs.
 *
 * @package University_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return all registered program-type term slugs for collision-free routing.
 *
 * @return array<int, string>
 */
function university_get_program_type_slugs() {
	$fallback = array( 'undergraduate', 'postgraduate' );

	if ( ! taxonomy_exists( 'program-type' ) ) {
		return $fallback;
	}

	$slugs = get_terms(
		array(
			'taxonomy'   => 'program-type',
			'hide_empty' => false,
			'fields'     => 'slugs',
		)
	);

	if ( is_wp_error( $slugs ) || empty( $slugs ) ) {
		return $fallback;
	}

	$clean_slugs = array();
	foreach ( $slugs as $slug ) {
		$sanitized = sanitize_title( (string) $slug );
		if ( '' !== $sanitized ) {
			$clean_slugs[] = $sanitized;
		}
	}

	return ! empty( $clean_slugs ) ? array_values( array_unique( $clean_slugs ) ) : $fallback;
}

/**
 * Register custom query variables used by program routes.
 *
 * @param array<int, string> $vars Existing query vars.
 * @return array<int, string>
 */
function university_register_program_query_vars( $vars ) {
	$vars[] = 'university_program_type';
	return $vars;
}
add_filter( 'query_vars', 'university_register_program_query_vars' );

/**
 * Register priority rewrite rules so /programmes/{term} does not collide with /programmes/{program-slug}.
 *
 * @return void
 */
function university_register_program_rewrite_rules() {
	$term_slugs = university_get_program_type_slugs();
	$pattern    = implode(
		'|',
		array_map(
			static function ( $slug ) {
				return preg_quote( $slug, '/' );
			},
			$term_slugs
		)
	);

	// Term archive routes must sit above the single-program CPT rewrite rule.
	add_rewrite_rule(
		'^programmes/(' . $pattern . ')/?$',
		'index.php?program-type=$matches[1]&university_program_type=$matches[1]',
		'top'
	);

	add_rewrite_rule(
		'^programmes/(' . $pattern . ')/page/([0-9]{1,})/?$',
		'index.php?program-type=$matches[1]&university_program_type=$matches[1]&paged=$matches[2]',
		'top'
	);

	// Program post type archive and pagination.
	add_rewrite_rule(
		'^programmes/?$',
		'index.php?post_type=program',
		'top'
	);

	add_rewrite_rule(
		'^programmes/page/([0-9]{1,})/?$',
		'index.php?post_type=program&paged=$matches[1]',
		'top'
	);
}
add_action( 'init', 'university_register_program_rewrite_rules', 15 );

/**
 * Flush rewrite rules only when the routing signature changes.
 *
 * @return void
 */
function university_maybe_flush_program_rewrite_rules() {
	$signature = 'task4-v1:' . md5( implode( '|', university_get_program_type_slugs() ) );
	$stored    = get_option( 'university_routing_rules_version', '' );

	if ( $stored !== $signature ) {
		flush_rewrite_rules( false );
		update_option( 'university_routing_rules_version', $signature, false );
	}
}
add_action( 'init', 'university_maybe_flush_program_rewrite_rules', 30 );

/**
 * Invalidate stored rewrite signature when program-type terms are created, edited, or deleted.
 *
 * @return void
 */
function university_invalidate_program_rewrite_rules() {
	delete_option( 'university_routing_rules_version' );
}
add_action( 'created_program-type', 'university_invalidate_program_rewrite_rules' );
add_action( 'edited_program-type', 'university_invalidate_program_rewrite_rules' );
add_action( 'delete_program-type', 'university_invalidate_program_rewrite_rules' );

/**
 * Configure the main frontend query for program archive and program-type taxonomy routes.
 *
 * @param WP_Query $query Main WordPress query.
 * @return void
 */
function university_configure_program_queries( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	$program_type = sanitize_title( (string) $query->get( 'university_program_type' ) );
	if ( '' !== $program_type ) {
		$term = get_term_by( 'slug', $program_type, 'program-type' );
		if ( ! $term || is_wp_error( $term ) ) {
			$query->set_404();
			return;
		}
	}

	if ( $query->is_post_type_archive( 'program' ) || $query->is_tax( 'program-type' ) ) {
		$query->set( 'post_type', 'program' );
		$query->set( 'post_status', 'publish' );
		$query->set( 'posts_per_page', 12 );
		$query->set( 'orderby', 'title' );
		$query->set( 'order', 'ASC' );

		if ( ! $query->is_tax( 'program-type' ) && isset( $_GET['type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public archive filter query param.
			$requested_type = sanitize_title( wp_unslash( (string) $_GET['type'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( '' !== $requested_type && 'all' !== $requested_type && in_array( $requested_type, university_get_program_type_slugs(), true ) ) {
				$query->set(
					'tax_query',
					array(
						array(
							'taxonomy' => 'program-type',
							'field'    => 'slug',
							'terms'    => $requested_type,
						),
					)
				);
			}
		}
	}
}
add_action( 'pre_get_posts', 'university_configure_program_queries' );

/**
 * Ensure invalid or unresolved routes set an HTTP 404 status cleanly.
 *
 * @return void
 */
function university_enforce_program_404_status() {
	if ( is_404() ) {
		status_header( 404 );
	}
}
add_action( 'template_redirect', 'university_enforce_program_404_status' );

/**
 * Customize document <title> parts based on the active program route.
 *
 * @param array<string, string> $title_parts Document title components.
 * @return array<string, string>
 */
function university_filter_program_document_title_parts( $title_parts ) {
	if ( is_404() ) {
		$title_parts['title'] = __( 'Page Not Found', 'university-theme' );
		return $title_parts;
	}

	if ( is_tax( 'program-type' ) ) {
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			$title_parts['title'] = sprintf(
				/* translators: %s: Program type term name. */
				__( '%s Programmes', 'university-theme' ),
				$term->name
			);
		}
		return $title_parts;
	}

	if ( is_post_type_archive( 'program' ) ) {
		$title_parts['title'] = __( 'Programmes', 'university-theme' );
		return $title_parts;
	}

	return $title_parts;
}
add_filter( 'document_title_parts', 'university_filter_program_document_title_parts' );

/**
 * Build structured breadcrumb items for the current route.
 *
 * @return array<int, array<string, mixed>>
 */
function university_get_program_breadcrumbs() {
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

	if ( is_404() ) {
		$crumbs[] = array(
			'label'   => __( 'Page Not Found', 'university-theme' ),
			'url'     => '',
			'current' => true,
		);
		return $crumbs;
	}

	if ( is_post_type_archive( 'program' ) && ! is_tax( 'program-type' ) ) {
		$crumbs[] = array(
			'label'   => __( 'Programmes', 'university-theme' ),
			'url'     => '',
			'current' => true,
		);
		return $crumbs;
	}

	if ( is_tax( 'program-type' ) ) {
		$term       = get_queried_object();
		$term_label = ( $term instanceof WP_Term ) ? $term->name : __( 'Program Type', 'university-theme' );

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

	if ( is_singular( 'program' ) ) {
		$crumbs[] = array(
			'label'   => __( 'Programmes', 'university-theme' ),
			'url'     => $archive_url,
			'current' => false,
		);

		$terms = get_the_terms( get_the_ID(), 'program-type' );
		if ( is_array( $terms ) && ! empty( $terms ) ) {
			$primary_term = reset( $terms );
			if ( $primary_term instanceof WP_Term ) {
				$term_link = get_term_link( $primary_term, 'program-type' );
				$crumbs[]  = array(
					'label'   => $primary_term->name,
					'url'     => is_wp_error( $term_link ) ? '' : $term_link,
					'current' => false,
				);
			}
		}

		$crumbs[] = array(
			'label'   => get_the_title(),
			'url'     => '',
			'current' => true,
		);
		return $crumbs;
	}

	return $crumbs;
}

/**
 * Render accessible breadcrumbs HTML for program routes and 404 pages.
 *
 * @param array<int, array<string, mixed>>|null $crumbs Optional custom breadcrumb items.
 * @return void
 */
function university_render_program_breadcrumbs( $crumbs = null ) {
	if ( ! is_array( $crumbs ) ) {
		$crumbs = university_get_program_breadcrumbs();
	}
	if ( empty( $crumbs ) ) {
		return;
	}
	?>
	<nav class="university-breadcrumbs" data-university-breadcrumbs aria-label="<?php esc_attr_e( 'Breadcrumb', 'university-theme' ); ?>">
		<ol class="university-breadcrumbs__list">
			<?php foreach ( $crumbs as $index => $crumb ) : ?>
				<li class="university-breadcrumbs__item">
					<?php if ( $index > 0 ) : ?>
						<span class="university-breadcrumbs__sep" aria-hidden="true">/</span>
					<?php endif; ?>
					<?php if ( ! empty( $crumb['current'] ) || empty( $crumb['url'] ) ) : ?>
						<span aria-current="page"><?php echo esc_html( $crumb['label'] ); ?></span>
					<?php else : ?>
						<?php
						$track_attr = function_exists( 'program_track_attr' )
							? program_track_attr( 'breadcrumb_click', (string) $crumb['label'], 'breadcrumbs', 'breadcrumb_nav' )
							: '';
						?>
						<a href="<?php echo esc_url( $crumb['url'] ); ?>" <?php echo $track_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside program_track_attr(). ?>><?php echo esc_html( $crumb['label'] ); ?></a>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</nav>
	<?php
}
