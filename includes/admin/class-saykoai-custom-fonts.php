<?php
/**
 * SaykoAI Custom Fonts Handler
 *
 * Handles font upload, storage, and integration with the Font Manager.
 *
 * @package SaykoAI
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SaykoAI Custom Fonts class
 */
class SaykoAI_Custom_Fonts {

	/**
	 * Option key for storing custom fonts
	 */
	const OPTION_KEY = 'saykoai_custom_fonts';

	/**
	 * Upload subdirectory
	 */
	const UPLOAD_SUBDIR = 'saykoai-fonts';

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'wp_ajax_saykoai_upload_custom_font', array( $this, 'ajax_upload_font' ) );
		add_action( 'wp_ajax_saykoai_delete_custom_font', array( $this, 'ajax_delete_font' ) );
		add_action( 'wp_ajax_saykoai_toggle_font_preload', array( $this, 'ajax_toggle_preload' ) );
	}

	/**
	 * Infer font weight and style from filename.
	 *
	 * @param string $filename Filename without path.
	 * @return array [weight, style]
	 */
	private static function infer_weight_style_from_filename( $filename ) {
		$base  = pathinfo( $filename, PATHINFO_FILENAME );
		$style = 'normal';
		$weight = '400';
		$lower = strtolower( $base );
		if ( strpos( $lower, 'italic' ) !== false ) {
			$style = 'italic';
		}
		if ( preg_match( '/\b(thin|hairline)\b/i', $base ) ) {
			$weight = '100';
		} elseif ( preg_match( '/\bextralight|ultralight\b/i', $base ) ) {
			$weight = '200';
		} elseif ( preg_match( '/\blight\b/i', $base ) ) {
			$weight = '300';
		} elseif ( preg_match( '/\bregular|normal|book\b/i', $base ) || preg_match( '/-400(?:i)?$/i', $base ) ) {
			$weight = '400';
		} elseif ( preg_match( '/\bmedium\b/i', $base ) ) {
			$weight = '500';
		} elseif ( preg_match( '/\bsemibold|demibold|demi\b/i', $base ) ) {
			$weight = '600';
		} elseif ( preg_match( '/\bbold\b/i', $base ) ) {
			$weight = '700';
		} elseif ( preg_match( '/\bextrabold|ultrabold\b/i', $base ) ) {
			$weight = '800';
		} elseif ( preg_match( '/\bblack|heavy\b/i', $base ) ) {
			$weight = '900';
		} elseif ( preg_match( '/(\d{3})/', $base, $m ) ) {
			$weight = $m[1];
		}
		return array( $weight, $style );
	}

	/**
	 * Get all custom fonts
	 *
	 * @return array
	 */
	public static function get_fonts() {
		$fonts = get_option( self::OPTION_KEY, array() );
		return is_array( $fonts ) ? $fonts : array();
	}

	/**
	 * Get unique font family names from custom fonts (for dropdown)
	 *
	 * @return array
	 */
	public static function get_font_families() {
		$fonts   = self::get_fonts();
		$families = array();
		foreach ( $fonts as $entry ) {
			if ( ! empty( $entry['family'] ) ) {
				$families[ $entry['family'] ] = $entry['family'];
			}
		}
		return array_unique( $families );
	}

	/**
	 * Get custom font entries for a given family (for @font-face generation)
	 *
	 * @param string $family Font family name.
	 * @return array
	 */
	public static function get_entries_for_family( $family ) {
		$fonts  = self::get_fonts();
		$result = array();
		foreach ( $fonts as $id => $entry ) {
			$has_file = ! empty( $entry['file_url'] ) || ! empty( $entry['woff_url'] ) || ! empty( $entry['ttf_url'] );
			if ( isset( $entry['family'] ) && $entry['family'] === $family && $has_file ) {
				$result[ $id ] = $entry;
			}
		}
		return $result;
	}

	/**
	 * Check if a font family is a custom font
	 *
	 * @param string $family Font family name.
	 * @return bool
	 */
	public static function is_custom_font( $family ) {
		$families = self::get_font_families();
		return isset( $families[ $family ] );
	}

	/**
	 * Get preload URLs for custom fonts marked for preload
	 *
	 * @return array
	 */
	public static function get_preload_urls() {
		$fonts = self::get_fonts();
		$urls  = array();
		foreach ( $fonts as $entry ) {
			if ( empty( $entry['preload'] ) ) {
				continue;
			}
			$url = ! empty( $entry['file_url'] ) ? $entry['file_url'] : ( ! empty( $entry['woff_url'] ) ? $entry['woff_url'] : ( ! empty( $entry['ttf_url'] ) ? $entry['ttf_url'] : '' ) );
			if ( $url ) {
				$urls[] = $url;
			}
		}
		return $urls;
	}

	/**
	 * Initialize the WordPress filesystem API.
	 *
	 * @return bool
	 */
	private function init_wp_filesystem() {
		global $wp_filesystem;

		if ( $wp_filesystem instanceof WP_Filesystem_Base ) {
			return true;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';

		if ( ! WP_Filesystem( false, ABSPATH, true ) ) {
			return false;
		}

		return $wp_filesystem instanceof WP_Filesystem_Base;
	}

	/**
	 * Whether a PHP upload temp path is usable.
	 *
	 * @param string $tmp_name Temp file path from $_FILES.
	 * @return bool
	 */
	private function is_valid_upload_tmp_file( $tmp_name ) {
		if ( ! is_string( $tmp_name ) || '' === $tmp_name ) {
			return false;
		}

		if ( is_uploaded_file( $tmp_name ) ) {
			return true;
		}

		// Some Windows / local stacks fail is_uploaded_file() even for legitimate uploads.
		return is_readable( $tmp_name );
	}

	/**
	 * Map a PHP upload error code to a readable message.
	 *
	 * @param int $error PHP upload error constant.
	 * @return string
	 */
	private function get_upload_error_message( $error ) {
		switch ( (int) $error ) {
			case UPLOAD_ERR_INI_SIZE:
			case UPLOAD_ERR_FORM_SIZE:
				return __( 'The font file exceeds the server upload size limit.', 'saykoai-companion' );
			case UPLOAD_ERR_PARTIAL:
				return __( 'The font file was only partially uploaded. Please try again.', 'saykoai-companion' );
			case UPLOAD_ERR_NO_FILE:
				return __( 'Please select a .woff2 font file.', 'saykoai-companion' );
			default:
				return __( 'The font file could not be uploaded.', 'saykoai-companion' );
		}
	}

	/**
	 * Validate and normalize a single uploaded file payload.
	 *
	 * @param array|null $file     Upload field from $_FILES.
	 * @param bool       $required Whether the field must contain a successful upload.
	 * @return array|null|WP_Error Normalized file array, null when optional and absent, or error.
	 */
	private function normalize_uploaded_file( $file, $required = false ) {
		if ( ! is_array( $file ) ) {
			return $required
				? new WP_Error( 'no_file', __( 'Please select a .woff2 font file.', 'saykoai-companion' ) )
				: null;
		}

		if ( ! isset( $file['error'] ) ) {
			return $required
				? new WP_Error( 'invalid_file', __( 'The font file could not be uploaded.', 'saykoai-companion' ) )
				: null;
		}

		$error = (int) $file['error'];

		if ( UPLOAD_ERR_NO_FILE === $error ) {
			return $required
				? new WP_Error( 'no_file', __( 'Please select a .woff2 font file.', 'saykoai-companion' ) )
				: null;
		}

		if ( UPLOAD_ERR_OK !== $error ) {
			return $required
				? new WP_Error( 'upload_error', $this->get_upload_error_message( $error ) )
				: null;
		}

		$tmp_name = isset( $file['tmp_name'] ) ? $file['tmp_name'] : '';
		if ( ! $this->is_valid_upload_tmp_file( $tmp_name ) ) {
			return $required
				? new WP_Error( 'invalid_tmp_file', __( 'The font file could not be read after upload.', 'saykoai-companion' ) )
				: null;
		}

		$name = isset( $file['name'] ) ? sanitize_file_name( wp_unslash( $file['name'] ) ) : '';

		return array(
			'name'     => $name,
			'type'     => isset( $file['type'] ) ? sanitize_mime_type( wp_unslash( $file['type'] ) ) : '',
			'tmp_name' => $tmp_name,
			'error'    => $error,
			'size'     => isset( $file['size'] ) ? absint( $file['size'] ) : 0,
		);
	}

	/**
	 * Save a validated upload into uploads/saykoai-fonts/{subdir}/.
	 *
	 * Uses WP_Filesystem instead of move_uploaded_file() for Plugin Check compliance.
	 *
	 * @param array  $file   Validated upload file array.
	 * @param string $subdir Target subdirectory slug.
	 * @return array|WP_Error Upload result with url/file keys or error.
	 */
	private function save_uploaded_font_file( $file, $subdir ) {
		$upload = wp_upload_dir();
		if ( ! empty( $upload['error'] ) ) {
			return new WP_Error( 'upload_dir', $upload['error'] );
		}

		$target_dir = trailingslashit( $upload['basedir'] ) . self::UPLOAD_SUBDIR . '/' . $subdir;
		if ( ! wp_mkdir_p( $target_dir ) ) {
			return new WP_Error(
				'mkdir_failed',
				__( 'Could not create the font upload directory.', 'saykoai-companion' )
			);
		}

		$fname = ! empty( $file['name'] ) ? $file['name'] : 'font.woff2';
		$fname = sanitize_file_name( $fname );
		if ( empty( $fname ) ) {
			$ext   = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
			$fname = 'font.' . ( $ext ? $ext : 'woff2' );
		}

		$filepath = trailingslashit( $target_dir ) . $fname;

		if ( ! $this->init_wp_filesystem() ) {
			return new WP_Error(
				'filesystem_unavailable',
				__( 'WordPress filesystem is not available.', 'saykoai-companion' )
			);
		}

		global $wp_filesystem;

		if ( ! $wp_filesystem->copy( $file['tmp_name'], $filepath, true ) ) {
			return new WP_Error(
				'copy_failed',
				__( 'Failed to save the uploaded file.', 'saykoai-companion' )
			);
		}

		return array(
			'file' => $filepath,
			'url'  => trailingslashit( $upload['baseurl'] ) . self::UPLOAD_SUBDIR . '/' . $subdir . '/' . $fname,
		);
	}

	/**
	 * Remove a directory when it contains no files.
	 *
	 * @param string $dir_path Absolute directory path.
	 * @return void
	 */
	private function remove_directory_if_empty( $dir_path ) {
		if ( ! $this->init_wp_filesystem() ) {
			return;
		}

		global $wp_filesystem;

		if ( ! $wp_filesystem->is_dir( $dir_path ) ) {
			return;
		}

		$contents = $wp_filesystem->dirlist( $dir_path );
		if ( empty( $contents ) ) {
			$wp_filesystem->rmdir( $dir_path, false );
		}
	}

	/**
	 * AJAX: Upload custom font
	 */
	public function ajax_upload_font() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'saykoai-companion' ) ), 403 );
		}
		check_ajax_referer( 'saykoai_custom_fonts', 'nonce' );

		$family = isset( $_POST['family'] ) ? sanitize_text_field( wp_unslash( $_POST['family'] ) ) : '';
		$preload = isset( $_POST['preload'] )
			? wp_validate_boolean( sanitize_text_field( wp_unslash( $_POST['preload'] ) ) )
			: false;

		if ( empty( $family ) ) {
			wp_send_json_error( array( 'message' => __( 'Font family name is required.', 'saykoai-companion' ) ), 400 );
		}

		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- $_FILES array is validated and sanitized field-by-field inside normalize_uploaded_file().
		$woff2_file = ( isset( $_FILES['file'] ) && is_array( $_FILES['file'] ) ) ? $_FILES['file'] : null;
		$woff_file  = ( isset( $_FILES['file_woff'] ) && is_array( $_FILES['file_woff'] ) ) ? $_FILES['file_woff'] : null;
		$ttf_file   = ( isset( $_FILES['file_ttf'] ) && is_array( $_FILES['file_ttf'] ) ) ? $_FILES['file_ttf'] : null;
		// phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		
		$woff2 = $this->normalize_uploaded_file( $woff2_file, true );
		$woff  = $this->normalize_uploaded_file( $woff_file );
		$ttf   = $this->normalize_uploaded_file( $ttf_file );

		if ( is_wp_error( $woff2 ) ) {
			wp_send_json_error( array( 'message' => $woff2->get_error_message() ) );
		}

		if ( ! is_array( $woff2 ) ) {
			wp_send_json_error( array( 'message' => __( 'Please select a .woff2 font file.', 'saykoai-companion' ) ) );
		}

		$ext = strtolower( pathinfo( $woff2['name'], PATHINFO_EXTENSION ) );
		if ( 'woff2' !== $ext ) {
			wp_send_json_error( array( 'message' => __( 'The required file must be .woff2. WOFF and TTF are optional.', 'saykoai-companion' ) ), 400 );
		}

		$id     = wp_generate_uuid4();
		$slug   = sanitize_title( $family );
		$subdir = $slug . '-' . substr( $id, 0, 8 );
		$entry  = array(
			'family'  => $family,
			'weight'  => '400',
			'style'   => 'normal',
			'preload' => $preload,
		);

		$files_to_save = array( array( 'file' => $woff2, 'key' => 'file_url' ) );
		if ( $woff ) {
			$woff_ext = strtolower( pathinfo( $woff['name'], PATHINFO_EXTENSION ) );
			if ( 'woff' === $woff_ext ) {
				$files_to_save[] = array( 'file' => $woff, 'key' => 'woff_url' );
			}
		}
		if ( $ttf ) {
			$ttf_ext = strtolower( pathinfo( $ttf['name'], PATHINFO_EXTENSION ) );
			if ( 'ttf' === $ttf_ext ) {
				$files_to_save[] = array( 'file' => $ttf, 'key' => 'ttf_url' );
			}
		}

		foreach ( $files_to_save as $idx => $item ) {
			$uploaded = $this->save_uploaded_font_file( $item['file'], $subdir );
			if ( is_wp_error( $uploaded ) ) {
				wp_send_json_error(
					array(
						'message' => $uploaded->get_error_message(),
					)
				);
			}

			$entry[ $item['key'] ] = $uploaded['url'];
			if ( 0 === $idx ) {
				$fname = basename( $uploaded['file'] );
				list( $entry['weight'], $entry['style'] ) = self::infer_weight_style_from_filename( $fname );
			}
		}

		$fonts        = self::get_fonts();
		$fonts[ $id ] = $entry;
		update_option( self::OPTION_KEY, $fonts );

		wp_send_json_success(
			array(
				'id'      => $id,
				'family'  => $family,
				'preload' => $preload,
			)
		);
	}

	/**
	 * AJAX: Delete custom font
	 */
	public function ajax_delete_font() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'saykoai-companion' ) ), 403 );
		}
		check_ajax_referer( 'saykoai_custom_fonts', 'nonce' );

		$id = isset( $_POST['id'] ) ? sanitize_text_field( wp_unslash( $_POST['id'] ) ) : '';
		if ( empty( $id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid font ID.', 'saykoai-companion' ) ), 400 );
		}

		$fonts = self::get_fonts();
		if ( ! isset( $fonts[ $id ] ) ) {
			wp_send_json_error( array( 'message' => __( 'Font not found.', 'saykoai-companion' ) ), 404 );
		}

		$entry      = $fonts[ $id ];
		$upload_dir = wp_upload_dir();
		$url_keys   = array( 'file_url', 'woff_url', 'ttf_url' );
		$dir_path   = null;
		foreach ( $url_keys as $key ) {
			if ( empty( $entry[ $key ] ) ) {
				continue;
			}
			$rel_path  = str_replace( $upload_dir['baseurl'] . '/', '', $entry[ $key ] );
			$file_path = $upload_dir['basedir'] . '/' . $rel_path;
			if ( file_exists( $file_path ) ) {
				wp_delete_file( $file_path );
			}
			if ( null === $dir_path ) {
				$dir_path = dirname( $file_path );
			}
		}
		if ( $dir_path ) {
			$this->remove_directory_if_empty( $dir_path );
		}

		unset( $fonts[ $id ] );
		update_option( self::OPTION_KEY, $fonts );

		wp_send_json_success( array( 'deleted' => true ) );
	}

	/**
	 * AJAX: Toggle preload for a font
	 */
	public function ajax_toggle_preload() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'saykoai-companion' ) ), 403 );
		}
		check_ajax_referer( 'saykoai_custom_fonts', 'nonce' );

		$id      = isset( $_POST['id'] ) ? sanitize_text_field( wp_unslash( $_POST['id'] ) ) : '';
		$preload = isset( $_POST['preload'] )
			? wp_validate_boolean( sanitize_text_field( wp_unslash( $_POST['preload'] ) ) )
			: false;

		if ( empty( $id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid font ID.', 'saykoai-companion' ) ), 400 );
		}

		$fonts = self::get_fonts();
		if ( ! isset( $fonts[ $id ] ) ) {
			wp_send_json_error( array( 'message' => __( 'Font not found.', 'saykoai-companion' ) ), 404 );
		}

		$fonts[ $id ]['preload'] = $preload;
		update_option( self::OPTION_KEY, $fonts );

		wp_send_json_success( array( 'preload' => $preload ) );
	}

	/**
	 * Generate @font-face CSS for custom fonts
	 *
	 * @return string
	 */
	public static function generate_font_face_css() {
		$fonts = self::get_fonts();
		$css   = '';
		foreach ( $fonts as $entry ) {
			$has_file = ! empty( $entry['file_url'] ) || ! empty( $entry['woff_url'] ) || ! empty( $entry['ttf_url'] );
			if ( empty( $entry['family'] ) || ! $has_file ) {
				continue;
			}
			$family = sanitize_text_field( $entry['family'] );
			$weight = isset( $entry['weight'] ) ? $entry['weight'] : '400';
			$style  = isset( $entry['style'] ) ? $entry['style'] : 'normal';

			$src_parts = array();
			if ( ! empty( $entry['file_url'] ) ) {
				$src_parts[] = "url('" . esc_url( $entry['file_url'] ) . "') format('woff2')";
			}
			if ( ! empty( $entry['woff_url'] ) ) {
				$src_parts[] = "url('" . esc_url( $entry['woff_url'] ) . "') format('woff')";
			}
			if ( ! empty( $entry['ttf_url'] ) ) {
				$src_parts[] = "url('" . esc_url( $entry['ttf_url'] ) . "') format('truetype')";
			}
			if ( empty( $src_parts ) ) {
				continue;
			}

			$css .= "@font-face {\n";
			$css .= "  font-family: '{$family}';\n";
			$css .= "  font-style: {$style};\n";
			$css .= "  font-weight: {$weight};\n";
			$css .= "  font-display: swap;\n";
			$css .= "  src: " . implode( ', ', $src_parts ) . ";\n";
			$css .= "}\n\n";
		}
		return $css;
	}
}
