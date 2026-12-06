<?php
/**
 * Program Lead / Enquiry Form server-side validation, security, and submission handling.
 *
 * @package University_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register a private non-public CPT for storing validated program enquiries without exposing PII.
 *
 * @return void
 */
function university_register_enquiry_post_type() {
	register_post_type(
		'program_enquiry',
		array(
			'labels'              => array(
				'name'               => __( 'Program Enquiries', 'university-theme' ),
				'singular_name'      => __( 'Program Enquiry', 'university-theme' ),
				'menu_name'          => __( 'Enquiries', 'university-theme' ),
				'all_items'          => __( 'Enquiries', 'university-theme' ),
				'view_item'          => __( 'View Enquiry', 'university-theme' ),
				'edit_item'          => __( 'Enquiry Details', 'university-theme' ),
				'search_items'       => __( 'Search Enquiries', 'university-theme' ),
				'not_found'          => __( 'No enquiries found.', 'university-theme' ),
				'not_found_in_trash' => __( 'No enquiries found in Trash.', 'university-theme' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'can_export'          => false,
			'show_ui'             => true,
			'show_in_menu'        => 'edit.php?post_type=program',
			'show_in_nav_menus'   => false,
			'show_in_admin_bar'   => false,
			'show_in_rest'        => false,
			'rewrite'             => false,
			'query_var'           => false,
			'map_meta_cap'        => false,
			'capabilities'        => array(
				'edit_post'              => 'manage_options',
				'read_post'              => 'manage_options',
				'delete_post'            => 'manage_options',
				'edit_posts'             => 'manage_options',
				'edit_others_posts'      => 'manage_options',
				'edit_private_posts'     => 'manage_options',
				'edit_published_posts'   => 'manage_options',
				'publish_posts'          => 'do_not_allow',
				'read_private_posts'     => 'manage_options',
				'delete_posts'           => 'manage_options',
				'delete_others_posts'    => 'manage_options',
				'delete_private_posts'   => 'manage_options',
				'delete_published_posts' => 'manage_options',
				'create_posts'           => 'do_not_allow',
			),
			'supports'            => array( 'title' ),
		)
	);
}
add_action( 'init', 'university_register_enquiry_post_type' );

/**
 * Define custom admin table columns for Program Enquiries.
 *
 * @param array<string, string> $columns Existing columns.
 * @return array<string, string>
 */
function university_enquiry_admin_columns( $columns ) {
	return array(
		'cb'                 => isset( $columns['cb'] ) ? $columns['cb'] : '<input type="checkbox" />',
		'title'              => __( 'Enquiry', 'university-theme' ),
		'enquiry_name'       => __( 'Name', 'university-theme' ),
		'enquiry_email'      => __( 'Email', 'university-theme' ),
		'enquiry_phone'      => __( 'Phone', 'university-theme' ),
		'enquiry_program'    => __( 'Programme', 'university-theme' ),
		'enquiry_created_at' => __( 'Submitted Date', 'university-theme' ),
	);
}
add_filter( 'manage_program_enquiry_posts_columns', 'university_enquiry_admin_columns' );

/**
 * Render custom admin table column values for Program Enquiries.
 *
 * @param string $column  Column key.
 * @param int    $post_id Enquiry post ID.
 * @return void
 */
function university_render_enquiry_admin_column( $column, $post_id ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	switch ( $column ) {
		case 'enquiry_name':
			echo esc_html( (string) get_post_meta( $post_id, '_enquiry_name', true ) );
			break;
		case 'enquiry_email':
			$email = sanitize_email( (string) get_post_meta( $post_id, '_enquiry_email', true ) );
			echo esc_html( $email );
			break;
		case 'enquiry_phone':
			echo esc_html( (string) get_post_meta( $post_id, '_enquiry_phone', true ) );
			break;
		case 'enquiry_program':
			$program_id = (int) get_post_meta( $post_id, '_enquiry_program_id', true );
			$program    = $program_id > 0 ? get_post( $program_id ) : null;
			if ( $program instanceof WP_Post && 'program' === $program->post_type ) {
				$edit_link = get_edit_post_link( $program_id );
				if ( $edit_link ) {
					echo '<a href="' . esc_url( $edit_link ) . '">' . esc_html( get_the_title( $program ) ) . '</a>';
				} else {
					echo esc_html( get_the_title( $program ) );
				}
			} else {
				esc_html_e( 'Unknown Programme', 'university-theme' );
			}
			break;
		case 'enquiry_created_at':
			$submitted_at = (string) get_post_meta( $post_id, '_enquiry_submitted_at', true );
			echo esc_html( '' !== $submitted_at ? $submitted_at : get_the_date( 'Y-m-d H:i:s', $post_id ) );
			break;
	}
}
add_action( 'manage_program_enquiry_posts_custom_column', 'university_render_enquiry_admin_column', 10, 2 );

/**
 * Register a read-only details meta box when an administrator views an enquiry in WP Admin.
 *
 * @return void
 */
function university_register_enquiry_details_meta_box() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	add_meta_box(
		'university_enquiry_details',
		__( 'Submitted Enquiry Details', 'university-theme' ),
		'university_render_enquiry_details_meta_box',
		'program_enquiry',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes_program_enquiry', 'university_register_enquiry_details_meta_box' );

/**
 * Render read-only enquiry fields inside the WP Admin detail view.
 *
 * @param WP_Post $post Current enquiry post.
 * @return void
 */
function university_render_enquiry_details_meta_box( $post ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$name         = (string) get_post_meta( $post->ID, '_enquiry_name', true );
	$email        = sanitize_email( (string) get_post_meta( $post->ID, '_enquiry_email', true ) );
	$phone        = (string) get_post_meta( $post->ID, '_enquiry_phone', true );
	$program_id   = (int) get_post_meta( $post->ID, '_enquiry_program_id', true );
	$submitted_at = (string) get_post_meta( $post->ID, '_enquiry_submitted_at', true );
	$program      = $program_id > 0 ? get_post( $program_id ) : null;
	$program_name = ( $program instanceof WP_Post ) ? get_the_title( $program ) : __( 'Unknown Programme', 'university-theme' );
	?>
	<table class="form-table" role="presentation">
		<tbody>
			<tr>
				<th scope="row"><?php esc_html_e( 'Name', 'university-theme' ); ?></th>
				<td><?php echo esc_html( $name ); ?></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Email', 'university-theme' ); ?></th>
				<td><?php echo esc_html( $email ); ?></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Phone', 'university-theme' ); ?></th>
				<td><?php echo esc_html( $phone ); ?></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Selected Programme', 'university-theme' ); ?></th>
				<td><?php echo esc_html( $program_name ); ?></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Submission Date (UTC)', 'university-theme' ); ?></th>
				<td><?php echo esc_html( '' !== $submitted_at ? $submitted_at : get_the_date( 'Y-m-d H:i:s', $post ) ); ?></td>
			</tr>
		</tbody>
	</table>
	<?php
}

/**
 * Extract the client IP address safely for transient rate-limit hashing only.
 *
 * @return string
 */
function university_get_enquiry_client_ip() {
	$remote_addr = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$validated   = filter_var( $remote_addr, FILTER_VALIDATE_IP );
	return $validated ? (string) $validated : 'unknown';
}

/**
 * Validate and sanitize submitted lead form fields.
 *
 * @param array<string, mixed> $raw Raw request parameters.
 * @return array<string, mixed> Validation result with `valid`, `data`, `errors`, `status`, and `message`.
 */
function university_validate_enquiry_submission( $raw ) {
	$honeypot = isset( $raw['university_hp_field'] ) && is_scalar( $raw['university_hp_field'] )
		? trim( (string) $raw['university_hp_field'] )
		: '';

	if ( '' !== $honeypot ) {
		return array(
			'valid'   => false,
			'status'  => 400,
			'message' => __( 'Unable to process submission.', 'university-theme' ),
			'errors'  => array(
				'form' => __( 'Unable to process submission.', 'university-theme' ),
			),
			'data'    => array(),
		);
	}

	$name_raw = isset( $raw['name'] ) && is_scalar( $raw['name'] ) ? (string) $raw['name'] : '';
	$name     = trim( preg_replace( '/\s+/', ' ', sanitize_text_field( $name_raw ) ) );

	$email_raw = isset( $raw['email'] ) && is_scalar( $raw['email'] ) ? trim( (string) $raw['email'] ) : '';
	$email     = sanitize_email( $email_raw );

	$phone_raw = isset( $raw['phone'] ) && is_scalar( $raw['phone'] ) ? (string) $raw['phone'] : '';
	$phone     = trim( sanitize_text_field( $phone_raw ) );

	$program_id = isset( $raw['program_id'] ) ? absint( $raw['program_id'] ) : 0;

	$errors = array();

	$name_len = function_exists( 'mb_strlen' ) ? mb_strlen( $name ) : strlen( $name );
	if ( '' === $name ) {
		$errors['name'] = __( 'Please enter your full name.', 'university-theme' );
	} elseif ( $name_len < 2 || $name_len > 100 ) {
		$errors['name'] = __( 'Name must be between 2 and 100 characters.', 'university-theme' );
	} elseif ( $name !== wp_strip_all_tags( $name_raw ) && '' === $name ) {
		$errors['name'] = __( 'Please enter a valid name.', 'university-theme' );
	}

	if ( '' === $email_raw ) {
		$errors['email'] = __( 'Please enter your email address.', 'university-theme' );
	} elseif ( '' === $email || ! is_email( $email ) || strlen( $email ) > 150 ) {
		$errors['email'] = __( 'Please enter a valid email address.', 'university-theme' );
	}

	$phone_digits = preg_replace( '/\D+/', '', $phone );
	if ( '' === $phone ) {
		$errors['phone'] = __( 'Please enter your phone number.', 'university-theme' );
	} elseif ( ! preg_match( '/^\+?[0-9\s().-]{7,25}$/', $phone ) || strlen( $phone_digits ) < 7 || strlen( $phone_digits ) > 15 ) {
		$errors['phone'] = __( 'Please enter a valid phone number (7 to 15 digits).', 'university-theme' );
	}

	$program_post = $program_id > 0 ? get_post( $program_id ) : null;
	if ( ! ( $program_post instanceof WP_Post ) || 'program' !== $program_post->post_type || 'publish' !== $program_post->post_status ) {
		$errors['program_id'] = __( 'Please select a valid programme.', 'university-theme' );
	}

	if ( ! empty( $errors ) ) {
		return array(
			'valid'   => false,
			'status'  => 400,
			'message' => __( 'Please correct the highlighted fields and try again.', 'university-theme' ),
			'errors'  => $errors,
			'data'    => array(),
		);
	}

	return array(
		'valid'   => true,
		'status'  => 200,
		'message' => '',
		'errors'  => array(),
		'data'    => array(
			'name'          => $name,
			'email'         => $email,
			'phone'         => $phone,
			'program_id'    => $program_id,
			'program_title' => get_the_title( $program_post ),
		),
	);
}

/**
 * Persist a validated enquiry using WordPress-native storage and notification with spam/duplicate guards.
 *
 * @param array<string, mixed> $data Sanitized enquiry fields.
 * @return array<string, mixed> Result payload (`success`, `status`, `message`, `errors`, `program_title`).
 */
function university_process_enquiry_submission( $data ) {
	$ip_hash       = substr( wp_hash( university_get_enquiry_client_ip() ), 0, 24 );
	$rate_key      = 'university_enq_rate_' . $ip_hash;
	$current_count = (int) get_transient( $rate_key );

	if ( $current_count >= 5 ) {
		return array(
			'success' => false,
			'status'  => 429,
			'message' => __( 'Too many enquiry attempts. Please wait a minute and try again.', 'university-theme' ),
			'errors'  => array(
				'form' => __( 'Too many enquiry attempts. Please wait a minute and try again.', 'university-theme' ),
			),
		);
	}

	$dup_hash = substr( wp_hash( strtolower( $data['email'] ) . '|' . (int) $data['program_id'] ), 0, 24 );
	$dup_key  = 'university_enq_dup_' . $dup_hash;

	if ( get_transient( $dup_key ) ) {
		return array(
			'success' => false,
			'status'  => 429,
			'message' => __( 'An enquiry for this programme was already submitted recently. Please wait a moment before submitting again.', 'university-theme' ),
			'errors'  => array(
				'form' => __( 'An enquiry for this programme was already submitted recently.', 'university-theme' ),
			),
		);
	}

	$enquiry_id = wp_insert_post(
		array(
			'post_type'   => 'program_enquiry',
			'post_status' => 'private',
			'post_title'  => sprintf(
				/* translators: 1: Program title, 2: Timestamp. */
				__( 'Enquiry: %1$s (%2$s)', 'university-theme' ),
				sanitize_text_field( (string) $data['program_title'] ),
				gmdate( 'Y-m-d H:i:s' )
			),
		),
		true
	);

	if ( is_wp_error( $enquiry_id ) || ! $enquiry_id ) {
		return array(
			'success' => false,
			'status'  => 500,
			'message' => __( 'Unable to save your enquiry right now. Please try again later.', 'university-theme' ),
			'errors'  => array(
				'form' => __( 'Unable to save your enquiry right now.', 'university-theme' ),
			),
		);
	}

	update_post_meta( $enquiry_id, '_enquiry_program_id', (int) $data['program_id'] );
	update_post_meta( $enquiry_id, '_enquiry_name', sanitize_text_field( (string) $data['name'] ) );
	update_post_meta( $enquiry_id, '_enquiry_email', sanitize_email( (string) $data['email'] ) );
	update_post_meta( $enquiry_id, '_enquiry_phone', sanitize_text_field( (string) $data['phone'] ) );
	update_post_meta( $enquiry_id, '_enquiry_submitted_at', gmdate( 'Y-m-d H:i:s' ) );

	set_transient( $rate_key, $current_count + 1, MINUTE_IN_SECONDS );
	set_transient( $dup_key, 1, MINUTE_IN_SECONDS );

	$admin_email = sanitize_email( (string) get_option( 'admin_email' ) );
	if ( '' !== $admin_email && is_email( $admin_email ) ) {
		$subject = sprintf(
			/* translators: %s: Program title. */
			__( 'New Programme Enquiry: %s', 'university-theme' ),
			wp_strip_all_tags( (string) $data['program_title'] )
		);
		$body = sprintf(
			"Programme: %s\nName: %s\nEmail: %s\nPhone: %s\n",
			wp_strip_all_tags( (string) $data['program_title'] ),
			$data['name'],
			$data['email'],
			$data['phone']
		);
		wp_mail( $admin_email, $subject, $body );
	}

	return array(
		'success'       => true,
		'status'        => 200,
		'message'       => __( 'Thank you for your enquiry. Our admissions team will contact you shortly.', 'university-theme' ),
		'program_title' => wp_strip_all_tags( (string) $data['program_title'] ),
	);
}

/**
 * Permission callback for the REST enquiry route requiring a valid form nonce.
 *
 * @param WP_REST_Request $request Current REST request.
 * @return true|WP_Error
 */
function university_rest_enquiry_permission( $request ) {
	$nonce = $request->get_param( 'university_enquiry_nonce' );
	if ( ! is_string( $nonce ) || ! wp_verify_nonce( sanitize_text_field( $nonce ), 'university_program_enquiry' ) ) {
		return new WP_Error(
			'university_invalid_nonce',
			__( 'Security verification failed. Please reload the page and try again.', 'university-theme' ),
			array( 'status' => 403 )
		);
	}

	return true;
}

/**
 * Register the REST API endpoint for Program Lead Form submissions.
 *
 * @return void
 */
function university_register_enquiry_rest_route() {
	register_rest_route(
		'university/v1',
		'/enquiry',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'university_handle_rest_enquiry',
			'permission_callback' => 'university_rest_enquiry_permission',
			'args'                => array(
				'university_enquiry_nonce' => array(
					'required' => true,
					'type'     => 'string',
				),
				'name'                     => array(
					'required' => false,
					'type'     => 'string',
				),
				'email'                    => array(
					'required' => false,
					'type'     => 'string',
				),
				'phone'                    => array(
					'required' => false,
					'type'     => 'string',
				),
				'program_id'               => array(
					'required' => false,
					'type'     => 'integer',
				),
				'university_hp_field'      => array(
					'required' => false,
					'type'     => 'string',
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'university_register_enquiry_rest_route' );

/**
 * Handle REST enquiry submission.
 *
 * @param WP_REST_Request $request REST request instance.
 * @return WP_REST_Response
 */
function university_handle_rest_enquiry( $request ) {
	$raw = array(
		'name'                => $request->get_param( 'name' ),
		'email'               => $request->get_param( 'email' ),
		'phone'               => $request->get_param( 'phone' ),
		'program_id'          => $request->get_param( 'program_id' ),
		'university_hp_field' => $request->get_param( 'university_hp_field' ),
	);

	$validation = university_validate_enquiry_submission( $raw );
	if ( empty( $validation['valid'] ) ) {
		return new WP_REST_Response(
			array(
				'success' => false,
				'message' => $validation['message'],
				'errors'  => $validation['errors'],
			),
			(int) $validation['status']
		);
	}

	$result = university_process_enquiry_submission( $validation['data'] );
	if ( empty( $result['success'] ) ) {
		return new WP_REST_Response(
			array(
				'success' => false,
				'message' => $result['message'],
				'errors'  => isset( $result['errors'] ) ? $result['errors'] : array(),
			),
			(int) $result['status']
		);
	}

	return new WP_REST_Response(
		array(
			'success'       => true,
			'message'       => $result['message'],
			'program_title' => $result['program_title'],
		),
		200
	);
}

/**
 * Handle non-JavaScript admin-post.php enquiry submissions cleanly without exposing PII in URLs.
 *
 * @return void
 */
function university_handle_admin_post_enquiry() {
	$nonce = isset( $_POST['university_enquiry_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['university_enquiry_nonce'] ) ) : '';
	if ( '' === $nonce || ! wp_verify_nonce( $nonce, 'university_program_enquiry' ) ) {
		wp_die(
			esc_html__( 'Security verification failed. Please go back, reload the page, and try again.', 'university-theme' ),
			esc_html__( 'Forbidden', 'university-theme' ),
			array( 'response' => 403 )
		);
	}

	$raw = array(
		'name'                => isset( $_POST['name'] ) ? wp_unslash( $_POST['name'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized in university_validate_enquiry_submission().
		'email'               => isset( $_POST['email'] ) ? wp_unslash( $_POST['email'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized in university_validate_enquiry_submission().
		'phone'               => isset( $_POST['phone'] ) ? wp_unslash( $_POST['phone'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized in university_validate_enquiry_submission().
		'program_id'          => isset( $_POST['program_id'] ) ? absint( wp_unslash( $_POST['program_id'] ) ) : 0,
		'university_hp_field' => isset( $_POST['university_hp_field'] ) ? wp_unslash( $_POST['university_hp_field'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Checked as honeypot string.
	);

	$redirect_program_id = (int) $raw['program_id'];
	$redirect_post       = $redirect_program_id > 0 ? get_post( $redirect_program_id ) : null;
	$redirect_url        = ( $redirect_post instanceof WP_Post && 'program' === $redirect_post->post_type )
		? get_permalink( $redirect_post )
		: wp_get_referer();

	if ( ! $redirect_url ) {
		$redirect_url = home_url( '/programmes/' );
	}

	$validation = university_validate_enquiry_submission( $raw );
	if ( empty( $validation['valid'] ) ) {
		$flash = array(
			'status'  => 'error',
			'message' => $validation['message'],
			'errors'  => $validation['errors'],
		);
	} else {
		$result = university_process_enquiry_submission( $validation['data'] );
		if ( empty( $result['success'] ) ) {
			$flash = array(
				'status'  => 'error',
				'message' => $result['message'],
				'errors'  => isset( $result['errors'] ) ? $result['errors'] : array(),
			);
		} else {
			$flash = array(
				'status'        => 'success',
				'message'       => $result['message'],
				'program_title' => $result['program_title'],
			);
		}
	}

	// Store only status/error codes in an opaque transient; never place PII in URLs.
	$token = wp_generate_password( 16, false, false );
	set_transient( 'university_enquiry_flash_' . $token, $flash, 120 );

	$target = add_query_arg( 'enquiry_ref', $token, $redirect_url ) . '#university-lead-modal';
	wp_safe_redirect( $target );
	exit;
}
add_action( 'admin_post_nopriv_university_program_enquiry', 'university_handle_admin_post_enquiry' );
add_action( 'admin_post_university_program_enquiry', 'university_handle_admin_post_enquiry' );

/**
 * Retrieve and consume one-time enquiry flash state from an opaque query token.
 *
 * @return array<string, mixed>|null
 */
function university_consume_enquiry_flash() {
	if ( empty( $_GET['enquiry_ref'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Opaque read-only one-time flash token lookup.
		return null;
	}

	$token = sanitize_key( wp_unslash( $_GET['enquiry_ref'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Sanitized opaque token.
	if ( '' === $token ) {
		return null;
	}

	$transient_key = 'university_enquiry_flash_' . $token;
	$flash         = get_transient( $transient_key );
	if ( ! is_array( $flash ) ) {
		return null;
	}

	delete_transient( $transient_key );
	return $flash;
}
