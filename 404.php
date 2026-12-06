<?php
/**
 * 404 Not Found template.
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

	<section class="university-error-404">
		<h1><?php esc_html_e( 'Page Not Found', 'university-theme' ); ?></h1>
		<p><?php esc_html_e( 'The page or programme you requested could not be found.', 'university-theme' ); ?></p>
		<p>
			<a href="<?php echo esc_url( $archive_url ); ?>"><?php esc_html_e( 'Browse all programmes', 'university-theme' ); ?></a>
			&middot;
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Return home', 'university-theme' ); ?></a>
		</p>
	</section>
</main>
<?php
get_footer();
