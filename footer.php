<?php
/**
 * Theme footer template.
 *
 * @package University_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$footer_archive_url = get_post_type_archive_link( 'program' );
if ( ! $footer_archive_url ) {
	$footer_archive_url = home_url( '/programmes/' );
}

$footer_terms = function_exists( 'university_get_ordered_program_types' )
	? university_get_ordered_program_types()
	: array();
?>
<footer class="university-site-footer">
	<div class="university-container university-site-footer__inner">
		<p class="university-site-footer__copy">&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?></p>
		<nav class="university-site-footer__nav" aria-label="<?php esc_attr_e( 'Footer navigation', 'university-theme' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'university-theme' ); ?></a>
			<a href="<?php echo esc_url( $footer_archive_url ); ?>"><?php esc_html_e( 'Programmes', 'university-theme' ); ?></a>
			<?php
			if ( ! is_wp_error( $footer_terms ) && ! empty( $footer_terms ) ) :
				foreach ( $footer_terms as $footer_term ) :
					$footer_term_link = get_term_link( $footer_term, 'program-type' );
					if ( is_wp_error( $footer_term_link ) ) {
						continue;
					}
					?>
					<a href="<?php echo esc_url( $footer_term_link ); ?>"><?php echo esc_html( $footer_term->name ); ?></a>
					<?php
				endforeach;
			endif;
			?>
		</nav>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
