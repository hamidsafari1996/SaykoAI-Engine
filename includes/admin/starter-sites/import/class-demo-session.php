<?php
/**
 * Demo import session storage.
 *
 * @package SaykoAI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores and retrieves the demo package during import.
 */
class SaykoAI_Starter_Demo_Session {

	const OPTION_INSTALLING = 'saykoai_installing_demo';
	const OPTION_CURRENT    = 'saykoai_current_demo';
	const OPTION_LAST       = 'saykoai_starter_last_import';

	public static function get_installing_demo() {
		$data = get_option( self::OPTION_INSTALLING, array() );

		if ( ! is_array( $data ) ) {
			$data = array();
		}

		if ( ! empty( $data['demo'] ) && is_string( $data['demo'] ) ) {
			$decoded      = json_decode( $data['demo'], true );
			$data['demo'] = is_array( $decoded ) ? $decoded : array();
		}

		if (
			! empty( $data['content_file'] )
			&& is_string( $data['content_file'] )
			&& file_exists( $data['content_file'] )
		) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$content = file_get_contents( $data['content_file'] );

			if ( false !== $content && is_array( $data['demo'] ) ) {
				$data['demo']['content'] = $content;
			}
		}

		if (
			! empty( $data['fluentforms_file'] )
			&& is_string( $data['fluentforms_file'] )
			&& file_exists( $data['fluentforms_file'] )
		) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$fluentforms = file_get_contents( $data['fluentforms_file'] );

			if ( false !== $fluentforms && is_array( $data['demo'] ) ) {
				$decoded = json_decode( $fluentforms, true );
				if ( JSON_ERROR_NONE === json_last_error() && is_array( $decoded ) ) {
					$data['demo']['fluentforms'] = $decoded;
				}
			}
		}

		return $data;
	}

	public static function get_storage_dir() {
		$upload = wp_upload_dir();

		if ( ! empty( $upload['error'] ) ) {
			return false;
		}

		$dir = trailingslashit( $upload['basedir'] ) . 'saykoai-starter';

		if ( ! file_exists( $dir ) ) {
			wp_mkdir_p( $dir );
		}

		return $dir;
	}

	public static function store_installing_demo( $demo ) {
		if ( ! is_array( $demo ) ) {
			return false;
		}

		$content      = isset( $demo['content'] ) ? $demo['content'] : '';
		$fluentforms  = isset( $demo['fluentforms'] ) ? $demo['fluentforms'] : null;
		$package_meta = $demo;
		unset( $package_meta['content'], $package_meta['fluentforms'] );

		$storage = array(
			'demo'     => wp_json_encode( $package_meta ),
			'site_url' => isset( $demo['site_url'] ) ? $demo['site_url'] : '',
		);

		$dir = self::get_storage_dir();

		// ====================================================================
		// SAYKOAI-DIAGNOSTIC (temporary - remove once fluentforms issue fixed)
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		error_log( sprintf(
			'SAYKOAI-DIAGNOSTIC demo session: storage dir=%s, fluentforms in $demo=%s (count=%d)',
			$dir ? $dir : '(false/unavailable)',
			isset( $demo['fluentforms'] ) && is_array( $demo['fluentforms'] ) ? 'yes' : 'no',
			isset( $demo['fluentforms'] ) && is_array( $demo['fluentforms'] ) ? count( $demo['fluentforms'] ) : -1
		) );
		// ====================================================================

		if ( $dir && '' !== $content ) {
			$content_file = trailingslashit( $dir ) . 'import-' . get_current_user_id() . '.xml';

			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			if ( false !== file_put_contents( $content_file, $content ) ) {
				$storage['content_file'] = $content_file;
			} else {
				$storage['demo'] = wp_json_encode( $demo );
			}
		} else {
			$storage['demo'] = wp_json_encode( $demo );
		}

		// IMPORTANT (SAYKOAI-FIX): this block must guarantee fluentforms data
		// ends up SOMEWHERE (either its own file, or embedded directly in
		// $storage['demo']) - never silently dropped.
		//
		// The original version only attempted to save fluentforms at all
		// when $dir (the uploads storage directory) was truthy, with NO
		// fallback for when it wasn't. That's inconsistent with how
		// $content is handled above, which always falls back to embedding
		// directly in $storage['demo'] if the directory or file write isn't
		// available. On hosts where get_storage_dir()/wp_upload_dir() or
		// file_put_contents() fail, $dir can be false, and the old
		// "if ($dir && ...)" block below was skipped entirely - fluentforms
		// data vanished with no error anywhere.
		if ( ! empty( $fluentforms ) && is_array( $fluentforms ) ) {
			$fluentforms_saved = false;

			if ( $dir ) {
				$fluentforms_file = trailingslashit( $dir ) . 'import-fluentforms-' . get_current_user_id() . '.json';

				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
				if ( false !== file_put_contents( $fluentforms_file, wp_json_encode( $fluentforms ) ) ) {
					$storage['fluentforms_file'] = $fluentforms_file;
					$fluentforms_saved           = true;
				}
			}

			if ( ! $fluentforms_saved ) {
				// Embed directly into $storage['demo'] rather than losing it.
				$decoded = is_string( $storage['demo'] ) ? json_decode( $storage['demo'], true ) : null;
				if ( ! is_array( $decoded ) ) {
					$decoded = $package_meta;
				}
				$decoded['fluentforms'] = $fluentforms;
				$storage['demo']        = wp_json_encode( $decoded );
			}
		}

		update_option( self::OPTION_INSTALLING, $storage );

		return true;
	}

	public static function clear_installing_demo() {
		$data = get_option( self::OPTION_INSTALLING, array() );

		if (
			is_array( $data )
			&& ! empty( $data['content_file'] )
			&& is_string( $data['content_file'] )
			&& file_exists( $data['content_file'] )
		) {
			wp_delete_file( $data['content_file'] );
		}

		if (
			is_array( $data )
			&& ! empty( $data['fluentforms_file'] )
			&& is_string( $data['fluentforms_file'] )
			&& file_exists( $data['fluentforms_file'] )
		) {
			wp_delete_file( $data['fluentforms_file'] );
		}

		delete_option( self::OPTION_INSTALLING );
	}

	public static function register_current_demo( $slug, $name = '' ) {
		update_option(
			self::OPTION_CURRENT,
			array(
				'slug' => sanitize_title( $slug ),
				'name' => sanitize_text_field( $name ),
				'time' => time(),
			)
		);
	}

	/**
	 * Clear the record of which starter demo is installed.
	 */
	public static function clear_current_demo() {
		delete_option( self::OPTION_CURRENT );
	}

	/**
	 * Get the slug of the demo that was last installed successfully.
	 *
	 * @return array{slug: string, name: string}
	 */
	public static function get_current_demo() {
		$data = get_option( self::OPTION_CURRENT, array() );

		if ( ! is_array( $data ) || empty( $data['slug'] ) ) {
			return array(
				'slug' => '',
				'name' => '',
			);
		}

		return array(
			'slug' => sanitize_title( $data['slug'] ),
			'name' => isset( $data['name'] ) ? (string) $data['name'] : '',
		);
	}

	/**
	 * Whether a starter demo has been installed on this site.
	 *
	 * @param string $slug Demo slug.
	 * @return bool
	 */
	public static function is_demo_installed( $slug ) {
		if ( ! $slug ) {
			return false;
		}

		return self::get_current_demo()['slug'] === sanitize_title( $slug );
	}

	public static function is_plugin_active_by_slug( $slug ) {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		foreach ( get_plugins() as $plugin_file => $data ) {
			$parts = explode( '/', $plugin_file );
			if ( strtolower( $parts[0] ) === strtolower( $slug ) ) {
				return is_plugin_active( $plugin_file );
			}
		}

		return false;
	}

	public static function get_plugins_status( $plugins ) {
		$status = array();

		if ( ! is_array( $plugins ) ) {
			return $status;
		}

		foreach ( $plugins as $plugin ) {
			$plugin = sanitize_key( $plugin );
			if ( $plugin ) {
				$status[ $plugin ] = self::is_plugin_active_by_slug( $plugin );
			}
		}

		return $status;
	}
}