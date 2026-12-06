<?php
/**
 * Program custom meta registration, REST callbacks, and React metabox integration.
 *
 * @package University_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Authorization callback for program post meta.
 *
 * @param bool   $allowed   Whether the user can add the post meta.
 * @param string $meta_key  The meta key.
 * @param int    $object_id Post ID.
 * @return bool
 */
function university_program_meta_auth_callback( $allowed, $meta_key, $object_id ) {
	return current_user_can( 'edit_post', (int) $object_id );
}

/**
 * Sanitize scalar text metadata for a program.
 *
 * @param mixed $value Raw meta value.
 * @return string
 */
function university_sanitize_program_text_meta( $value ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}

	return trim( sanitize_text_field( (string) $value ) );
}

/**
 * Validate a required scalar text meta value.
 *
 * @param mixed  $value Value to validate.
 * @param string $label Human-readable field label for error messages.
 * @return true|WP_Error
 */
function university_validate_required_program_text( $value, $label ) {
	$sanitized = university_sanitize_program_text_meta( $value );

	if ( '' === $sanitized ) {
		return new WP_Error(
			'university_invalid_program_meta',
			sprintf(
				/* translators: %s: Field label. */
				__( '%s is required.', 'university-theme' ),
				$label
			),
			array( 'status' => 400 )
		);
	}

	if ( mb_strlen( $sanitized ) > 100 ) {
		return new WP_Error(
			'university_invalid_program_meta_length',
			sprintf(
				/* translators: %s: Field label. */
				__( '%s must be 100 characters or fewer.', 'university-theme' ),
				$label
			),
			array( 'status' => 400 )
		);
	}

	return true;
}

/**
 * Sanitize the _program_content_sections repeater array.
 *
 * @param mixed $sections Raw content sections array.
 * @return array<int, array<string, mixed>>
 */
function university_sanitize_program_content_sections( $sections ) {
	if ( ! is_array( $sections ) ) {
		return array();
	}

	$sanitized = array();

	foreach ( $sections as $section ) {
		if ( ! is_array( $section ) ) {
			continue;
		}

		$title = isset( $section['title'] ) && is_scalar( $section['title'] )
			? trim( sanitize_text_field( (string) $section['title'] ) )
			: '';

		$description = isset( $section['description'] ) && is_scalar( $section['description'] )
			? trim( wp_kses_post( (string) $section['description'] ) )
			: '';

		$image_id = isset( $section['image_id'] ) ? absint( $section['image_id'] ) : 0;
		if ( $image_id > 0 && 'attachment' !== get_post_type( $image_id ) ) {
			$image_id = 0;
		}

		$image_url = '';
		if ( $image_id > 0 ) {
			$resolved_url = wp_get_attachment_image_url( $image_id, 'medium' );
			if ( ! $resolved_url ) {
				$resolved_url = wp_get_attachment_url( $image_id );
			}
			if ( $resolved_url ) {
				$image_url = esc_url_raw( $resolved_url );
			}
		} elseif ( isset( $section['image_url'] ) && is_scalar( $section['image_url'] ) ) {
			$image_url = esc_url_raw( trim( (string) $section['image_url'] ) );
		}

		if ( '' === $title && '' === $description && 0 === $image_id && '' === $image_url ) {
			continue;
		}

		$sanitized[] = array(
			'title'       => $title,
			'description' => $description,
			'image_id'    => $image_id,
			'image_url'   => $image_url,
		);
	}

	return array_values( $sanitized );
}

/**
 * Validate the _program_content_sections repeater array.
 *
 * @param mixed $sections Raw sections payload.
 * @return true|WP_Error
 */
function university_validate_program_content_sections( $sections ) {
	if ( ! is_array( $sections ) ) {
		return new WP_Error(
			'university_invalid_program_sections',
			__( 'Content sections must be an array.', 'university-theme' ),
			array( 'status' => 400 )
		);
	}

	foreach ( $sections as $index => $section ) {
		if ( ! is_array( $section ) ) {
			return new WP_Error(
				'university_invalid_program_section_item',
				sprintf(
					/* translators: %d: 1-based section index. */
					__( 'Content section %d must be an object.', 'university-theme' ),
					$index + 1
				),
				array( 'status' => 400 )
			);
		}

		$title = isset( $section['title'] ) && is_scalar( $section['title'] )
			? trim( sanitize_text_field( (string) $section['title'] ) )
			: '';

		$description = isset( $section['description'] ) && is_scalar( $section['description'] )
			? trim( wp_kses_post( (string) $section['description'] ) )
			: '';

		if ( '' === $title ) {
			return new WP_Error(
				'university_missing_section_title',
				sprintf(
					/* translators: %d: 1-based section index. */
					__( 'Content section %d requires a title.', 'university-theme' ),
					$index + 1
				),
				array( 'status' => 400 )
			);
		}

		if ( '' === $description ) {
			return new WP_Error(
				'university_missing_section_description',
				sprintf(
					/* translators: %d: 1-based section index. */
					__( 'Content section %d requires a description.', 'university-theme' ),
					$index + 1
				),
				array( 'status' => 400 )
			);
		}
	}

	return true;
}

/**
 * Register program metadata with REST API support and sanitization/auth callbacks.
 *
 * @return void
 */
function university_register_program_meta_fields() {
	register_post_meta(
		'program',
		'_program_academic_year',
		array(
			'type'              => 'string',
			'description'       => __( 'Academic year for the program.', 'university-theme' ),
			'single'            => true,
			'default'           => '',
			'sanitize_callback' => 'university_sanitize_program_text_meta',
			'auth_callback'     => 'university_program_meta_auth_callback',
			'show_in_rest'      => array(
				'schema' => array(
					'type'      => 'string',
					'maxLength' => 100,
					'default'   => '',
				),
			),
		)
	);

	register_post_meta(
		'program',
		'_program_duration',
		array(
			'type'              => 'string',
			'description'       => __( 'Duration of the program.', 'university-theme' ),
			'single'            => true,
			'default'           => '',
			'sanitize_callback' => 'university_sanitize_program_text_meta',
			'auth_callback'     => 'university_program_meta_auth_callback',
			'show_in_rest'      => array(
				'schema' => array(
					'type'      => 'string',
					'maxLength' => 100,
					'default'   => '',
				),
			),
		)
	);

	register_post_meta(
		'program',
		'_program_content_sections',
		array(
			'type'              => 'array',
			'description'       => __( 'Repeatable content sections for the program.', 'university-theme' ),
			'single'            => true,
			'default'           => array(),
			'sanitize_callback' => 'university_sanitize_program_content_sections',
			'auth_callback'     => 'university_program_meta_auth_callback',
			'show_in_rest'      => array(
				'schema' => array(
					'type'    => 'array',
					'default' => array(),
					'items'   => array(
						'type'                 => 'object',
						'additionalProperties' => false,
						'properties'           => array(
							'title'       => array(
								'type'      => 'string',
								'minLength' => 1,
								'maxLength' => 255,
							),
							'description' => array(
								'type'      => 'string',
								'minLength' => 1,
							),
							'image_id'    => array(
								'type'    => 'integer',
								'minimum' => 0,
								'default' => 0,
							),
							'image_url'   => array(
								'type'    => 'string',
								'default' => '',
							),
						),
						'required'             => array( 'title', 'description' ),
					),
				),
			),
		)
	);
}
add_action( 'init', 'university_register_program_meta_fields' );

/**
 * Validate program meta values when submitted through the REST API.
 *
 * @param stdClass        $prepared_post Post object prepared for insertion.
 * @param WP_REST_Request $request       Current REST request.
 * @return stdClass|WP_Error
 */
function university_validate_program_rest_meta( $prepared_post, $request ) {
	$meta = $request->get_param( 'meta' );
	if ( ! is_array( $meta ) ) {
		return $prepared_post;
	}

	if ( array_key_exists( '_program_academic_year', $meta ) ) {
		$check = university_validate_required_program_text(
			$meta['_program_academic_year'],
			__( 'Academic Year', 'university-theme' )
		);
		if ( is_wp_error( $check ) ) {
			return $check;
		}
	}

	if ( array_key_exists( '_program_duration', $meta ) ) {
		$check = university_validate_required_program_text(
			$meta['_program_duration'],
			__( 'Duration', 'university-theme' )
		);
		if ( is_wp_error( $check ) ) {
			return $check;
		}
	}

	if ( array_key_exists( '_program_content_sections', $meta ) ) {
		$check = university_validate_program_content_sections( $meta['_program_content_sections'] );
		if ( is_wp_error( $check ) ) {
			return $check;
		}
	}

	return $prepared_post;
}
add_filter( 'rest_pre_insert_program', 'university_validate_program_rest_meta', 10, 2 );

/**
 * Register the Program Details & Content Sections meta box on the Program edit screen.
 *
 * @return void
 */
function university_register_program_meta_box() {
	add_meta_box(
		'university_program_details',
		__( 'Program Details & Content Sections', 'university-theme' ),
		'university_render_program_meta_box',
		'program',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes_program', 'university_register_program_meta_box' );

/**
 * Render the React mount container and nonce field for the Program meta box.
 *
 * @param WP_Post $post Current post object.
 * @return void
 */
function university_render_program_meta_box( $post ) {
	wp_nonce_field( 'university_save_program_meta', 'university_program_meta_nonce' );

	$academic_year = university_sanitize_program_text_meta(
		get_post_meta( $post->ID, '_program_academic_year', true )
	);
	$duration      = university_sanitize_program_text_meta(
		get_post_meta( $post->ID, '_program_duration', true )
	);
	$sections      = university_sanitize_program_content_sections(
		get_post_meta( $post->ID, '_program_content_sections', true )
	);

	$initial_data = array(
		'academic_year'    => $academic_year,
		'duration'         => $duration,
		'content_sections' => $sections,
	);

	$transient_key = 'university_program_meta_errors_' . get_current_user_id() . '_' . $post->ID;
	$saved_errors  = get_transient( $transient_key );
	if ( is_array( $saved_errors ) && ! empty( $saved_errors ) ) {
		delete_transient( $transient_key );
		echo '<div class="university-pm-server-errors" role="alert">';
		echo '<p><strong>' . esc_html__( 'Program details were not saved due to validation errors:', 'university-theme' ) . '</strong></p>';
		echo '<ul>';
		foreach ( $saved_errors as $message ) {
			echo '<li>' . esc_html( $message ) . '</li>';
		}
		echo '</ul>';
		echo '</div>';
	}

	$encoded_data = wp_json_encode( $initial_data );
	if ( false === $encoded_data ) {
		$encoded_data = '{"academic_year":"","duration":"","content_sections":[]}';
	}
	?>
	<div
		id="university-program-meta-root"
		data-initial-meta="<?php echo esc_attr( $encoded_data ); ?>"
	></div>
	<input
		type="hidden"
		id="university-program-meta-payload"
		name="university_program_meta_payload"
		value="<?php echo esc_attr( $encoded_data ); ?>"
	/>
	<noscript>
		<p><?php esc_html_e( 'JavaScript is required to edit Program Details & Content Sections.', 'university-theme' ); ?></p>
	</noscript>
	<?php
}

/**
 * Validate, sanitize, and persist Program meta fields on post save.
 *
 * @param int $post_id Program post ID.
 * @return void
 */
function university_save_program_meta( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}

	if ( ! isset( $_POST['university_program_meta_nonce'] ) ) {
		return;
	}

	$nonce = sanitize_text_field( wp_unslash( $_POST['university_program_meta_nonce'] ) );
	if ( ! wp_verify_nonce( $nonce, 'university_save_program_meta' ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	if ( ! isset( $_POST['university_program_meta_payload'] ) ) {
		return;
	}

	$raw_json = wp_unslash( $_POST['university_program_meta_payload'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON payload is decoded and each field is validated/sanitized below.
	if ( ! is_string( $raw_json ) ) {
		return;
	}

	$payload = json_decode( $raw_json, true );
	if ( ! is_array( $payload ) || JSON_ERROR_NONE !== json_last_error() ) {
		return;
	}

	$academic_year = isset( $payload['academic_year'] ) ? university_sanitize_program_text_meta( $payload['academic_year'] ) : '';
	$duration      = isset( $payload['duration'] ) ? university_sanitize_program_text_meta( $payload['duration'] ) : '';
	$raw_sections  = isset( $payload['content_sections'] ) ? $payload['content_sections'] : array();

	$errors = array();

	$year_check = university_validate_required_program_text( $academic_year, __( 'Academic Year', 'university-theme' ) );
	if ( is_wp_error( $year_check ) ) {
		$errors[] = $year_check->get_error_message();
	}

	$duration_check = university_validate_required_program_text( $duration, __( 'Duration', 'university-theme' ) );
	if ( is_wp_error( $duration_check ) ) {
		$errors[] = $duration_check->get_error_message();
	}

	$sections_check = university_validate_program_content_sections( $raw_sections );
	if ( is_wp_error( $sections_check ) ) {
		$errors[] = $sections_check->get_error_message();
	}

	$transient_key = 'university_program_meta_errors_' . get_current_user_id() . '_' . $post_id;

	if ( ! empty( $errors ) ) {
		set_transient( $transient_key, $errors, 60 );
		return;
	}

	delete_transient( $transient_key );

	update_post_meta( $post_id, '_program_academic_year', $academic_year );
	update_post_meta( $post_id, '_program_duration', $duration );
	update_post_meta( $post_id, '_program_content_sections', university_sanitize_program_content_sections( $raw_sections ) );
}
add_action( 'save_post_program', 'university_save_program_meta' );

/**
 * Enqueue the compiled React admin assets and WP Media Library on Program edit screens.
 *
 * @param string $hook_suffix Current admin page hook suffix.
 * @return void
 */
function university_enqueue_program_meta_assets( $hook_suffix ) {
	if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}

	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $screen || 'program' !== $screen->post_type ) {
		return;
	}

	$asset_path = get_template_directory() . '/build/admin-programs/index.asset.php';
	if ( ! file_exists( $asset_path ) ) {
		return;
	}

	$asset = require $asset_path;
	$deps  = isset( $asset['dependencies'] ) && is_array( $asset['dependencies'] ) ? $asset['dependencies'] : array();
	$ver   = isset( $asset['version'] ) ? $asset['version'] : false;

	wp_enqueue_media();

	wp_enqueue_script(
		'university-admin-programs',
		get_template_directory_uri() . '/build/admin-programs/index.js',
		$deps,
		$ver,
		true
	);

	wp_set_script_translations( 'university-admin-programs', 'university-theme' );

	$css_path = get_template_directory() . '/build/admin-programs/index.css';
	if ( file_exists( $css_path ) ) {
		wp_enqueue_style(
			'university-admin-programs',
			get_template_directory_uri() . '/build/admin-programs/index.css',
			array(),
			$ver
		);
	}
}
add_action( 'admin_enqueue_scripts', 'university_enqueue_program_meta_assets' );
