<?php
/**
 * Idempotent sample data seeder for Programs and Program Types.
 *
 * @package University_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the sample program definitions (5 Undergraduate, 5 Postgraduate).
 *
 * @return array<int, array<string, string>>
 */
function university_get_sample_programs_data() {
	return array(
		array(
			'slug'          => 'bsc-computer-science',
			'title'         => 'BSc (Hons) Computer Science',
			'program_type'  => 'undergraduate',
			'academic_year' => '2025-26',
			'duration'      => '3 Years',
			'image_file'    => 'book-image.webp',
			'description'   => '<p>Build a strong foundation in algorithms, software architecture, distributed systems, and artificial intelligence through hands-on laboratory projects and industry-aligned coursework.</p><p>Students graduate with practical experience in full-stack engineering, cloud infrastructure, and collaborative software delivery.</p>',
		),
		array(
			'slug'          => 'ba-english-literature',
			'title'         => 'BA (Hons) English Literature',
			'program_type'  => 'undergraduate',
			'academic_year' => '2025-26',
			'duration'      => '3 Years',
			'image_file'    => 'typewriter.webp',
			'description'   => '<p>Explore classical and contemporary literature, critical theory, and creative writing across global literary traditions in seminar-led cohorts.</p><p>Develop advanced analytical, editorial, and research skills suited to publishing, communications, education, and cultural leadership.</p>',
		),
		array(
			'slug'          => 'ba-history-classical-studies',
			'title'         => 'BA (Hons) History and Classical Studies',
			'program_type'  => 'undergraduate',
			'academic_year' => '2025-26',
			'duration'      => '3 Years',
			'image_file'    => 'parthenon-square.webp',
			'description'   => '<p>Examine ancient Mediterranean civilizations alongside modern global history using primary archival sources, material culture, and historiographical debate.</p><p>Core modules build rigorous critical inquiry and independent dissertation research.</p>',
		),
		array(
			'slug'          => 'bsc-biological-sciences',
			'title'         => 'BSc (Hons) Biological Sciences',
			'program_type'  => 'undergraduate',
			'academic_year' => '2025-26',
			'duration'      => '3 Years',
			'image_file'    => 'botany-flowers.webp',
			'description'   => '<p>Investigate cellular biology, genetics, ecology, and plant sciences through modern laboratory experimentation and field research.</p><p>Optional final-year specializations prepare graduates for biotechnology, environmental conservation, and biomedical research.</p>',
		),
		array(
			'slug'          => 'beng-civil-environmental-engineering',
			'title'         => 'BEng (Hons) Civil and Environmental Engineering',
			'program_type'  => 'undergraduate',
			'academic_year' => '2025-26',
			'duration'      => '4 Years',
			'image_file'    => 'location.webp',
			'description'   => '<p>Design resilient urban infrastructure, sustainable water systems, and low-carbon structures guided by practicing chartered engineers.</p><p>Includes an integrated design studio and site engineering placement year.</p>',
		),
		array(
			'slug'          => 'msc-data-science-ai',
			'title'         => 'MSc Data Science and Artificial Intelligence',
			'program_type'  => 'postgraduate',
			'academic_year' => '2025-26',
			'duration'      => '1 Year',
			'image_file'    => 'book-image-landing.webp',
			'description'   => '<p>Master statistical modeling, machine learning, deep neural architectures, and ethical AI governance with real-world datasets.</p><p>Culminates in an applied research dissertation addressing complex analytical challenges.</p>',
		),
		array(
			'slug'          => 'ma-digital-media-journalism',
			'title'         => 'MA Digital Media and Journalism',
			'program_type'  => 'postgraduate',
			'academic_year' => '2025-26',
			'duration'      => '1 Year',
			'image_file'    => 'hero-podcast.webp',
			'description'   => '<p>Develop multimedia storytelling, investigative reporting, audio production, and digital newsroom leadership skills in studio-based workshops.</p><p>Graduates produce broadcast-ready portfolios across audio, video, and interactive formats.</p>',
		),
		array(
			'slug'          => 'msc-public-health-practice',
			'title'         => 'MSc Public Health and Clinical Practice',
			'program_type'  => 'postgraduate',
			'academic_year' => '2025-26',
			'duration'      => '2 Years',
			'image_file'    => 'nurse.webp',
			'description'   => '<p>Advance epidemiology, health policy, and evidence-based community healthcare delivery for current and aspiring clinical leaders.</p><p>Combines interdisciplinary seminars with applied health-systems evaluation.</p>',
		),
		array(
			'slug'          => 'ma-archaeology-heritage',
			'title'         => 'MA Archaeology and Heritage Management',
			'program_type'  => 'postgraduate',
			'academic_year' => '2025-26',
			'duration'      => '1 Year',
			'image_file'    => 'ruins-image.webp',
			'description'   => '<p>Study archaeological fieldwork methodology, digital heritage preservation, museum curation, and international conservation policy.</p><p>Includes supervised site assessment and heritage consultancy case studies.</p>',
		),
		array(
			'slug'          => 'mba-global-business-leadership',
			'title'         => 'MBA Global Business Leadership',
			'program_type'  => 'postgraduate',
			'academic_year' => '2025-26',
			'duration'      => '2 Years',
			'image_file'    => 'services-subscriber-photo.webp',
			'description'   => '<p>Strengthen strategic decision-making, corporate finance, organizational transformation, and international market strategy.</p><p>Designed for experienced professionals preparing for executive leadership roles.</p>',
		),
	);
}

/**
 * Import a bundled local WordPress image asset into the Media Library idempotently.
 *
 * @param string $filename Image filename inside the local twentytwentyfive assets directory.
 * @param string $title    Human-readable title for the attachment.
 * @return int Attachment ID, or 0 if unavailable.
 */
function university_import_local_program_image( $filename, $title ) {
	$filename = sanitize_file_name( $filename );
	if ( empty( $filename ) ) {
		return 0;
	}

	$existing = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_university_seed_asset',
			'meta_value'     => $filename,
		)
	);

	if ( ! empty( $existing ) ) {
		return (int) $existing[0];
	}

	$source_path = trailingslashit( get_theme_root() ) . 'twentytwentyfive/assets/images/' . $filename;
	if ( ! file_exists( $source_path ) || ! is_readable( $source_path ) ) {
		return 0;
	}

	$contents = file_get_contents( $source_path );
	if ( false === $contents ) {
		return 0;
	}

	$upload = wp_upload_bits( 'university-program-' . $filename, null, $contents );
	if ( ! empty( $upload['error'] ) || empty( $upload['file'] ) ) {
		return 0;
	}

	$filetype = wp_check_filetype( $upload['file'], null );
	$mime     = ! empty( $filetype['type'] ) ? $filetype['type'] : 'image/webp';

	$attachment_id = wp_insert_attachment(
		array(
			'guid'           => $upload['url'],
			'post_mime_type' => $mime,
			'post_title'     => sanitize_text_field( $title ),
			'post_content'   => '',
			'post_status'    => 'inherit',
		),
		$upload['file']
	);

	if ( is_wp_error( $attachment_id ) || ! $attachment_id ) {
		return 0;
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';
	$metadata = wp_generate_attachment_metadata( $attachment_id, $upload['file'] );
	if ( ! is_wp_error( $metadata ) && is_array( $metadata ) ) {
		wp_update_attachment_metadata( $attachment_id, $metadata );
	}

	update_post_meta( $attachment_id, '_university_seed_asset', $filename );
	update_post_meta( $attachment_id, '_wp_attachment_image_alt', sanitize_text_field( $title ) );

	return (int) $attachment_id;
}

/**
 * Find an existing seeded program by seed key or slug.
 *
 * @param string $slug Program post slug / seed key.
 * @return int Post ID if found, 0 otherwise.
 */
function university_find_seeded_program( $slug ) {
	$by_meta = get_posts(
		array(
			'post_type'      => 'program',
			'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_university_seed_key',
			'meta_value'     => $slug,
		)
	);

	if ( ! empty( $by_meta ) ) {
		return (int) $by_meta[0];
	}

	$by_slug = get_posts(
		array(
			'name'           => $slug,
			'post_type'      => 'program',
			'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);

	if ( ! empty( $by_slug ) ) {
		return (int) $by_slug[0];
	}

	return 0;
}

/**
 * Safely migrate legacy unprefixed program meta keys to the Task 3 prefixed keys.
 *
 * Old keys are only removed after the new key is confirmed to be persisted with
 * a non-empty value.
 *
 * @param int                  $post_id Program post ID.
 * @param array<string, mixed> $item    Optional sample program definition for fallback defaults.
 * @return bool True if any metadata was written or legacy metadata cleaned up, false otherwise.
 */
function university_migrate_program_metadata( $post_id, $item = array() ) {
	$key_map = array(
		'program_academic_year' => array(
			'new_key'  => '_program_academic_year',
			'fallback' => isset( $item['academic_year'] ) ? $item['academic_year'] : '',
		),
		'program_duration'      => array(
			'new_key'  => '_program_duration',
			'fallback' => isset( $item['duration'] ) ? $item['duration'] : '',
		),
	);

	$changed = false;

	foreach ( $key_map as $old_key => $config ) {
		$new_key     = $config['new_key'];
		$has_new     = metadata_exists( 'post', $post_id, $new_key );
		$current_new = $has_new ? get_post_meta( $post_id, $new_key, true ) : '';
		$has_old     = metadata_exists( 'post', $post_id, $old_key );
		$old_value   = $has_old ? get_post_meta( $post_id, $old_key, true ) : '';

		if ( '' === $current_new ) {
			$source_value = '' !== $old_value ? $old_value : $config['fallback'];
			$sanitized    = sanitize_text_field( (string) $source_value );

			if ( '' !== $sanitized ) {
				update_post_meta( $post_id, $new_key, $sanitized );
				$changed = true;
			}
		}

		// Verify the new meta key is persisted and non-empty before removing the old key.
		$verified_new = get_post_meta( $post_id, $new_key, true );
		if ( $has_old && metadata_exists( 'post', $post_id, $new_key ) && '' !== $verified_new ) {
			delete_post_meta( $post_id, $old_key );
			$changed = true;
		}
	}

	return $changed;
}

/**
 * Seed the two program-type terms and 10 sample programs idempotently.
 *
 * @return array<string, mixed> Summary counts and any missing assets.
 */
function university_seed_programs() {
	$summary = array(
		'terms_ensured'     => 0,
		'programs_created'  => 0,
		'programs_skipped'  => 0,
		'programs_migrated' => 0,
		'missing_images'    => array(),
		'errors'            => array(),
	);

	if ( ! post_type_exists( 'program' ) ) {
		university_register_program_post_type();
	}

	if ( ! taxonomy_exists( 'program-type' ) ) {
		university_register_program_type_taxonomy();
	}

	$term_ids                 = university_ensure_program_type_terms();
	$summary['terms_ensured'] = count( $term_ids );

	foreach ( university_get_sample_programs_data() as $item ) {
		$slug        = sanitize_title( $item['slug'] );
		$existing_id = university_find_seeded_program( $slug );

		if ( $existing_id > 0 ) {
			if ( university_migrate_program_metadata( $existing_id, $item ) ) {
				++$summary['programs_migrated'];
			}
			++$summary['programs_skipped'];
			continue;
		}

		$post_id = wp_insert_post(
			array(
				'post_type'    => 'program',
				'post_status'  => 'publish',
				'post_name'    => $slug,
				'post_title'   => sanitize_text_field( $item['title'] ),
				'post_content' => wp_kses_post( $item['description'] ),
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			$summary['errors'][] = $slug . ': ' . $post_id->get_error_message();
			continue;
		}

		$term_slug = sanitize_title( $item['program_type'] );
		if ( isset( $term_ids[ $term_slug ] ) ) {
			wp_set_object_terms( $post_id, array( (int) $term_ids[ $term_slug ] ), 'program-type', false );
		}

		update_post_meta( $post_id, '_program_academic_year', sanitize_text_field( $item['academic_year'] ) );
		update_post_meta( $post_id, '_program_duration', sanitize_text_field( $item['duration'] ) );
		update_post_meta( $post_id, '_university_seed_key', $slug );

		$attachment_id = university_import_local_program_image( $item['image_file'], $item['title'] );
		if ( $attachment_id > 0 ) {
			set_post_thumbnail( $post_id, $attachment_id );
		} else {
			$summary['missing_images'][] = $item['image_file'];
		}

		++$summary['programs_created'];
	}

	return $summary;
}

/**
 * Register a Tools -> Seed Programs admin page so seeding can also run from WP Admin.
 *
 * @return void
 */
function university_register_seeder_admin_page() {
	add_management_page(
		__( 'Seed Programs', 'university-theme' ),
		__( 'Seed Programs', 'university-theme' ),
		'manage_options',
		'university-seed-programs',
		'university_render_seeder_admin_page'
	);
}
add_action( 'admin_menu', 'university_register_seeder_admin_page' );

/**
 * Render and handle the Tools -> Seed Programs admin page.
 *
 * @return void
 */
function university_render_seeder_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have permission to access this page.', 'university-theme' ) );
	}

	$summary = null;

	if ( isset( $_POST['university_run_seeder'] ) ) {
		check_admin_referer( 'university_seed_programs_action', 'university_seed_programs_nonce' );
		$summary = university_seed_programs();
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Seed Sample Programs', 'university-theme' ); ?></h1>
		<p><?php esc_html_e( 'Creates the Undergraduate and Postgraduate terms plus 10 sample programs (5 per type) without duplicating existing seeded records.', 'university-theme' ); ?></p>

		<?php if ( is_array( $summary ) ) : ?>
			<div class="notice notice-success is-dismissible">
				<p>
					<?php
					printf(
						/* translators: 1: terms count, 2: created count, 3: skipped count, 4: migrated count */
						esc_html__( 'Seeder complete. Terms ensured: %1$d, Programs created: %2$d, Existing skipped: %3$d, Metadata migrated: %4$d.', 'university-theme' ),
						absint( $summary['terms_ensured'] ),
						absint( $summary['programs_created'] ),
						absint( $summary['programs_skipped'] ),
						absint( $summary['programs_migrated'] )
					);
					?>
				</p>
			</div>
		<?php endif; ?>

		<form method="post">
			<?php wp_nonce_field( 'university_seed_programs_action', 'university_seed_programs_nonce' ); ?>
			<?php submit_button( __( 'Run Programs Seeder', 'university-theme' ), 'primary', 'university_run_seeder' ); ?>
		</form>
	</div>
	<?php
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'university seed-programs',
		function () {
			$summary = university_seed_programs();

			if ( ! empty( $summary['errors'] ) ) {
				foreach ( $summary['errors'] as $error ) {
					WP_CLI::warning( $error );
				}
			}

			if ( ! empty( $summary['missing_images'] ) ) {
				WP_CLI::warning( 'Missing local images: ' . implode( ', ', $summary['missing_images'] ) );
			}

			WP_CLI::success(
				sprintf(
					'Terms ensured: %d | Programs created: %d | Programs skipped: %d | Metadata migrated: %d',
					$summary['terms_ensured'],
					$summary['programs_created'],
					$summary['programs_skipped'],
					$summary['programs_migrated']
				)
			);
		}
	);
}
