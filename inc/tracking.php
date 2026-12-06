<?php
/**
 * Click tracking attribute helper and locked JSONL logging pipeline.
 *
 * @package University_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the allow-listed tracking event names accepted by the tracking pipeline.
 *
 * @return array<int, string>
 */
function university_get_allowed_tracking_events() {
	return array(
		'program_card_click',
		'program_filter_click',
		'breadcrumb_click',
		'program_type_click',
		'back_to_programmes_click',
		'apply_now_click',
		'enquire_now_click',
	);
}

/**
 * Build an escaped `data-track` HTML attribute with a structured JSON payload.
 *
 * Never accepts or encodes personal information (name, email, phone).
 *
 * @param string               $event     Tracking event name.
 * @param string               $label     Short non-sensitive label or slug.
 * @param string               $section   Logical page section identifier.
 * @param string               $component UI component identifier.
 * @param array<string, mixed> $extra     Optional allow-listed non-PII context (`programSlug`, `filter`).
 * @return string Escaped `data-track="..."` attribute string.
 */
function program_track_attr( $event, $label, $section, $component, $extra = array() ) {
	$clean_event = sanitize_key( (string) $event );
	if ( '' === $clean_event ) {
		return '';
	}

	$substr = function_exists( 'mb_substr' ) ? 'mb_substr' : 'substr';

	$clean_label     = $substr( trim( sanitize_text_field( (string) $label ) ), 0, 120 );
	$clean_section   = $substr( trim( sanitize_text_field( (string) $section ) ), 0, 120 );
	$clean_component = $substr( trim( sanitize_text_field( (string) $component ) ), 0, 120 );

	$content_data = array(
		'sectionName' => $clean_section,
		'uiComponent' => $clean_component,
	);

	if ( is_array( $extra ) ) {
		foreach ( array( 'programSlug', 'filter' ) as $allowed_key ) {
			if ( isset( $extra[ $allowed_key ] ) && is_scalar( $extra[ $allowed_key ] ) ) {
				$val = $substr( trim( sanitize_text_field( (string) $extra[ $allowed_key ] ) ), 0, 120 );
				if ( '' !== $val ) {
					$content_data[ $allowed_key ] = $val;
				}
			}
		}
	}

	$payload = array(
		'type'         => 'click',
		'event'        => $clean_event,
		$clean_event   => array(
			'label' => $clean_label,
		),
		'content_data' => $content_data,
	);

	$encoded = wp_json_encode( $payload, JSON_UNESCAPED_SLASHES );
	if ( false === $encoded ) {
		return '';
	}

	return 'data-track="' . esc_attr( $encoded ) . '"';
}

/**
 * Determine the protected directory path for tracking JSONL logs (`wp-content/uploads/logs`).
 *
 * Uses WordPress's `wp_upload_dir()` base directory (`wp-content/uploads/logs`) and secures it
 * with `.htaccess`, `web.config`, and `index.php` fallback protection. Filterable via
 * `university_tracking_log_dir` if a deployment overrides the directory outside the web root.
 *
 * @return string
 */
function university_get_tracking_log_dir() {
	$upload_dir = wp_upload_dir();
	$basedir    = isset( $upload_dir['basedir'] ) ? untrailingslashit( (string) $upload_dir['basedir'] ) : WP_CONTENT_DIR . '/uploads';
	$log_dir    = $basedir . '/logs';

	/**
	 * Filter the directory path where tracking JSONL logs are stored.
	 *
	 * @param string $log_dir Resolved directory path (`wp-content/uploads/logs` by default).
	 */
	return untrailingslashit( (string) apply_filters( 'university_tracking_log_dir', $log_dir ) );
}

/**
 * Return the active JSONL log file paths inside the tracking log directory.
 *
 * Writes to the fixed `data-track.log` file and mirrors to the daily `tracking-YYYY-MM-DD.log`
 * file so both assignment naming conventions are satisfied cleanly.
 *
 * @return array<int, string>
 */
function university_get_tracking_log_paths() {
	$log_dir      = university_get_tracking_log_dir();
	$primary_file = $log_dir . '/data-track.log';

	/**
	 * Filter the primary tracking log file path.
	 *
	 * @param string $primary_file Full file path to primary JSONL log.
	 * @param string $log_dir      Log directory path.
	 */
	$primary_file = (string) apply_filters( 'university_tracking_log_file', $primary_file, $log_dir );

	$daily_file = $log_dir . '/tracking-' . gmdate( 'Y-m-d' ) . '.log';
	$paths      = array_values( array_unique( array_filter( array( $primary_file, $daily_file ) ) ) );

	/**
	 * Filter all log file paths written per tracking event.
	 *
	 * @param array<int, string> $paths   List of log file paths.
	 * @param string             $log_dir Log directory path.
	 */
	return (array) apply_filters( 'university_tracking_log_paths', $paths, $log_dir );
}

/**
 * Create the log directory and write web-access protection files if needed.
 *
 * @param string $log_dir Target log directory.
 * @return true|WP_Error
 */
function university_ensure_tracking_log_dir( $log_dir ) {
	$log_dir = untrailingslashit( (string) $log_dir );
	if ( '' === $log_dir ) {
		return new WP_Error( 'university_invalid_log_dir', __( 'Invalid tracking log directory.', 'university-theme' ) );
	}

	if ( ! is_dir( $log_dir ) && ! wp_mkdir_p( $log_dir ) ) {
		return new WP_Error( 'university_log_dir_create_failed', __( 'Could not create tracking log directory.', 'university-theme' ) );
	}

	if ( ! is_writable( $log_dir ) ) {
		return new WP_Error( 'university_log_dir_not_writable', __( 'Tracking log directory is not writable.', 'university-theme' ) );
	}

	$index_file = $log_dir . '/index.php';
	if ( ! file_exists( $index_file ) ) {
		@file_put_contents( $index_file, "<?php\n// Silence is golden.\n", LOCK_EX ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents,WordPress.PHP.NoSilencedErrors.Discouraged -- Lightweight directory guard file.
	}

	$htaccess_file = $log_dir . '/.htaccess';
	if ( ! file_exists( $htaccess_file ) ) {
		$htaccess_rules = "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder deny,allow\n\tDeny from all\n</IfModule>\n";
		@file_put_contents( $htaccess_file, $htaccess_rules, LOCK_EX ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents,WordPress.PHP.NoSilencedErrors.Discouraged -- Apache fallback guard.
	}

	$webconfig_file = $log_dir . '/web.config';
	if ( ! file_exists( $webconfig_file ) ) {
		$webconfig = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration>\n\t<system.webServer>\n\t\t<authorization>\n\t\t\t<deny users=\"*\" />\n\t\t</authorization>\n\t</system.webServer>\n</configuration>\n";
		@file_put_contents( $webconfig_file, $webconfig, LOCK_EX ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents,WordPress.PHP.NoSilencedErrors.Discouraged -- IIS fallback guard.
	}

	return true;
}

/**
 * Append one sanitized JSONL tracking record safely using LOCK_EX.
 *
 * @param array<string, mixed> $record Validated non-PII event payload.
 * @return true|WP_Error
 */
function university_write_tracking_log( $record ) {
	$log_paths = university_get_tracking_log_paths();
	if ( empty( $log_paths ) ) {
		return new WP_Error( 'university_no_log_paths', __( 'No tracking log paths configured.', 'university-theme' ) );
	}

	$line_payload = array(
		'timestamp'    => gmdate( 'c' ),
		'type'         => isset( $record['type'] ) ? (string) $record['type'] : 'click',
		'event'        => isset( $record['event'] ) ? (string) $record['event'] : '',
		'label'        => isset( $record['label'] ) ? (string) $record['label'] : '',
		'page_url'     => isset( $record['page_url'] ) ? (string) $record['page_url'] : '',
		'content_data' => isset( $record['content_data'] ) && is_array( $record['content_data'] ) ? $record['content_data'] : array(),
	);

	$json_line = wp_json_encode( $line_payload, JSON_UNESCAPED_SLASHES );
	if ( false === $json_line || '' === $json_line ) {
		return new WP_Error( 'university_log_encode_failed', __( 'Failed to encode tracking event.', 'university-theme' ) );
	}
	$json_line .= "\n";

	$wrote_any = false;
	$last_err  = null;

	foreach ( $log_paths as $path ) {
		$dir_check = university_ensure_tracking_log_dir( dirname( $path ) );
		if ( is_wp_error( $dir_check ) ) {
			$last_err = $dir_check;
			continue;
		}

		$fp = @fopen( $path, 'ab' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen,WordPress.PHP.NoSilencedErrors.Discouraged -- Required for atomic flock(LOCK_EX) append.
		if ( false === $fp ) {
			$last_err = new WP_Error( 'university_log_open_failed', __( 'Unable to open tracking log file.', 'university-theme' ) );
			continue;
		}

		$locked = flock( $fp, LOCK_EX );
		if ( ! $locked ) {
			fclose( $fp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			$last_err = new WP_Error( 'university_log_lock_failed', __( 'Unable to lock tracking log file.', 'university-theme' ) );
			continue;
		}

		$bytes = fwrite( $fp, $json_line ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fflush( $fp );
		flock( $fp, LOCK_UN );
		fclose( $fp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		if ( false === $bytes || $bytes < strlen( $json_line ) ) {
			$last_err = new WP_Error( 'university_log_write_failed', __( 'Failed writing tracking log entry.', 'university-theme' ) );
			continue;
		}

		$wrote_any = true;
	}

	if ( ! $wrote_any ) {
		return $last_err instanceof WP_Error
			? $last_err
			: new WP_Error( 'university_log_write_failed', __( 'Unable to record tracking event.', 'university-theme' ) );
	}

	return true;
}
