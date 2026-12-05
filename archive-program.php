<?php
/**
 * Archive template for /programmes and program-type taxonomy routes.
 *
 * @package University_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$current_term = is_tax( 'program-type' ) ? get_queried_object() : null;
$is_term_view = ( $current_term instanceof WP_Term );
$archive_url  = get_post_type_archive_link( 'program' );
if ( ! $archive_url ) {
	$archive_url = home_url( '/programmes/' );
}

$heading = $is_term_view
	? sprintf(
		/* translators: %s: Program type term name. */
		__( '%s Programmes', 'university-theme' ),
		$current_term->name
	)
	: __( 'Programmes', 'university-theme' );

$program_types = get_terms(
	array(
		'taxonomy'   => 'program-type',
		'hide_empty' => false,
		'orderby'    => 'name',
		'order'      => 'ASC',
	)
);
?>
<main id="primary" class="university-main university-container">
	<?php university_render_program_breadcrumbs(); ?>

	<header class="university-archive-header">
		<h1><?php echo esc_html( $heading ); ?></h1>
		<?php if ( $is_term_view && '' !== trim( (string) $current_term->description ) ) : ?>
			<p><?php echo esc_html( $current_term->description ); ?></p>
		<?php endif; ?>

		<nav class="university-route-nav" aria-label="<?php esc_attr_e( 'Programme categories', 'university-theme' ); ?>">
			<a
				href="<?php echo esc_url( $archive_url ); ?>"
				<?php echo ! $is_term_view ? 'aria-current="page"' : ''; ?>
			>
				<?php esc_html_e( 'All Programmes', 'university-theme' ); ?>
			</a>
			<?php if ( ! is_wp_error( $program_types ) && ! empty( $program_types ) ) : ?>
				<?php foreach ( $program_types as $term ) : ?>
					<?php
					$term_link = get_term_link( $term, 'program-type' );
					if ( is_wp_error( $term_link ) ) {
						continue;
					}
					$is_current = $is_term_view && ( (int) $current_term->term_id === (int) $term->term_id );
					?>
					<a
						href="<?php echo esc_url( $term_link ); ?>"
						<?php echo $is_current ? 'aria-current="page"' : ''; ?>
					>
						<?php echo esc_html( $term->name ); ?>
					</a>
				<?php endforeach; ?>
			<?php endif; ?>
		</nav>
	</header>

	<?php if ( have_posts() ) : ?>
		<ul class="university-program-list">
			<?php
			while ( have_posts() ) :
				the_post();
				$program_id    = get_the_ID();
				$academic_year = get_post_meta( $program_id, '_program_academic_year', true );
				$duration      = get_post_meta( $program_id, '_program_duration', true );
				$terms         = get_the_terms( $program_id, 'program-type' );
				$term_names    = ( is_array( $terms ) && ! empty( $terms ) )
					? wp_list_pluck( $terms, 'name' )
					: array();
				?>
				<li class="university-program-list__item">
					<article id="post-<?php echo esc_attr( (string) $program_id ); ?>" <?php post_class(); ?>>
						<h2>
							<a href="<?php echo esc_url( get_permalink() ); ?>">
								<?php the_title(); ?>
							</a>
						</h2>
						<p class="university-program-list__meta">
							<?php if ( ! empty( $term_names ) ) : ?>
								<span><?php echo esc_html( implode( ', ', $term_names ) ); ?></span>
							<?php endif; ?>
							<?php if ( '' !== (string) $academic_year ) : ?>
								<span>
									<?php
									printf(
										/* translators: %s: Academic year. */
										esc_html__( 'Academic Year: %s', 'university-theme' ),
										esc_html( (string) $academic_year )
									);
									?>
								</span>
							<?php endif; ?>
							<?php if ( '' !== (string) $duration ) : ?>
								<span>
									<?php
									printf(
										/* translators: %s: Program duration. */
										esc_html__( 'Duration: %s', 'university-theme' ),
										esc_html( (string) $duration )
									);
									?>
								</span>
							<?php endif; ?>
						</p>
						<?php the_excerpt(); ?>
					</article>
				</li>
			<?php endwhile; ?>
		</ul>
	<?php else : ?>
		<p><?php esc_html_e( 'No programmes found for this category.', 'university-theme' ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();
