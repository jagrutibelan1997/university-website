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
		$program_id    = get_the_ID();
		$academic_year = get_post_meta( $program_id, '_program_academic_year', true );
		$duration      = get_post_meta( $program_id, '_program_duration', true );
		$terms         = get_the_terms( $program_id, 'program-type' );
		?>
		<article id="post-<?php echo esc_attr( (string) $program_id ); ?>" <?php post_class( 'university-program-single' ); ?>>
			<header class="university-program-single__header">
				<h1><?php the_title(); ?></h1>

				<div class="university-program-single__meta">
					<?php if ( is_array( $terms ) && ! empty( $terms ) ) : ?>
						<p>
							<?php esc_html_e( 'Programme Type:', 'university-theme' ); ?>
							<?php
							$term_links = array();
							foreach ( $terms as $term ) {
								$term_link = get_term_link( $term, 'program-type' );
								if ( ! is_wp_error( $term_link ) ) {
									$term_links[] = '<a href="' . esc_url( $term_link ) . '">' . esc_html( $term->name ) . '</a>';
								}
							}
							echo wp_kses_post( implode( ', ', $term_links ) );
							?>
						</p>
					<?php endif; ?>

					<?php if ( '' !== (string) $academic_year ) : ?>
						<p>
							<?php
							printf(
								/* translators: %s: Academic year. */
								esc_html__( 'Academic Year: %s', 'university-theme' ),
								esc_html( (string) $academic_year )
							);
							?>
						</p>
					<?php endif; ?>

					<?php if ( '' !== (string) $duration ) : ?>
						<p>
							<?php
							printf(
								/* translators: %s: Program duration. */
								esc_html__( 'Duration: %s', 'university-theme' ),
								esc_html( (string) $duration )
							);
							?>
						</p>
					<?php endif; ?>
				</div>
			</header>

			<?php if ( has_post_thumbnail() ) : ?>
				<div class="university-program-single__media">
					<?php the_post_thumbnail( 'large' ); ?>
				</div>
			<?php endif; ?>

			<div class="university-program-single__content">
				<?php the_content(); ?>
			</div>

			<p class="university-program-single__back">
				<a href="<?php echo esc_url( $archive_url ); ?>">
					<?php esc_html_e( 'Back to all programmes', 'university-theme' ); ?>
				</a>
			</p>
		</article>
	<?php endwhile; ?>
</main>
<?php
get_footer();
