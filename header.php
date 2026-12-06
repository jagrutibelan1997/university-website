<?php
/**
 * Theme header template.
 *
 * @package University_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$programmes_url = get_post_type_archive_link( 'program' );
if ( ! $programmes_url ) {
	$programmes_url = home_url( '/programmes/' );
}
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="university-site-header">
	<div class="university-container">
		<a class="university-site-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<?php bloginfo( 'name' ); ?>
		</a>
		<nav class="university-site-nav" aria-label="<?php esc_attr_e( 'Primary navigation', 'university-theme' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"<?php echo is_front_page() ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Home', 'university-theme' ); ?></a>
			<a href="<?php echo esc_url( $programmes_url ); ?>"<?php echo ( is_post_type_archive( 'program' ) || is_tax( 'program-type' ) || is_singular( 'program' ) ) ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Programmes', 'university-theme' ); ?></a>
		</nav>
	</div>
</header>
