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
		<div class="university-program-grid">
			<?php
			while ( have_posts() ) :
				the_post();
				university_render_program_card( get_the_ID() );
			endwhile;
			?>
		</div>
	<?php else : ?>
		<p><?php esc_html_e( 'No programmes found for this category.', 'university-theme' ); ?></p>
	<?php endif; ?>
</main>
<?php
get_footer();
