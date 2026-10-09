<?php
/**
 * Starter sites import AJAX handlers.
 *
 * @package SaykoAI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SaykoAI_Starter_Import {

	/** @var array<string, callable> */
	private $ajax_callbacks = array();

	public function __construct() {
		$actions = array(
			'saykoai_starter_list_demos'          => array( $this, 'ajax_list_demos' ),
			'saykoai_starter_fetch_package'       => array( $this, 'ajax_fetch_package' ),
			'saykoai_starter_get_plugins_status'  => array( $this, 'ajax_get_plugins_status' ),
			'saykoai_starter_activate_plugins'    => array( 'SaykoAI_Starter_Plugins_Installer', 'handle_activate' ),
			'saykoai_starter_erase_content'       => array( 'SaykoAI_Starter_Content_Eraser', 'handle_erase' ),
			'saykoai_starter_reset_posts_pages'   => array( 'SaykoAI_Starter_Content_Eraser', 'handle_reset_posts_pages' ),
			'saykoai_starter_import_options'      => array( 'SaykoAI_Starter_Options_Installer', 'handle_import' ),
			'saykoai_starter_import_widgets'      => array( 'SaykoAI_Starter_Widgets_Installer', 'handle_import' ),
			'saykoai_starter_import_content'      => array( 'SaykoAI_Starter_Content_Installer', 'handle_import' ),
			'saykoai_starter_import_fluentforms'  => array( 'SaykoAI_Starter_FluentForms_Installer', 'handle_import' ),
			'saykoai_starter_import_finish'       => array( 'SaykoAI_Starter_Finish_Actions', 'handle_import' ),
		);

		foreach ( $actions as $action => $callback ) {
			add_action( 'wp_ajax_' . $action, array( $this, 'dispatch_ajax' ) );
			$this->ajax_callbacks[ $action ] = $callback;
		}
	}

	public function dispatch_ajax() {
		while ( ob_get_level() ) {
			ob_end_clean();
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'saykoai-companion' ) ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$action = isset( $_REQUEST['action'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) : '';

		if ( ! $this->verify_nonce() ) {
			if ( 'saykoai_starter_import_content' === $action ) {
				header( 'Content-Type: text/event-stream' );
				echo 'event: error' . "\n";
				echo 'data: ' . wp_json_encode( array( 'message' => __( 'Invalid security token.', 'saykoai-companion' ) ) ) . "\n\n";
				exit;
			}
			wp_send_json_error( array( 'message' => __( 'Invalid security token.', 'saykoai-companion' ) ) );
		}

		if ( empty( $this->ajax_callbacks[ $action ] ) ) {
			wp_send_json_error( array( 'message' => __( 'Unknown action.', 'saykoai-companion' ) ) );
		}

		$this->maybe_load_import_dependencies();

		call_user_func( $this->ajax_callbacks[ $action ] );
	}

	private function verify_nonce() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$nonce = isset( $_REQUEST['nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ) : '';

		return (bool) wp_verify_nonce( $nonce, 'saykoai_starter_sites' );
	}

	private function maybe_load_import_dependencies() {
		static $loaded = false;

		if ( $loaded ) {
			return;
		}

		require_once saykoai_companion_admin_path( 'starter-sites/import/class-demo-session.php' );
		require_once saykoai_companion_admin_path( 'starter-sites/import/class-plugins-installer.php' );
		require_once saykoai_companion_admin_path( 'starter-sites/import/class-content-eraser.php' );
		require_once saykoai_companion_admin_path( 'starter-sites/import/class-options-installer.php' );
		require_once saykoai_companion_admin_path( 'starter-sites/import/class-widgets-installer.php' );
		require_once saykoai_companion_admin_path( 'starter-sites/import/class-content-installer.php' );
		require_once saykoai_companion_admin_path( 'starter-sites/import/class-fluentforms-installer.php' );
		require_once saykoai_companion_admin_path( 'starter-sites/import/class-finish-actions.php' );

		$loaded = true;
	}

	public function ajax_list_demos() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified in dispatch_ajax() via verify_nonce().
		$force = ! empty( $_POST['force'] );

		$demos = SaykoAI_Starter_API::get_catalog( null, $force );

		if ( is_wp_error( $demos ) ) {
			wp_send_json_error( array( 'message' => $demos->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'demos'   => array_map( array( 'SaykoAI_Starter_API', 'normalize_demo_for_display' ), $demos ),
				'api_url' => SaykoAI_Starter_API::get_api_url(),
			)
		);
	}

	public function ajax_fetch_package() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified in dispatch_ajax() via verify_nonce().
		$slug = isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		if ( ! $slug ) {
			wp_send_json_error( array( 'message' => __( 'Invalid demo slug.', 'saykoai-companion' ) ) );
		}

		$package = SaykoAI_Starter_API::get_demo_package( $slug );

		if ( is_wp_error( $package ) ) {
			wp_send_json_error( array( 'message' => $package->get_error_message() ) );
		}

		// ====================================================================
		// SAYKOAI-DIAGNOSTIC (temporary - remove once fluentforms issue fixed)
		// Confirms whether the remote demo package (saykoai.site) actually
		// includes fluentforms data at fetch time, before it reaches local
		// session storage.
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		error_log( sprintf(
			'SAYKOAI-DIAGNOSTIC demo fetch [%s]: fluentforms key present=%s, is_array=%s, count=%d',
			$slug,
			isset( $package['fluentforms'] ) ? 'yes' : 'no',
			isset( $package['fluentforms'] ) && is_array( $package['fluentforms'] ) ? 'yes' : 'no',
			isset( $package['fluentforms'] ) && is_array( $package['fluentforms'] ) ? count( $package['fluentforms'] ) : -1
		) );
		// ====================================================================

		if ( ! SaykoAI_Starter_Demo_Session::store_installing_demo( $package ) ) {
			wp_send_json_error( array( 'message' => __( 'Could not store the demo package on the server.', 'saykoai-companion' ) ) );
		}

		$stored = SaykoAI_Starter_Demo_Session::get_installing_demo();

		if ( empty( $stored['demo']['content'] ) && empty( $stored['content_file'] ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'Demo content could not be saved. The package may be too large for this server.', 'saykoai-companion' ),
				)
			);
		}

		SaykoAI_Starter_Demo_Session::register_current_demo( $slug, $name ? $name : ( isset( $package['site_name'] ) ? $package['site_name'] : $slug ) );

		wp_send_json_success(
			array(
				'plugins' => isset( $package['plugins'] ) ? $package['plugins'] : array(),
				'slug'    => $slug,
			)
		);
	}

	public function ajax_get_plugins_status() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified in dispatch_ajax(). plugins is a JSON string decoded and sanitized per-item in get_plugins_status().
		$plugins_raw = isset( $_POST['plugins'] ) ? wp_unslash( $_POST['plugins'] ) : '[]';
		// phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$plugins     = json_decode( $plugins_raw, true );

		if ( ! is_array( $plugins ) ) {
			$plugins = array();
		}

		wp_send_json_success(
			array(
				'status' => SaykoAI_Starter_Demo_Session::get_plugins_status( $plugins ),
			)
		);
	}
}