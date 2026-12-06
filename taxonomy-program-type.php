<?php
/**
 * Taxonomy template for program-type terms, delegating to the program archive template.
 *
 * @package University_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require get_template_directory() . '/archive-program.php';
