<?php
/**
 * Accessible Lead Form Modal and Thank You Confirmation template part.
 *
 * @package University_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$template_args      = isset( $args ) && is_array( $args ) ? $args : array();
$current_program_id = isset( $template_args['program_id'] ) ? absint( $template_args['program_id'] ) : (int) get_the_ID();
$current_title      = isset( $template_args['program_title'] ) && is_string( $template_args['program_title'] )
	? $template_args['program_title']
	: get_the_title( $current_program_id );

$archive_url = get_post_type_archive_link( 'program' );
if ( ! $archive_url ) {
	$archive_url = home_url( '/programmes/' );
}

$program_options = get_posts(
	array(
		'post_type'      => 'program',
		'post_status'    => 'publish',
		'posts_per_page' => 100,
		'orderby'        => 'title',
		'order'          => 'ASC',
	)
);

$flash         = function_exists( 'university_consume_enquiry_flash' ) ? university_consume_enquiry_flash() : null;
$is_apply_link = ( isset( $_GET['apply'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['apply'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Non-JS modal open trigger only.
$is_open       = is_array( $flash ) || $is_apply_link;
$is_success    = ( is_array( $flash ) && isset( $flash['status'] ) && 'success' === $flash['status'] );
$flash_errors  = ( is_array( $flash ) && isset( $flash['errors'] ) && is_array( $flash['errors'] ) ) ? $flash['errors'] : array();
$flash_msg     = ( is_array( $flash ) && isset( $flash['message'] ) && is_string( $flash['message'] ) ) ? $flash['message'] : '';
$thank_program = ( $is_success && ! empty( $flash['program_title'] ) ) ? (string) $flash['program_title'] : $current_title;
?>
<div
	id="university-lead-modal"
	class="university-modal<?php echo $is_open ? ' is-open' : ''; ?>"
	role="dialog"
	aria-modal="true"
	aria-labelledby="university-lead-modal-title"
	<?php echo $is_open ? '' : 'hidden'; ?>
>
	<div class="university-modal__backdrop" data-university-enquire-close></div>

	<div class="university-modal__dialog" tabindex="-1">
		<div class="university-modal__header">
			<h2 id="university-lead-modal-title" class="university-modal__title">
				<?php
				echo $is_success
					? esc_html__( 'Thank You for Your Enquiry', 'university-theme' )
					: esc_html__( 'Enquire About This Programme', 'university-theme' );
				?>
			</h2>
			<button
				type="button"
				class="university-modal__close"
				data-university-enquire-close
				aria-label="<?php esc_attr_e( 'Close enquiry modal', 'university-theme' ); ?>"
			>
				<span aria-hidden="true">&times;</span>
			</button>
		</div>

		<div
			class="university-modal__form-view"
			data-university-form-view
			<?php echo $is_success ? 'hidden' : ''; ?>
		>
			<p class="university-modal__intro">
				<?php esc_html_e( 'Complete your details below and our admissions team will get back to you.', 'university-theme' ); ?>
			</p>

			<div
				class="university-lead-form__alert"
				role="alert"
				aria-live="polite"
				data-university-form-alert
				<?php echo ( ! $is_success && '' !== $flash_msg ) ? '' : 'hidden'; ?>
			>
				<?php if ( ! $is_success && '' !== $flash_msg ) : ?>
					<?php echo esc_html( $flash_msg ); ?>
				<?php endif; ?>
			</div>

			<form
				id="university-lead-form"
				class="university-lead-form"
				action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
				method="post"
				novalidate
				data-university-lead-form
			>
				<input type="hidden" name="action" value="university_program_enquiry" />
				<?php wp_nonce_field( 'university_program_enquiry', 'university_enquiry_nonce' ); ?>

				<div class="university-lead-form__hp" aria-hidden="true">
					<label for="university-enquiry-hp"><?php esc_html_e( 'Leave this field empty', 'university-theme' ); ?></label>
					<input
						id="university-enquiry-hp"
						type="text"
						name="university_hp_field"
						value=""
						tabindex="-1"
						autocomplete="off"
					/>
				</div>

				<div class="university-lead-form__field">
					<label class="university-lead-form__label" for="university-enquiry-name">
						<?php esc_html_e( 'Full Name', 'university-theme' ); ?>
						<span class="university-lead-form__req" aria-hidden="true">*</span>
					</label>
					<input
						id="university-enquiry-name"
						class="university-lead-form__input<?php echo isset( $flash_errors['name'] ) ? ' is-invalid' : ''; ?>"
						type="text"
						name="name"
						required
						minlength="2"
						maxlength="100"
						autocomplete="name"
						placeholder="<?php esc_attr_e( 'e.g. Alex Morgan', 'university-theme' ); ?>"
						aria-required="true"
						aria-invalid="<?php echo isset( $flash_errors['name'] ) ? 'true' : 'false'; ?>"
						aria-describedby="university-enquiry-name-error"
					/>
					<p id="university-enquiry-name-error" class="university-lead-form__error" data-field-error="name" <?php echo isset( $flash_errors['name'] ) ? '' : 'hidden'; ?>>
						<?php echo isset( $flash_errors['name'] ) ? esc_html( (string) $flash_errors['name'] ) : ''; ?>
					</p>
				</div>

				<div class="university-lead-form__field">
					<label class="university-lead-form__label" for="university-enquiry-email">
						<?php esc_html_e( 'Email Address', 'university-theme' ); ?>
						<span class="university-lead-form__req" aria-hidden="true">*</span>
					</label>
					<input
						id="university-enquiry-email"
						class="university-lead-form__input<?php echo isset( $flash_errors['email'] ) ? ' is-invalid' : ''; ?>"
						type="email"
						name="email"
						required
						maxlength="150"
						autocomplete="email"
						placeholder="<?php esc_attr_e( 'e.g. alex.morgan@example.com', 'university-theme' ); ?>"
						aria-required="true"
						aria-invalid="<?php echo isset( $flash_errors['email'] ) ? 'true' : 'false'; ?>"
						aria-describedby="university-enquiry-email-error"
					/>
					<p id="university-enquiry-email-error" class="university-lead-form__error" data-field-error="email" <?php echo isset( $flash_errors['email'] ) ? '' : 'hidden'; ?>>
						<?php echo isset( $flash_errors['email'] ) ? esc_html( (string) $flash_errors['email'] ) : ''; ?>
					</p>
				</div>

				<div class="university-lead-form__field">
					<label class="university-lead-form__label" for="university-enquiry-phone">
						<?php esc_html_e( 'Phone Number', 'university-theme' ); ?>
						<span class="university-lead-form__req" aria-hidden="true">*</span>
					</label>
					<input
						id="university-enquiry-phone"
						class="university-lead-form__input<?php echo isset( $flash_errors['phone'] ) ? ' is-invalid' : ''; ?>"
						type="tel"
						name="phone"
						required
						maxlength="25"
						autocomplete="tel"
						placeholder="<?php esc_attr_e( 'e.g. +44 20 7946 0958', 'university-theme' ); ?>"
						aria-required="true"
						aria-invalid="<?php echo isset( $flash_errors['phone'] ) ? 'true' : 'false'; ?>"
						aria-describedby="university-enquiry-phone-error"
					/>
					<p id="university-enquiry-phone-error" class="university-lead-form__error" data-field-error="phone" <?php echo isset( $flash_errors['phone'] ) ? '' : 'hidden'; ?>>
						<?php echo isset( $flash_errors['phone'] ) ? esc_html( (string) $flash_errors['phone'] ) : ''; ?>
					</p>
				</div>

				<div class="university-lead-form__field">
					<label class="university-lead-form__label" for="university-enquiry-program">
						<?php esc_html_e( 'Programme', 'university-theme' ); ?>
						<span class="university-lead-form__req" aria-hidden="true">*</span>
					</label>
					<select
						id="university-enquiry-program"
						class="university-lead-form__select<?php echo isset( $flash_errors['program_id'] ) ? ' is-invalid' : ''; ?>"
						name="program_id"
						required
						aria-required="true"
						aria-invalid="<?php echo isset( $flash_errors['program_id'] ) ? 'true' : 'false'; ?>"
						aria-describedby="university-enquiry-program-error"
					>
						<?php foreach ( $program_options as $program_option ) : ?>
							<option
								value="<?php echo esc_attr( (string) $program_option->ID ); ?>"
								<?php selected( (int) $program_option->ID, $current_program_id ); ?>
							>
								<?php echo esc_html( get_the_title( $program_option ) ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<p id="university-enquiry-program-error" class="university-lead-form__error" data-field-error="program_id" <?php echo isset( $flash_errors['program_id'] ) ? '' : 'hidden'; ?>>
						<?php echo isset( $flash_errors['program_id'] ) ? esc_html( (string) $flash_errors['program_id'] ) : ''; ?>
					</p>
				</div>

				<div class="university-lead-form__actions">
					<button
						type="submit"
						class="university-btn university-btn--primary university-lead-form__submit"
						data-university-submit-btn
					>
						<?php esc_html_e( 'Submit Enquiry', 'university-theme' ); ?>
					</button>
					<button
						type="button"
						class="university-btn university-btn--secondary"
						data-university-enquire-close
					>
						<?php esc_html_e( 'Cancel', 'university-theme' ); ?>
					</button>
				</div>
			</form>
		</div>

		<div
			class="university-thank-you"
			data-university-thank-you-view
			<?php echo $is_success ? '' : 'hidden'; ?>
		>
			<div class="university-thank-you__icon" aria-hidden="true">
				<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
					<polyline points="20 6 9 17 4 12"></polyline>
				</svg>
			</div>
			<h3 class="university-thank-you__heading" tabindex="-1" data-university-thank-you-heading>
				<?php esc_html_e( 'Thank You for Your Enquiry', 'university-theme' ); ?>
			</h3>
			<p class="university-thank-you__text" data-university-thank-you-message>
				<?php
				if ( '' !== trim( (string) $thank_program ) ) {
					printf(
						/* translators: %s: Program title. */
						esc_html__( 'We have received your enquiry for %s. Our admissions team will contact you shortly.', 'university-theme' ),
						esc_html( $thank_program )
					);
				} else {
					esc_html_e( 'We have received your enquiry. Our admissions team will contact you shortly.', 'university-theme' );
				}
				?>
			</p>
			<div class="university-thank-you__actions">
				<button
					type="button"
					class="university-btn university-btn--primary"
					data-university-enquire-close
				>
					<?php esc_html_e( 'Done', 'university-theme' ); ?>
				</button>
				<a class="university-btn university-btn--secondary" href="<?php echo esc_url( $archive_url ); ?>">
					<?php esc_html_e( 'Browse All Programmes', 'university-theme' ); ?>
				</a>
			</div>
		</div>
	</div>
</div>
