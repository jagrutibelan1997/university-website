<?php
/**
 * Single template for /programmes/{program-slug}.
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
?>
<main id="primary" class="university-main university-container">
	<?php university_render_program_breadcrumbs(); ?>

	<?php
	while ( have_posts() ) :
		the_post();
		$program_id    = (int) get_the_ID();
		$program_slug  = (string) get_post_field( 'post_name', $program_id );
		$program_title = get_the_title();
		$raw_year      = get_post_meta( $program_id, '_program_academic_year', true );
		$raw_duration  = get_post_meta( $program_id, '_program_duration', true );
		$academic_year = function_exists( 'university_sanitize_program_text_meta' )
			? university_sanitize_program_text_meta( $raw_year )
			: trim( sanitize_text_field( (string) $raw_year ) );
		$duration      = function_exists( 'university_sanitize_program_text_meta' )
			? university_sanitize_program_text_meta( $raw_duration )
			: trim( sanitize_text_field( (string) $raw_duration ) );
		$terms         = get_the_terms( $program_id, 'program-type' );
		$sections      = university_get_program_detail_sections( $program_id );
		$apply_url     = university_get_program_apply_url( $program_id );
		$related_ids   = university_get_related_programs( $program_id, 3 );

		$back_track_attr    = function_exists( 'program_track_attr' )
			? program_track_attr( 'back_to_programmes_click', $program_slug, 'program_detail_navigation', 'back_link', array( 'programSlug' => $program_slug ) )
			: '';
		$apply_track_attr   = function_exists( 'program_track_attr' )
			? program_track_attr( 'apply_now_click', $program_slug, 'program_detail_actions', 'apply_now_link', array( 'programSlug' => $program_slug ) )
			: '';
		$enquire_track_attr = function_exists( 'program_track_attr' )
			? program_track_attr( 'enquire_now_click', $program_slug, 'program_detail_actions', 'enquire_now_button', array( 'programSlug' => $program_slug ) )
			: '';

		$thumbnail_id   = (int) get_post_thumbnail_id( $program_id );
		$thumbnail_html = '';
		if ( $thumbnail_id > 0 && wp_attachment_is_image( $thumbnail_id ) ) {
			$stored_alt     = trim( sanitize_text_field( (string) get_post_meta( $thumbnail_id, '_wp_attachment_image_alt', true ) ) );
			$thumbnail_alt  = '' !== $stored_alt ? $stored_alt : wp_strip_all_tags( $program_title );
			$thumbnail_html = wp_get_attachment_image(
				$thumbnail_id,
				'large',
				false,
				array(
					'class'    => 'university-program-single__img',
					'alt'      => $thumbnail_alt,
					'decoding' => 'async',
				)
			);
		}
		?>
		<article id="post-<?php echo esc_attr( (string) $program_id ); ?>" <?php post_class( 'university-program-single' ); ?>>
			<header class="university-program-single__header">
				<div class="university-program-single__top-nav">
					<a class="university-program-single__back-link" href="<?php echo esc_url( $archive_url ); ?>" <?php echo $back_track_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside program_track_attr(). ?>>
						<span aria-hidden="true">&larr;</span>
						<?php esc_html_e( 'Back to Programmes', 'university-theme' ); ?>
					</a>
				</div>

				<?php if ( is_array( $terms ) && ! empty( $terms ) ) : ?>
					<div class="university-program-single__types">
						<span class="university-program-single__type-label"><?php esc_html_e( 'Programme Type:', 'university-theme' ); ?></span>
						<?php
						foreach ( $terms as $term ) :
							$term_link = get_term_link( $term, 'program-type' );
							if ( is_wp_error( $term_link ) ) {
								continue;
							}
							$type_track_attr = function_exists( 'program_track_attr' )
								? program_track_attr( 'program_type_click', $term->slug, 'program_detail_header', 'program_type_badge', array( 'programSlug' => $program_slug ) )
								: '';
							?>
							<a class="university-program-single__type-badge" href="<?php echo esc_url( $term_link ); ?>" <?php echo $type_track_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside program_track_attr(). ?>>
								<?php echo esc_html( $term->name ); ?>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<h1><?php echo esc_html( $program_title ); ?></h1>

				<?php if ( '' !== $academic_year || '' !== $duration ) : ?>
					<dl class="university-program-single__meta-grid">
						<?php if ( '' !== $academic_year ) : ?>
							<div class="university-program-single__meta-item">
								<dt><?php esc_html_e( 'Academic Year', 'university-theme' ); ?></dt>
								<dd><?php echo esc_html( $academic_year ); ?></dd>
							</div>
						<?php endif; ?>
						<?php if ( '' !== $duration ) : ?>
							<div class="university-program-single__meta-item">
								<dt><?php esc_html_e( 'Duration', 'university-theme' ); ?></dt>
								<dd><?php echo esc_html( $duration ); ?></dd>
							</div>
						<?php endif; ?>
					</dl>
				<?php endif; ?>

				<div class="university-program-single__actions">
					<button
						type="button"
						class="university-btn university-btn--primary"
						data-university-enquire-open
						aria-haspopup="dialog"
						aria-controls="university-lead-modal"
						aria-expanded="false"
						<?php echo $enquire_track_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside program_track_attr(). ?>
					>
						<?php esc_html_e( 'Enquire Now', 'university-theme' ); ?>
					</button>
					<a
						class="university-btn university-btn--outline"
						href="<?php echo esc_url( $apply_url ); ?>"
						data-university-enquire-open
						aria-haspopup="dialog"
						aria-controls="university-lead-modal"
						aria-expanded="false"
						<?php echo $apply_track_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside program_track_attr(). ?>
					>
						<?php esc_html_e( 'Apply Now', 'university-theme' ); ?>
					</a>
				</div>
			</header>

			<?php if ( '' !== $thumbnail_html ) : ?>
				<div class="university-program-single__media">
					<?php echo $thumbnail_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated by wp_get_attachment_image(). ?>
				</div>
			<?php endif; ?>

			<?php if ( '' !== trim( wp_strip_all_tags( (string) get_the_content() ) ) ) : ?>
				<section class="university-program-single__content" aria-labelledby="university-overview-heading">
					<h2 id="university-overview-heading" class="university-program-single__section-heading">
						<?php esc_html_e( 'Programme Overview', 'university-theme' ); ?>
					</h2>
					<div class="university-program-single__prose">
						<?php the_content(); ?>
					</div>
				</section>
			<?php endif; ?>

			<?php if ( ! empty( $sections ) ) : ?>
				<section class="university-program-sections" aria-labelledby="university-sections-heading">
					<h2 id="university-sections-heading" class="university-program-single__section-heading">
						<?php esc_html_e( 'Programme Details', 'university-theme' ); ?>
					</h2>
					<div class="university-program-sections__list">
						<?php foreach ( $sections as $section ) : ?>
							<article class="university-program-section<?php echo ( ! empty( $section['image_id'] ) || '' !== $section['image_url'] ) ? ' has-media' : ''; ?>">
								<div class="university-program-section__body">
									<?php if ( '' !== $section['title'] ) : ?>
										<h3 class="university-program-section__title">
											<?php echo esc_html( $section['title'] ); ?>
										</h3>
									<?php endif; ?>

									<?php if ( '' !== $section['description'] ) : ?>
										<div class="university-program-section__description">
											<?php echo wp_kses_post( wpautop( $section['description'] ) ); ?>
										</div>
									<?php endif; ?>
								</div>

								<?php if ( ! empty( $section['image_id'] ) ) : ?>
									<div class="university-program-section__media">
										<?php
										echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Generated by wp_get_attachment_image().
											(int) $section['image_id'],
											'large',
											false,
											array(
												'class'    => 'university-program-section__img',
												'alt'      => (string) $section['image_alt'],
												'loading'  => 'lazy',
												'decoding' => 'async',
											)
										);
										?>
									</div>
								<?php elseif ( '' !== $section['image_url'] ) : ?>
									<div class="university-program-section__media">
										<img
											class="university-program-section__img"
											src="<?php echo esc_url( $section['image_url'] ); ?>"
											alt="<?php echo esc_attr( (string) $section['image_alt'] ); ?>"
											loading="lazy"
											decoding="async"
										/>
									</div>
								<?php endif; ?>
							</article>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>

			<footer class="university-program-single__footer">
				<a class="university-btn university-btn--secondary" href="<?php echo esc_url( $archive_url ); ?>" <?php echo $back_track_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside program_track_attr(). ?>>
					<?php esc_html_e( 'Back to Programmes', 'university-theme' ); ?>
				</a>
				<div class="university-program-single__footer-actions">
					<a
						class="university-btn university-btn--outline"
						href="<?php echo esc_url( $apply_url ); ?>"
						data-university-enquire-open
						aria-haspopup="dialog"
						aria-controls="university-lead-modal"
						aria-expanded="false"
						<?php echo $apply_track_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside program_track_attr(). ?>
					>
						<?php esc_html_e( 'Apply Now', 'university-theme' ); ?>
					</a>
					<button
						type="button"
						class="university-btn university-btn--primary"
						data-university-enquire-open
						aria-haspopup="dialog"
						aria-controls="university-lead-modal"
						aria-expanded="false"
						<?php echo $enquire_track_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside program_track_attr(). ?>
					>
						<?php esc_html_e( 'Enquire Now', 'university-theme' ); ?>
					</button>
				</div>
			</footer>
		</article>

		<?php if ( ! empty( $related_ids ) ) : ?>
			<section class="university-related-programs" aria-labelledby="university-related-heading">
				<div class="university-related-programs__header">
					<h2 id="university-related-heading"><?php esc_html_e( 'Related Programmes', 'university-theme' ); ?></h2>
					<a class="university-related-programs__all" href="<?php echo esc_url( $archive_url ); ?>">
						<?php esc_html_e( 'View all programmes', 'university-theme' ); ?>
					</a>
				</div>
				<div class="university-program-grid">
					<?php
					foreach ( $related_ids as $related_id ) {
						university_render_program_card(
							$related_id,
							array(
								'heading_tag' => 'h3',
							)
						);
					}
					?>
				</div>
			</section>
		<?php endif; ?>

		<?php
		get_template_part(
			'template-parts/modal-lead-form',
			null,
			array(
				'program_id'    => $program_id,
				'program_title' => $program_title,
			)
		);
		?>
	<?php endwhile; ?>
</main>
<?php
get_footer();
