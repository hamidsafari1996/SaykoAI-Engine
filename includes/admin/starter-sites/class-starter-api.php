<?php
/**
 * Remote starter sites API client.
 *
 * @package SaykoAI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fetches demo catalog and packages from demo-transfer-host.
 */
class SaykoAI_Starter_API {

	const DEFAULT_API_URL = 'https://saykoai.site/demo';
	const TIMEOUT         = 120;
	const CACHE_KEY               = 'saykoai_starter_catalog';
	const CACHE_TTL               = 900;
	const CONSENT_OPTION          = 'saykoai_allow_remote_starter_sites';

	/**
	 * Whether the site admin opted in to loading starter sites from saykoai.site.
	 *
	 * @return bool
	 */
	public static function has_remote_consent() {
		return (bool) get_option( self::CONSENT_OPTION, false );
	}

	/**
	 * Record explicit admin consent to contact the remote demo catalog.
	 *
	 * @return void
	 */
	public static function grant_remote_consent() {
		update_option( self::CONSENT_OPTION, 1, false );
	}

	public static function get_api_url() {
		$url = get_option( 'saykoai_starter_sites_api_url', self::DEFAULT_API_URL );
		$url = apply_filters( 'saykoai_starter_sites_api_url', $url );
		$url = untrailingslashit( trim( $url ) );

		return $url ? $url : self::DEFAULT_API_URL;
	}

	public static function normalize_base_url( $url ) {
		$url = untrailingslashit( trim( $url ) );

		if ( ! $url ) {
			return '';
		}

		if ( ! preg_match( '#^https?://#i', $url ) ) {
			$url = 'http://' . $url;
		}

		return $url;
	}

	public static function get_rest_url( $base_url, $path = '' ) {
		$base = self::normalize_base_url( $base_url );
		$path = ltrim( $path, '/' );

		return $base . '/wp-json/demo-transfer/v1/' . $path;
	}

	public static function request( $url, $extra_headers = array() ) {
		$headers = array_merge(
			array( 'Accept' => 'application/json' ),
			$extra_headers
		);
		$response = wp_remote_get(
			$url,
			array(
				'timeout'   => self::TIMEOUT,
				'sslverify' => true,
				'headers'   => $headers,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = wp_remote_retrieve_body( $response );

		if ( 200 !== (int) $code ) {
			$error_data = json_decode( $body, true );
			$message    = sprintf(
				/* translators: %d: HTTP status code */
				__( 'Remote API returned HTTP %d.', 'saykoai-companion' ),
				$code
			);

			if ( is_array( $error_data ) && ! empty( $error_data['message'] ) && is_string( $error_data['message'] ) ) {
				$message = $error_data['message'];
			}

			return new WP_Error(
				'remote_api_error',
				$message,
				array(
					'status' => (int) $code,
				)
			);
		}

		$data = json_decode( $body, true );

		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $data ) ) {
			return new WP_Error(
				'remote_api_error',
				__( 'Remote API returned invalid JSON.', 'saykoai-companion' )
			);
		}

		return $data;
	}

	public static function get_catalog( $base_url = null, $force = false ) {
		if ( ! self::has_remote_consent() ) {
			return new WP_Error(
				'consent_required',
				__( 'Remote starter sites are not loaded until you agree to download the catalog from saykoai.site.', 'saykoai-companion' )
			);
		}

		if ( ! $force ) {
			$cached = get_transient( self::CACHE_KEY );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$url  = self::get_rest_url( $base_url ? $base_url : self::get_api_url(), 'demos' );
		$data = self::request( $url );

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		if ( ! isset( $data[0] ) && ! empty( $data ) ) {
			$data = array_values( $data );
		}

		$catalog = is_array( $data ) ? $data : array();
		set_transient( self::CACHE_KEY, $catalog, self::CACHE_TTL );

		return $catalog;
	}

	/**
	 * Find a demo entry in the cached catalog by slug.
	 *
	 * @param string      $slug     Demo slug.
	 * @param string|null $base_url Optional API base URL.
	 * @return array<string, mixed>|null
	 */
	public static function get_catalog_demo( $slug, $base_url = null ) {
		$slug = sanitize_title( $slug );

		if ( ! $slug ) {
			return null;
		}

		$catalog = self::get_catalog( $base_url );

		if ( is_wp_error( $catalog ) || ! is_array( $catalog ) ) {
			return null;
		}

		foreach ( $catalog as $demo ) {
			if ( ! is_array( $demo ) ) {
				continue;
			}

			$demo_slug = isset( $demo['slug'] ) ? sanitize_title( $demo['slug'] ) : '';

			if ( $demo_slug === $slug ) {
				return $demo;
			}
		}

		return null;
	}

	public static function get_demo_package( $slug, $base_url = null ) {
		if ( ! self::has_remote_consent() ) {
			return new WP_Error(
				'consent_required',
				__( 'Remote starter sites are not loaded until you agree to download the catalog from saykoai.site.', 'saykoai-companion' )
			);
		}

		$slug = sanitize_title( $slug );
	
		if ( ! $slug ) {
			return new WP_Error( 'invalid_slug', __( 'Invalid demo slug.', 'saykoai-companion' ) );
		}
	
		$url = self::get_rest_url( $base_url ? $base_url : self::get_api_url(), 'demos/' . $slug );
	
		$license_key = SaykoAI_Starter_License::get_request_license_key();
		$headers      = array();
	
		if ( '' !== $license_key ) {
			$headers['X-SaykoAI-License-Key'] = $license_key;
		}
	
		$data = self::request( $url, $headers );

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		if ( empty( $data['content'] ) ) {
			return new WP_Error(
				'invalid_package',
				__( 'Remote demo package is missing content.', 'saykoai-companion' )
			);
		}

		return $data;
	}

	public static function normalize_demo_for_display( $demo ) {
		if ( ! is_array( $demo ) ) {
			return array();
		}

		$slug = isset( $demo['slug'] ) ? sanitize_title( $demo['slug'] ) : '';

		$plugins = isset( $demo['plugins'] ) && is_array( $demo['plugins'] ) ? $demo['plugins'] : array();
		$plugins = array_values(
			array_unique(
				array_merge(
					SaykoAI_Admin::get_starter_required_plugins(),
					$plugins
				)
			)
		);
		$plugins = SaykoAI_Admin::filter_starter_wizard_plugins( $plugins );

		return array(
			'slug'        => $slug,
			'name'        => isset( $demo['name'] ) ? sanitize_text_field( $demo['name'] ) : $slug,
			'tags'        => isset( $demo['tags'] ) && is_array( $demo['tags'] ) ? $demo['tags'] : array(),
			'plugins'     => $plugins,
			'screenshot'  => isset( $demo['screenshot'] ) ? esc_url_raw( $demo['screenshot'] ) : '',
			'preview_url' => isset( $demo['preview_url'] ) ? esc_url_raw( $demo['preview_url'] ) : '',
			'site_url'    => isset( $demo['site_url'] ) ? esc_url_raw( $demo['site_url'] ) : '',
			'pro'         => ! empty( $demo['pro'] ),
		);
	}
}