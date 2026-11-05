<?php
/**
 * Install and activate plugins required by a demo.
 *
 * @package SaykoAI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SaykoAI_Starter_Plugins_Installer {

	public static function handle_activate() {
		if ( ! current_user_can( 'install_plugins' ) ) {
			wp_send_json_error( array( 'message' => __( 'Sorry, you do not have permission to install plugins.', 'saykoai-companion' ) ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified upstream in SaykoAI_Starter_Import::dispatch_ajax().
		$plugins = isset( $_POST['plugins'] ) ? sanitize_text_field( wp_unslash( $_POST['plugins'] ) ) : '';

		if ( '' === $plugins ) {
			wp_send_json_error( array( 'message' => __( 'No plugins to install.', 'saykoai-companion' ) ) );
		}

		$installer = new self();
		$result    = $installer->install_plugins( explode( ':', $plugins ) );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success();
	}

	public function install_plugins( $plugins ) {
		$plugins = SaykoAI_Admin::filter_starter_wizard_plugins( (array) $plugins );
		$plugins = array_values( array_filter( $plugins ) );

		if ( empty( $plugins ) ) {
			return true;
		}

		$this->require_upgrader();

		$failed_required = array();
		$plugins         = $this->sort_plugins_for_install( $plugins );

		foreach ( $plugins as $slug ) {
			$slug = sanitize_key( $slug );

			if ( ! $slug ) {
				continue;
			}

			if ( SaykoAI_Starter_Demo_Session::is_plugin_active_by_slug( $slug ) ) {
				continue;
			}

			$installed = $this->download_and_install( $slug );

			if ( is_wp_error( $installed ) ) {
				if ( 'plugin_not_found' === $installed->get_error_code() || 'plugin_skipped' === $installed->get_error_code() ) {
					if ( in_array( $slug, SaykoAI_Admin::get_starter_required_plugins(), true ) ) {
						$failed_required[] = $slug;
					}
					continue;
				}
				return $installed;
			}

			$activated = $this->activate_plugin( $slug );

			if ( is_wp_error( $activated ) ) {
				if ( in_array( $activated->get_error_code(), array( 'not_installed', 'activation_skipped' ), true ) ) {
					if ( in_array( $slug, SaykoAI_Admin::get_starter_required_plugins(), true ) ) {
						$failed_required[] = $slug;
					}
					continue;
				}
				return $activated;
			}

			if ( 'woocommerce' === $slug ) {
				if ( empty( get_option( 'woocommerce_db_version' ) ) ) {
					update_option( 'woocommerce_db_version', '0.0.0' );
				}
				if ( class_exists( 'WC_Install' ) ) {
					WC_Install::install();
				}
			}
		}

		if ( ! empty( $failed_required ) ) {
			return new WP_Error(
				'required_plugins_failed',
				sprintf(
					/* translators: %s: comma-separated plugin slugs */
					__( 'Could not install required plugins: %s. Those plugins must be available on WordPress.org.', 'saykoai-companion' ),
					implode( ', ', $failed_required )
				)
			);
		}

		return true;
	}

	private function require_upgrader() {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-ajax-upgrader-skin.php';
	}

	private function get_plugins_api( $slug ) {
		static $api = array();

		if ( ! isset( $api[ $slug ] ) ) {
			$response = plugins_api(
				'plugin_information',
				array(
					'slug'   => $slug,
					'fields' => array( 'sections' => false ),
				)
			);

			$api[ $slug ] = is_wp_error( $response ) ? false : $response;
		}

		return $api[ $slug ];
	}

	private function is_plugin_installed( $slug ) {
		wp_cache_delete( 'plugins', 'plugins' );

		foreach ( get_plugins() as $plugin => $data ) {
			$parts = explode( '/', $plugin );
			if ( strtolower( $parts[0] ) === strtolower( $slug ) ) {
				return $plugin;
			}
		}

		return false;
	}

	private function download_and_install( $slug ) {
		if ( $this->is_plugin_installed( $slug ) ) {
			return true;
		}

		$api = $this->get_plugins_api( $slug );

		if ( $api && ! empty( $api->download_link ) ) {
			$skin     = new WP_Ajax_Upgrader_Skin();
			$upgrader = new Plugin_Upgrader( $skin );

			$result = $upgrader->install( $api->download_link );

			if ( is_wp_error( $result ) ) {
				return $result;
			}

			if ( false === $result ) {
				return new WP_Error( 'install_failed', __( 'Plugin installation failed.', 'saykoai-companion' ) );
			}

			return true;
		}

		return new WP_Error(
			'plugin_not_found',
			sprintf(
				/* translators: %s: plugin slug */
				__( 'Could not find plugin "%s" on WordPress.org.', 'saykoai-companion' ),
				$slug
			)
		);
	}

	/**
	 * Ensure dependency plugins install before add-ons.
	 *
	 * @param string[] $plugins Plugin slugs.
	 * @return string[]
	 */
	private function sort_plugins_for_install( $plugins ) {
		$priority = array(
			'saykoai-companion' => 30,
			'saykoai-blocks'    => 40,
		);

		usort(
			$plugins,
			function ( $a, $b ) use ( $priority ) {
				$a_slug = sanitize_key( $a );
				$b_slug = sanitize_key( $b );
				$a_rank = isset( $priority[ $a_slug ] ) ? $priority[ $a_slug ] : 100;
				$b_rank = isset( $priority[ $b_slug ] ) ? $priority[ $b_slug ] : 100;

				if ( $a_rank === $b_rank ) {
					return strcmp( $a_slug, $b_slug );
				}

				return $a_rank <=> $b_rank;
			}
		);

		return $plugins;
	}

	private function activate_plugin( $slug ) {
		$plugin_file = $this->is_plugin_installed( $slug );

		if ( ! $plugin_file ) {
			return new WP_Error(
				'not_installed',
				sprintf(
					/* translators: %s: plugin slug */
					__( 'Plugin "%s" is not installed.', 'saykoai-companion' ),
					$slug
				)
			);
		}

		if ( is_plugin_active( $plugin_file ) ) {
			return true;
		}

		// IMPORTANT: $silent must be false here. Passing true prevents
		// WordPress from firing the plugin's activation hooks
		// (register_activation_hook), which is where plugins like Fluent
		// Forms create their database tables (fluentform_forms,
		// fluentform_form_meta, ...). With silent=true the plugin gets
		// marked "active" and its classes/constants load fine (so
		// is_plugin_active()/FLUENTFORM checks pass and the rest of the
		// import appears to succeed), but its tables are never created -
		// causing "table doesn't exist" fatals until the user manually
		// deactivates/reactivates the plugin from wp-admin (which runs the
		// hook normally). Some plugins may echo output or trigger notices
		// during activation, so we buffer that output rather than letting
		// it corrupt the AJAX JSON response.
		ob_start();
		$result = activate_plugin( $plugin_file, '', false, false );
		ob_end_clean();

		if ( is_wp_error( $result ) ) {
			return new WP_Error(
				'activation_skipped',
				$result->get_error_message()
			);
		}

		return true;
	}
}