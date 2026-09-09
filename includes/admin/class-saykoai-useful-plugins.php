<?php
/**
 * Useful Plugins tab — install, activate, and deactivate recommended plugins.
 *
 * @package SaykoAI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Useful Plugins handler.
 */
class SaykoAI_Useful_Plugins {

	const NONCE_ACTION = 'saykoai_useful_plugins';

	/**
	 * Hosted plugin slugs installed from the demo-transfer API.
	 *
	 * @return string[]
	 */
	public static function get_hosted_plugin_slugs() {
		return array(
			'saykoai-blocks',
		);
	}

	/**
	 * All plugin slugs manageable from the Useful Plugins tab.
	 *
	 * @return string[]
	 */
	public static function get_manageable_plugin_slugs() {
		return array_merge( self::get_repo_plugin_slugs(), self::get_hosted_plugin_slugs() );
	}

	/**
	 * WordPress.org plugin slugs managed from the Useful Plugins tab.
	 *
	 * @return string[]
	 */
	public static function get_repo_plugin_slugs() {
		return array(
			'stackable-ultimate-gutenberg-blocks',
			'greenshift-animation-and-page-builder-blocks',
			'fluentform',
			'saykoai-companion',
		);
	}

	/**
	 * Friendly message when a plugin is not yet on WordPress.org.
	 *
	 * @return string
	 */
	public static function get_org_unavailable_message() {
		return __( 'This feature will soon be available through the official WordPress.org repository.', 'saykoai-companion' );
	}

	/**
	 * Whether a plugin slug is listed on WordPress.org with a download link.
	 *
	 * @param string $slug Plugin slug.
	 * @return bool
	 */
	public static function is_wordpress_org_available( $slug ) {
		if ( ! function_exists( 'plugins_api' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
		}

		$api = plugins_api(
			'plugin_information',
			array(
				'slug'   => $slug,
				'fields' => array(
					'short_description' => false,
					'sections'          => false,
					'requires'            => false,
					'rating'            => false,
					'ratings'           => false,
					'downloaded'        => false,
					'last_updated'      => false,
					'added'             => false,
					'tags'              => false,
					'compatibility'     => false,
					'homepage'          => false,
					'donate_link'       => false,
				),
			)
		);

		return ! is_wp_error( $api ) && ! empty( $api->download_link );
	}

	/**
	 * Recommended plugins shown on the Useful Plugins tab.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_recommended_plugins() {
		$repo_plugins = array(
			'stackable-ultimate-gutenberg-blocks' => array(
				'name'        => __( 'Stackable – Gutenberg Blocks', 'saykoai-companion' ),
				'description' => __( 'A Library of Page Builder Gutenberg Blocks which will reimagine the way you use the WordPress Block Editor.', 'saykoai-companion' ),
			),
			'greenshift-animation-and-page-builder-blocks' => array(
				'name'        => __( 'Greenshift', 'saykoai-companion' ),
				'description' => __( 'Greenshift helps you create complex pages and animations without code skills and directly inside core editor.', 'saykoai-companion' ),
			),
			'fluentform' => array(
				'name'        => __( 'Fluent Forms', 'saykoai-companion' ),
				'description' => __( 'Build powerful contact and lead capture forms with a drag-and-drop builder, conditional logic, and integrations.', 'saykoai-companion' ),
			),
			'saykoai-companion' => array(
				'name'        => __( 'SaykoAI Companion', 'saykoai-companion' ),
				'description' => __( 'Advanced template engine and chat system with custom post types, AJAX handling, and AI integration for WordPress.', 'saykoai-companion' ),
			),
		);

		$plugins = array();

		foreach ( $repo_plugins as $slug => $plugin ) {
			$status        = self::get_plugin_status( $slug );
			$org_available = ( 'not_installed' !== $status ) || self::is_wordpress_org_available( $slug );
			$action        = ( 'not_installed' === $status && ! $org_available )
				? 'coming_soon'
				: self::get_action_for_status( $status );

			$plugins[ $slug ] = array_merge(
				$plugin,
				array(
					'manageable'          => true,
					'status'              => $status,
					'action'              => $action,
					'org_available'       => $org_available,
					'coming_soon_message' => self::get_org_unavailable_message(),
				)
			);
		}

		$hosted_plugins = array(
			'saykoai-blocks' => array(
				'name'        => __( 'SaykoAI Blocks', 'saykoai-companion' ),
				'description' => __( 'Gutenberg blocks for AI chat, prompts, and dynamic layouts that extend the SaykoAI experience in the block editor.', 'saykoai-companion' ),
			),
		);

		foreach ( $hosted_plugins as $slug => $plugin ) {
			$status = self::get_plugin_status( $slug );

			$plugins[ $slug ] = array_merge(
				$plugin,
				array(
					'manageable' => true,
					'status'     => $status,
					'action'     => self::get_action_for_status( $status ),
				)
			);
		}

		$plugins['paid-memberships-pro'] = array(
			'name'         => __( 'Paid Memberships Pro', 'saykoai-companion' ),
			'description'  => __( 'Create and manage membership levels, restrict content, and accept recurring payments on your WordPress site.', 'saykoai-companion' ),
			'download_note' => __( 'Register for free at paidmembershipspro.com, then download your preferred plugin package from their website.', 'saykoai-companion' ),
			'download_url' => 'https://www.paidmembershipspro.com/documentation/download/#h-1-download-your-preferred-plugin-package',
			'manageable'   => false,
			'status'       => 'not_installed',
			'action'       => 'external_download',
		);

		return $plugins;
	}

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_ajax_saykoai_useful_plugin_install', array( $this, 'ajax_install_plugin' ) );
		add_action( 'wp_ajax_saykoai_useful_plugin_activate', array( $this, 'ajax_activate_plugin' ) );
		add_action( 'wp_ajax_saykoai_useful_plugin_deactivate', array( $this, 'ajax_deactivate_plugin' ) );
	}

	/**
	 * AJAX: install a repo plugin.
	 */
	public function ajax_install_plugin() {
		if ( ! current_user_can( 'install_plugins' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to install plugins.', 'saykoai-companion' ) ), 403 );
		}

		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		$slug = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';

		if ( ! self::is_allowed_manageable_slug( $slug ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid plugin.', 'saykoai-companion' ) ), 400 );
		}

		if ( self::get_plugin_file_by_slug( $slug ) ) {
			wp_send_json_success( self::build_plugin_state_response( $slug ) );
		}

		if ( self::is_hosted_plugin_slug( $slug ) ) {
			$result = $this->install_from_host( $slug );
		} else {
			$result = $this->install_from_repo( $slug );
		}

		if ( is_wp_error( $result ) ) {
			$error_data = array( 'message' => $result->get_error_message() );

			if ( 'plugin_not_found' === $result->get_error_code() ) {
				$error_data['coming_soon'] = true;
			}

			wp_send_json_error( $error_data, 500 );
		}

		wp_send_json_success( self::build_plugin_state_response( $slug ) );
	}

	/**
	 * AJAX: activate a repo plugin.
	 */
	public function ajax_activate_plugin() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to activate plugins.', 'saykoai-companion' ) ), 403 );
		}

		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		$slug = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';

		if ( ! self::is_allowed_manageable_slug( $slug ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid plugin.', 'saykoai-companion' ) ), 400 );
		}

		$result = $this->activate_plugin( $slug );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 500 );
		}

		wp_send_json_success( self::build_plugin_state_response( $slug ) );
	}

	/**
	 * AJAX: deactivate a repo plugin.
	 */
	public function ajax_deactivate_plugin() {
		if ( ! current_user_can( 'deactivate_plugins' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to deactivate plugins.', 'saykoai-companion' ) ), 403 );
		}

		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		$slug = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';

		if ( ! self::is_allowed_manageable_slug( $slug ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid plugin.', 'saykoai-companion' ) ), 400 );
		}

		$plugin_file = self::get_plugin_file_by_slug( $slug );

		if ( ! $plugin_file ) {
			wp_send_json_error( array( 'message' => __( 'Plugin is not installed.', 'saykoai-companion' ) ), 404 );
		}

		if ( ! function_exists( 'deactivate_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		if ( ! is_plugin_active( $plugin_file ) ) {
			wp_send_json_success( self::build_plugin_state_response( $slug ) );
		}

		deactivate_plugins( $plugin_file );
		wp_clean_plugins_cache( false );

		wp_send_json_success( self::build_plugin_state_response( $slug ) );
	}

	/**
	 * @param string $slug Plugin slug.
	 * @return bool
	 */
	private static function is_allowed_manageable_slug( $slug ) {
		return in_array( $slug, self::get_manageable_plugin_slugs(), true );
	}

	/**
	 * @param string $slug Plugin slug.
	 * @return bool
	 */
	private static function is_hosted_plugin_slug( $slug ) {
		return in_array( $slug, self::get_hosted_plugin_slugs(), true );
	}

	/**
	 * @param string $slug Plugin slug.
	 * @return string active|installed|not_installed
	 */
	public static function get_plugin_status( $slug ) {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugin_file = self::get_plugin_file_by_slug( $slug );

		if ( ! $plugin_file ) {
			return 'not_installed';
		}

		if ( is_plugin_active( $plugin_file ) ) {
			return 'active';
		}

		return 'installed';
	}

	/**
	 * @param string $status Plugin status.
	 * @return string install|activate|deactivate
	 */
	public static function get_action_for_status( $status ) {
		if ( 'active' === $status ) {
			return 'deactivate';
		}

		if ( 'installed' === $status ) {
			return 'activate';
		}

		return 'install';
	}

	/**
	 * @param string $slug Plugin slug.
	 * @return array<string, string>
	 */
	public static function build_plugin_state_response( $slug ) {
		$status = self::get_plugin_status( $slug );
		$action = self::get_action_for_status( $status );

		return array(
			'slug'    => $slug,
			'status'  => $status,
			'action'  => $action,
			'label'   => self::get_action_label( $action ),
			'message' => self::get_success_message( $action ),
		);
	}

	/**
	 * @param string $action Plugin action.
	 * @return string
	 */
	public static function get_action_label( $action ) {
		switch ( $action ) {
			case 'deactivate':
				return __( 'Deactivate', 'saykoai-companion' );
			case 'activate':
				return __( 'Activate', 'saykoai-companion' );
			default:
				return __( 'Install', 'saykoai-companion' );
		}
	}

	/**
	 * @param string $action Plugin action.
	 * @return string
	 */
	private static function get_success_message( $action ) {
		switch ( $action ) {
			case 'deactivate':
				return __( 'Plugin deactivated successfully.', 'saykoai-companion' );
			case 'activate':
				return __( 'Plugin activated successfully.', 'saykoai-companion' );
			default:
				return __( 'Plugin installed successfully.', 'saykoai-companion' );
		}
	}

	/**
	 * @param string $slug Plugin slug.
	 * @return string|false
	 */
	public static function get_plugin_file_by_slug( $slug ) {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		wp_cache_delete( 'plugins', 'plugins' );

		foreach ( get_plugins() as $plugin_file => $data ) {
			$parts = explode( '/', $plugin_file );
			if ( strtolower( $parts[0] ) === strtolower( $slug ) ) {
				return $plugin_file;
			}
		}

		return false;
	}

	/**
	 * @param string $slug Plugin slug.
	 * @return true|WP_Error
	 */
	private function install_from_repo( $slug ) {
		$this->require_upgrader();

		$api = plugins_api(
			'plugin_information',
			array(
				'slug'   => $slug,
				'fields' => array( 'sections' => false ),
			)
		);

		if ( is_wp_error( $api ) || empty( $api->download_link ) ) {
			return new WP_Error(
				'plugin_not_found',
				self::get_org_unavailable_message()
			);
		}

		$skin     = new WP_Ajax_Upgrader_Skin();
		$upgrader = new Plugin_Upgrader( $skin );
		$result   = $upgrader->install( $api->download_link );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( false === $result ) {
			return new WP_Error( 'install_failed', __( 'Plugin installation failed.', 'saykoai-companion' ) );
		}

		wp_clean_plugins_cache( false );

		return true;
	}

	/**
	 * @param string $slug Plugin slug.
	 * @return true|WP_Error
	 */
	private function install_from_host( $slug ) {
		if ( ! class_exists( 'SaykoAI_Starter_API' ) ) {
			require_once saykoai_companion_admin_path( 'starter-sites/class-starter-api.php' );
		}

		$this->require_upgrader();

		SaykoAI_Starter_API::get_hosted_plugins( true );

		$url = SaykoAI_Starter_API::get_plugin_download_url( $slug );

		if ( ! $url ) {
			return new WP_Error( 'plugin_not_found', __( 'Bundled plugin download URL is not available.', 'saykoai-companion' ) );
		}

		$temp_file = $this->download_hosted_plugin_package( $url, $slug );

		if ( is_wp_error( $temp_file ) ) {
			return $temp_file;
		}

		$skin     = new WP_Ajax_Upgrader_Skin();
		$upgrader = new Plugin_Upgrader( $skin );
		$result   = $upgrader->install(
			$temp_file,
			array(
				'clear_update_cache' => false,
			)
		);

		wp_delete_file( $temp_file );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( false === $result ) {
			$errors = $skin->get_errors();

			if ( is_wp_error( $errors ) && $errors->has_errors() ) {
				return $errors;
			}

			return new WP_Error(
				'install_failed',
				sprintf(
					/* translators: %s: plugin slug */
					__( 'Could not install bundled plugin "%s" from the demo host.', 'saykoai-companion' ),
					$slug
				)
			);
		}

		wp_clean_plugins_cache( false );

		return true;
	}

	/**
	 * @param string $url  Download URL.
	 * @param string $slug Plugin slug.
	 * @return string|WP_Error
	 */
	private function download_hosted_plugin_package( $url, $slug ) {
		$response = wp_remote_get(
			$url,
			array(
				'timeout'   => 300,
				'sslverify' => false,
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'download_failed',
				sprintf(
					/* translators: 1: plugin slug, 2: error message */
					__( 'Could not download "%1$s" from the demo host: %2$s', 'saykoai-companion' ),
					$slug,
					$response->get_error_message()
				)
			);
		}

		$code = wp_remote_retrieve_response_code( $response );

		if ( 200 !== (int) $code ) {
			return new WP_Error(
				'download_failed',
				sprintf(
					/* translators: 1: plugin slug, 2: HTTP status code */
					__( 'Demo host returned HTTP %2$d when downloading "%1$s".', 'saykoai-companion' ),
					$slug,
					(int) $code
				)
			);
		}

		$body = wp_remote_retrieve_body( $response );

		if ( '' === $body ) {
			return new WP_Error(
				'download_failed',
				sprintf(
					/* translators: %s: plugin slug */
					__( 'Demo host returned an empty package for "%s".', 'saykoai-companion' ),
					$slug
				)
			);
		}

		if ( ! function_exists( 'wp_tempnam' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$temp_file = wp_tempnam( $slug . '.zip' );

		if ( ! $temp_file ) {
			return new WP_Error( 'download_failed', __( 'Could not create a temporary file for plugin installation.', 'saykoai-companion' ) );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		if ( false === file_put_contents( $temp_file, $body ) ) {
			wp_delete_file( $temp_file );
			return new WP_Error( 'download_failed', __( 'Could not save the downloaded plugin package.', 'saykoai-companion' ) );
		}

		return $temp_file;
	}

	/**
	 * @param string $slug Plugin slug.
	 * @return true|WP_Error
	 */
	private function activate_plugin( $slug ) {
		if ( ! function_exists( 'activate_plugin' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugin_file = self::get_plugin_file_by_slug( $slug );

		if ( ! $plugin_file ) {
			return new WP_Error( 'not_installed', __( 'Plugin is not installed.', 'saykoai-companion' ) );
		}

		if ( is_plugin_active( $plugin_file ) ) {
			return true;
		}

		$result = activate_plugin( $plugin_file, '', false, true );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return true;
	}

	/**
	 * Load WordPress upgrader dependencies.
	 */
	private function require_upgrader() {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-ajax-upgrader-skin.php';
	}
}
