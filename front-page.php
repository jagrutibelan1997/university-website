<?php
/**
 * Front Page template for the University Website.
 *
 * Dynamically renders the Hero, About, Featured Programmes, Study Categories,
 * Why Choose Us, Call to Action, and reusable Lead Form modal.
 *
 * @package University_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$archive_url = get_post_type_archive_link( 'program' );
if ( ! $archive_url ) {
	$archive_url = home_url( '/programmes/' );
}

// Dynamically locate an existing local Media Library image for the hero visual (no hardcoded IDs).
$hero_attachments = get_posts(
	array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'post_mime_type' => 'image',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_key'       => '_university_seed_asset', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Single-row lookup for existing hero image.
		'meta_value'     => 'parthenon-square.webp', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		'no_found_rows'  => true,
	)
);

$hero_image_id   = ! empty( $hero_attachments ) ? (int) $hero_attachments[0] : 0;
$hero_image_html = '';
if ( $hero_image_id > 0 && wp_attachment_is_image( $hero_image_id ) ) {
	$hero_image_html = wp_get_attachment_image(
		$hero_image_id,
		'large',
		false,
		array(
			'class'    => 'university-hero__img',
			'alt'      => __( 'University campus architecture and academic courtyard', 'university-theme' ),
			'decoding' => 'async',
		)
	);
}

$program_types = function_exists( 'university_get_ordered_program_types' )
	? university_get_ordered_program_types()
	: array();

// Dynamically collect up to 6 featured programmes, balanced across study categories.
$featured_ids   = array();
$featured_limit = 6;

if ( ! is_wp_error( $program_types ) && ! empty( $program_types ) ) {
	$per_term_limit = max( 1, (int) floor( $featured_limit / count( $program_types ) ) );
	foreach ( $program_types as $term ) {
		if ( count( $featured_ids ) >= $featured_limit ) {
			break;
		}
		$term_posts = get_posts(
			array(
				'post_type'      => 'program',
				'post_status'    => 'publish',
				'posts_per_page' => min( $per_term_limit, $featured_limit - count( $featured_ids ) ),
				'orderby'        => 'title',
				'order'          => 'ASC',
				'fields'         => 'ids',
				'post__not_in'   => $featured_ids,
				'no_found_rows'  => true,
				'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Bounded home page featured query.
					array(
						'taxonomy' => 'program-type',
						'field'    => 'term_id',
						'terms'    => (int) $term->term_id,
					),
				),
			)
		);
		if ( is_array( $term_posts ) ) {
			foreach ( $term_posts as $pid ) {
				$featured_ids[] = (int) $pid;
			}
		}
	}
}

if ( count( $featured_ids ) < $featured_limit ) {
	$remaining_posts = get_posts(
		array(
			'post_type'      => 'program',
			'post_status'    => 'publish',
			'posts_per_page' => $featured_limit - count( $featured_ids ),
			'orderby'        => 'title',
			'order'          => 'ASC',
			'fields'         => 'ids',
			'post__not_in'   => $featured_ids,
			'no_found_rows'  => true,
		)
	);
	if ( is_array( $remaining_posts ) ) {
		foreach ( $remaining_posts as $pid ) {
			$featured_ids[] = (int) $pid;
		}
	}
}

$featured_query = ! empty( $featured_ids )
	? new WP_Query(
		array(
			'post_type'      => 'program',
			'post_status'    => 'publish',
			'post__in'       => $featured_ids,
			'posts_per_page' => count( $featured_ids ),
			'orderby'        => 'post__in',
			'no_found_rows'  => true,
		)
	)
	: null;

$hero_explore_track_attr = function_exists( 'program_track_attr' )
	? program_track_attr( 'program_filter_click', 'all', 'home_hero', 'explore_programs_cta', array( 'filter' => 'all' ) )
	: '';
$hero_enquire_track_attr = function_exists( 'program_track_attr' )
	? program_track_attr( 'enquire_now_click', 'home-page', 'home_hero', 'enquire_now_button' )
	: '';
$about_explore_track_attr = function_exists( 'program_track_attr' )
	? program_track_attr( 'program_filter_click', 'all', 'home_about', 'about_explore_cta', array( 'filter' => 'all' ) )
	: '';
$featured_all_track_attr = function_exists( 'program_track_attr' )
	? program_track_attr( 'program_filter_click', 'all', 'home_featured', 'view_all_programs_link', array( 'filter' => 'all' ) )
	: '';
$cta_explore_track_attr = function_exists( 'program_track_attr' )
	? program_track_attr( 'program_filter_click', 'all', 'home_cta', 'cta_explore_programs', array( 'filter' => 'all' ) )
	: '';
$cta_enquire_track_attr = function_exists( 'program_track_attr' )
	? program_track_attr( 'enquire_now_click', 'home-page', 'home_cta', 'cta_enquire_now_button' )
	: '';
?>
<main id="primary" class="university-main university-home">
	<section class="university-hero" aria-labelledby="university-hero-title">
		<div class="university-container university-hero__grid">
			<div class="university-hero__content">
				<p class="university-hero__eyebrow"><?php esc_html_e( 'Undergraduate & Postgraduate Study', 'university-theme' ); ?></p>
				<h1 id="university-hero-title"><?php esc_html_e( 'Shape Your Future Through Focused Academic Study', 'university-theme' ); ?></h1>
				<p class="university-hero__lead">
					<?php esc_html_e( 'Explore degree programmes spanning computing, engineering, humanities, health, and global business - designed around analytical rigour and practical learning.', 'university-theme' ); ?>
				</p>
				<div class="university-hero__actions">
					<a
						class="university-btn university-btn--primary"
						href="<?php echo esc_url( $archive_url ); ?>"
						<?php echo $hero_explore_track_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside program_track_attr(). ?>
					>
						<?php esc_html_e( 'Explore Programs', 'university-theme' ); ?>
					</a>
					<button
						type="button"
						class="university-btn university-btn--outline"
						data-university-enquire-open
						aria-haspopup="dialog"
						aria-controls="university-lead-modal"
						aria-expanded="false"
						<?php echo $hero_enquire_track_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside program_track_attr(). ?>
					>
						<?php esc_html_e( 'Enquire Now', 'university-theme' ); ?>
					</button>
				</div>
			</div>

			<div class="university-hero__visual">
				<?php if ( '' !== $hero_image_html ) : ?>
					<div class="university-hero__media">
						<?php echo $hero_image_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated by wp_get_attachment_image(). ?>
					</div>
				<?php else : ?>
					<div class="university-hero__media university-hero__media--placeholder" aria-hidden="true"></div>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<section class="university-home-section university-home-about" aria-labelledby="university-about-heading">
		<div class="university-container university-home-about__inner">
			<div class="university-home-about__copy">
				<h2 id="university-about-heading"><?php esc_html_e( 'About the University', 'university-theme' ); ?></h2>
				<p>
					<?php esc_html_e( 'Our academic community brings together teaching staff, researchers, and students across foundational and applied disciplines. Every programme combines structured coursework with collaborative studio, laboratory, or seminar inquiry.', 'university-theme' ); ?>
				</p>
				<p>
					<?php esc_html_e( 'Whether beginning your first degree or advancing into specialist postgraduate study, you can review full curriculum structures, study durations, and entry timelines directly within our programmes directory.', 'university-theme' ); ?>
				</p>
			</div>
			<div class="university-home-about__cta">
				<a
					class="university-btn university-btn--secondary"
					href="<?php echo esc_url( $archive_url ); ?>"
					<?php echo $about_explore_track_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside program_track_attr(). ?>
				>
					<?php esc_html_e( 'Explore All Programmes', 'university-theme' ); ?>
				</a>
			</div>
		</div>
	</section>

	<section class="university-home-section university-home-featured" aria-labelledby="university-featured-heading">
		<div class="university-container">
			<div class="university-home-section__header">
				<div>
					<h2 id="university-featured-heading"><?php esc_html_e( 'Featured Programs', 'university-theme' ); ?></h2>
					<p class="university-home-section__subtitle">
						<?php esc_html_e( 'Discover our current undergraduate and postgraduate degrees.', 'university-theme' ); ?>
					</p>
				</div>
				<a
					class="university-home-section__link"
					href="<?php echo esc_url( $archive_url ); ?>"
					<?php echo $featured_all_track_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside program_track_attr(). ?>
				>
					<?php esc_html_e( 'View All Programs', 'university-theme' ); ?>
					<span aria-hidden="true">&rarr;</span>
				</a>
			</div>

			<?php if ( $featured_query instanceof WP_Query && $featured_query->have_posts() ) : ?>
				<div class="university-program-grid">
					<?php
					while ( $featured_query->have_posts() ) :
						$featured_query->the_post();
						university_render_program_card(
							get_the_ID(),
							array(
								'heading_tag' => 'h3',
							)
						);
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			<?php else : ?>
				<p class="university-program-empty">
					<?php esc_html_e( 'Programmes are being updated. Please check back soon.', 'university-theme' ); ?>
				</p>
			<?php endif; ?>
		</div>
	</section>

	<?php if ( ! is_wp_error( $program_types ) && ! empty( $program_types ) ) : ?>
		<section class="university-home-section university-home-categories" aria-labelledby="university-categories-heading">
			<div class="university-container">
				<div class="university-home-section__header">
					<div>
						<h2 id="university-categories-heading"><?php esc_html_e( 'Study Categories', 'university-theme' ); ?></h2>
						<p class="university-home-section__subtitle">
							<?php esc_html_e( 'Browse programmes by level of study.', 'university-theme' ); ?>
						</p>
					</div>
				</div>

				<div class="university-category-grid">
					<?php foreach ( $program_types as $term ) : ?>
						<?php
						$term_link = get_term_link( $term, 'program-type' );
						if ( is_wp_error( $term_link ) ) {
							continue;
						}

						$term_description = trim( (string) $term->description );
						if ( '' === $term_description ) {
							if ( 'undergraduate' === $term->slug ) {
								$term_description = __( 'Foundational bachelor degree pathways combining core theory with practical coursework.', 'university-theme' );
							} elseif ( 'postgraduate' === $term->slug ) {
								$term_description = __( 'Specialist master and executive programmes focused on advanced research and leadership.', 'university-theme' );
							} else {
								$term_description = __( 'Explore programmes available in this study category.', 'university-theme' );
							}
						}

						$cat_track_attr = function_exists( 'program_track_attr' )
							? program_track_attr(
								'program_filter_click',
								(string) $term->slug,
								'home_categories',
								'category_card',
								array( 'filter' => (string) $term->slug )
							)
							: '';
						?>
						<article class="university-category-card">
							<p class="university-category-card__count">
								<?php
								printf(
									/* translators: %d: Number of published programmes in this category. */
									esc_html( _n( '%d Programme', '%d Programmes', (int) $term->count, 'university-theme' ) ),
									absint( $term->count )
								);
								?>
							</p>
							<h3 class="university-category-card__title">
								<?php echo esc_html( $term->name ); ?>
							</h3>
							<p class="university-category-card__desc">
								<?php echo esc_html( $term_description ); ?>
							</p>
							<a
								class="university-btn university-btn--outline university-category-card__cta"
								href="<?php echo esc_url( $term_link ); ?>"
								<?php echo $cat_track_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside program_track_attr(). ?>
							>
								<?php
								printf(
									/* translators: %s: Category name. */
									esc_html__( 'Explore %s', 'university-theme' ),
									esc_html( $term->name )
								);
								?>
							</a>
						</article>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<section class="university-home-section university-home-benefits" aria-labelledby="university-benefits-heading">
		<div class="university-container">
			<div class="university-home-section__header">
				<div>
					<h2 id="university-benefits-heading"><?php esc_html_e( 'Why Choose Us', 'university-theme' ); ?></h2>
					<p class="university-home-section__subtitle">
						<?php esc_html_e( 'Designed to support clarity, depth, and student progression.', 'university-theme' ); ?>
					</p>
				</div>
			</div>

			<div class="university-benefits-grid">
				<article class="university-benefit-card">
					<h3><?php esc_html_e( 'Structured Curriculum', 'university-theme' ); ?></h3>
					<p><?php esc_html_e( 'Programmes organize core modules, electives, and capstone projects clearly across each academic year.', 'university-theme' ); ?></p>
				</article>
				<article class="university-benefit-card">
					<h3><?php esc_html_e( 'Applied Learning', 'university-theme' ); ?></h3>
					<p><?php esc_html_e( 'Seminars, studio critiques, and laboratory work connect academic theory with real-world problem solving.', 'university-theme' ); ?></p>
				</article>
				<article class="university-benefit-card">
					<h3><?php esc_html_e( 'Flexible Study Routes', 'university-theme' ); ?></h3>
					<p><?php esc_html_e( 'Choose from multi-year undergraduate degrees or intensive postgraduate study tailored to your next step.', 'university-theme' ); ?></p>
				</article>
				<article class="university-benefit-card">
					<h3><?php esc_html_e( 'Direct Admissions Guidance', 'university-theme' ); ?></h3>
					<p><?php esc_html_e( 'Submit a programme enquiry anytime to receive tailored guidance on entry details and timelines.', 'university-theme' ); ?></p>
				</article>
			</div>
		</div>
	</section>

	<section class="university-home-section university-home-cta" aria-labelledby="university-cta-heading">
		<div class="university-container">
			<div class="university-cta-banner">
				<div class="university-cta-banner__copy">
					<h2 id="university-cta-heading"><?php esc_html_e( 'Ready to Find Your Programme?', 'university-theme' ); ?></h2>
					<p><?php esc_html_e( 'Compare all undergraduate and postgraduate degrees or send an enquiry to our admissions team.', 'university-theme' ); ?></p>
				</div>
				<div class="university-cta-banner__actions">
					<a
						class="university-btn university-btn--primary"
						href="<?php echo esc_url( $archive_url ); ?>"
						<?php echo $cta_explore_track_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside program_track_attr(). ?>
					>
						<?php esc_html_e( 'Explore Programs', 'university-theme' ); ?>
					</a>
					<button
						type="button"
						class="university-btn university-btn--secondary"
						data-university-enquire-open
						aria-haspopup="dialog"
						aria-controls="university-lead-modal"
						aria-expanded="false"
						<?php echo $cta_enquire_track_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside program_track_attr(). ?>
					>
						<?php esc_html_e( 'Enquire Now', 'university-theme' ); ?>
					</button>
				</div>
			</div>
		</div>
	</section>

	<?php
	get_template_part(
		'template-parts/modal-lead-form',
		null,
		array(
			'program_id'    => 0,
			'program_title' => '',
		)
	);
	?>
</main>
<?php
get_footer();
