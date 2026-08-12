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

	/**
	 * Non-fatal install/activation failures for plugins that are NOT in
	 * SaykoAI_Admin::get_starter_required_plugins(). These used to be
	 * silently discarded (just `continue`d past) with no record anywhere,
	 * so a plugin could end up installed-but-not-activated (e.g. Paid
	 * Memberships Pro / PMPro Update Manager) with nothing in the response
	 * to indicate that happened. Collected here so handle_activate() can
	 * surface them to the admin instead of hiding them.
	 *
	 * @var array<int, array{slug: string, stage: string, message: string}>
	 */
	private $soft_failures = array();

	public static function is_bundled_plugin( $slug ) {
		return SaykoAI_Starter_API::is_hosted_plugin( $slug );
	}

	public static function handle_activate() {
		if ( ! current_user_can( 'install_plugins' ) ) {
			wp_send_json_error( array( 'message' => __( 'Sorry, you do not have permission to install plugins.', 'saykoai-engine' ) ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified upstream in SaykoAI_Starter_Import::dispatch_ajax().
		$plugins = isset( $_POST['plugins'] ) ? sanitize_text_field( wp_unslash( $_POST['plugins'] ) ) : '';

		if ( '' === $plugins ) {
			wp_send_json_error( array( 'message' => __( 'No plugins to install.', 'saykoai-engine' ) ) );
		}

		$installer = new self();
		$result    = $installer->install_plugins( explode( ':', $plugins ) );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success();
	}

	public function install_plugins( $plugins ) {
		if ( empty( $plugins ) ) {
			return new WP_Error( 'no_plugins', __( 'No plugins to install.', 'saykoai-engine' ) );
		}

		$this->require_upgrader();

		remove_action( 'upgrader_process_complete', array( 'Language_Pack_Upgrader', 'async_upgrade' ), 20 );

		SaykoAI_Starter_API::get_hosted_plugins( true );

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
					} else {
						$this->soft_failures[] = array(
							'slug'    => $slug,
							'stage'   => 'install',
							'message' => $installed->get_error_message(),
						);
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
					} else {
						$this->soft_failures[] = array(
							'slug'    => $slug,
							'stage'   => 'activate',
							'message' => $activated->get_error_message(),
						);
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
					__( 'Could not install required plugins: %s. Ensure ZIP files are hosted on the demo reference site (Tools → Demo Host → Bundled Plugins).', 'saykoai-engine' ),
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

		if ( self::is_bundled_plugin( $slug ) ) {
			return $this->install_bundled_plugin( $slug );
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
				return new WP_Error( 'install_failed', __( 'Plugin installation failed.', 'saykoai-engine' ) );
			}

			return true;
		}

		$host_result = $this->install_bundled_plugin( $slug );

		if ( ! is_wp_error( $host_result ) ) {
			return $host_result;
		}

		return new WP_Error(
			'plugin_not_found',
			sprintf(
				/* translators: %s: plugin slug */
				__( 'Could not find plugin "%s" on WordPress.org or the demo host.', 'saykoai-engine' ),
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
			'paid-memberships-pro'   => 10,
			'pmpro-update-manager'   => 20,
			'saykoai-engine'         => 30,
			'saykoai-blocks'         => 40,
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

	private function install_bundled_plugin( $slug ) {
		$url = SaykoAI_Starter_API::get_plugin_download_url( $slug );

		if ( ! $url ) {
			return new WP_Error( 'plugin_skipped', __( 'Bundled plugin download URL is not available.', 'saykoai-engine' ) );
		}

		$temp_file = $this->download_bundled_plugin_package( $url, $slug );

		if ( is_wp_error( $temp_file ) ) {
			return $temp_file;
		}

		$skin     = new WP_Ajax_Upgrader_Skin();
		$upgrader = new Plugin_Upgrader( $skin );

		$result = $upgrader->install(
			$temp_file,
			array(
				'clear_update_cache' => false,
			)
		);

		wp_delete_file( $temp_file );

		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'plugin_skipped', $result->get_error_message() );
		}

		if ( false === $result ) {
			$errors = $skin->get_errors();

			if ( is_wp_error( $errors ) && $errors->has_errors() ) {
				return new WP_Error( 'plugin_skipped', $errors->get_error_message() );
			}

			return new WP_Error(
				'plugin_skipped',
				sprintf(
					/* translators: %s: plugin slug */
					__( 'Could not install bundled plugin "%s" from the demo host.', 'saykoai-engine' ),
					$slug
				)
			);
		}

		wp_clean_plugins_cache( true );

		return true;
	}

	private function download_bundled_plugin_package( $url, $slug ) {
		$response = wp_remote_get(
			$url,
			array(
				'timeout'   => 300,
				'sslverify' => false,
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'plugin_skipped',
				sprintf(
					/* translators: 1: plugin slug, 2: error message */
					__( 'Could not download "%1$s" from the demo host: %2$s', 'saykoai-engine' ),
					$slug,
					$response->get_error_message()
				)
			);
		}

		$code = wp_remote_retrieve_response_code( $response );

		if ( 200 !== (int) $code ) {
			return new WP_Error(
				'plugin_skipped',
				sprintf(
					/* translators: 1: plugin slug, 2: HTTP status code */
					__( 'Demo host returned HTTP %2$d when downloading "%1$s".', 'saykoai-engine' ),
					$slug,
					(int) $code
				)
			);
		}

		$body = wp_remote_retrieve_body( $response );

		if ( '' === $body ) {
			return new WP_Error(
				'plugin_skipped',
				sprintf(
					/* translators: %s: plugin slug */
					__( 'Demo host returned an empty package for "%s".', 'saykoai-engine' ),
					$slug
				)
			);
		}

		if ( ! function_exists( 'wp_tempnam' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		$temp_file = wp_tempnam( $slug . '.zip' );

		if ( ! $temp_file ) {
			return new WP_Error( 'plugin_skipped', __( 'Could not create a temporary file for plugin installation.', 'saykoai-engine' ) );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		if ( false === file_put_contents( $temp_file, $body ) ) {
			wp_delete_file( $temp_file );
			return new WP_Error( 'plugin_skipped', __( 'Could not save the downloaded plugin package.', 'saykoai-engine' ) );
		}

		return $temp_file;
	}

	private function activate_plugin( $slug ) {
		$plugin_file = $this->is_plugin_installed( $slug );

		if ( ! $plugin_file ) {
			return new WP_Error(
				'not_installed',
				sprintf(
					/* translators: %s: plugin slug */
					__( 'Plugin "%s" is not installed.', 'saykoai-engine' ),
					$slug
				)
			);
		}

		if ( is_plugin_active( $plugin_file ) ) {
			return true;
		}

		// IMPORTANT: $silent must be false (not true).
		// When $silent=true, WordPress core's activate_plugin() skips firing
		// do_action("activate_{$plugin}", ...) - which is exactly the hook
		// that register_activation_hook() attaches to. Many plugins (Fluent
		// Forms among them) rely on that hook to create their database
		// tables on first activation. With $silent=true, the plugin gets
		// marked "active" and its files get loaded, but that one-time setup
		// routine never runs - so the plugin looks activated in wp-admin,
		// yet its tables don't exist, causing fatal "table doesn't exist"
		// errors the first time a page/editor screen touches that plugin's
		// data.
		//
		// This was previously worked around only for WooCommerce (see the
		// manual WC_Install::install() call above) rather than fixed at the
		// source; Fluent Forms hit the same underlying issue.
		//
		// $silent=false makes this behave like a normal manual activation
		// from the Plugins screen (which is why deactivating/reactivating
		// Fluent Forms by hand fixed it). It also fires the generic
		// 'activate_plugin' / 'activated_plugin' actions, which is standard
		// WordPress behavior and should not itself cause problems in this
		// AJAX context.
		//
		// NOTE: do NOT wrap this call in an extra ob_start()/ob_end_clean()
		// pair. WordPress core's activate_plugin() already opens its own
		// output buffer internally around the plugin's activation hook and
		// safely converts any stray output into a WP_Error('unexpected_output',
		// ...) instead of letting it leak into the response - no additional
		// buffering is needed here, and adding one caused real problems:
		// on hosts with zlib.output_compression enabled, the extra buffer
		// level confused activate_plugin()'s own output-length check (some
		// plugins, e.g. Paid Memberships Pro and PMPro Update Manager, were
		// then incorrectly treated as having produced unexpected output and
		// failed to activate), and left a mismatched buffer level that
		// produced "ob_end_flush(): Failed to send buffer of zlib output
		// compression" notices at shutdown.
		$result = activate_plugin( $plugin_file, '', false, false );

		if ( is_wp_error( $result ) ) {
			return new WP_Error(
				'activation_skipped',
				$result->get_error_message()
			);
		}

		return true;
	}
}