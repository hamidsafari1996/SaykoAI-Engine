<?php
/**
 * SaykoAI Plugin Installer
 * Handles installation and activation of required plugins
 *
 * @package SaykoAI
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SaykoAI Plugin Installer class
 */
class SaykoAI_Plugin_Installer {

	/**
	 * Plugin slug
	 */
	const PLUGIN_SLUG     = 'saykoai-companion/saykoai-companion.php';
	const ORG_PLUGIN_SLUG = 'saykoai-companion';

	/**
	 * Option name to track if notice was dismissed
	 */
	const NOTICE_DISMISSED_OPTION = 'saykoai_companion_notice_dismissed';

	/**
	 * Option name to track theme activation
	 */
	const THEME_ACTIVATED_OPTION = 'saykoai_theme_activated';

	/**
	 * Constructor
	 */
	public function __construct() {
		// Track theme activation
		add_action( 'after_switch_theme', array( $this, 'track_theme_activation' ) );

		// Show admin notice
		add_action( 'admin_notices', array( $this, 'show_plugin_notice' ) );

		// AJAX handlers
		add_action( 'wp_ajax_saykoai_install_engine_plugin', array( $this, 'ajax_install_plugin' ) );
		add_action( 'wp_ajax_saykoai_activate_engine_plugin', array( $this, 'ajax_activate_plugin' ) );
		add_action( 'wp_ajax_saykoai_dismiss_engine_notice', array( $this, 'ajax_dismiss_notice' ) );

		// Enqueue admin scripts
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	/**
	 * Track theme activation
	 */
	public function track_theme_activation() {
		update_option( self::THEME_ACTIVATED_OPTION, true );
		// Reset dismissed notice when theme is activated
		delete_option( self::NOTICE_DISMISSED_OPTION );
	}

	/**
	 * Friendly message when the package is not yet on WordPress.org.
	 *
	 * @return string
	 */
	public function get_org_unavailable_message() {
		return __( 'This feature will soon be available through the official WordPress.org repository.', 'saykoai-companion' );
	}

	/**
	 * Fetch plugin metadata from the WordPress.org plugin directory.
	 *
	 * @return object|WP_Error
	 */
	private function get_org_plugin_api_info() {
		if ( ! function_exists( 'plugins_api' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
		}

		return plugins_api(
			'plugin_information',
			array(
				'slug'   => self::ORG_PLUGIN_SLUG,
				'fields' => array(
					'short_description' => false,
					'sections'          => false,
					'requires'          => false,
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
	}

	/**
	 * Whether SaykoAI Companion is listed on WordPress.org with a download link.
	 *
	 * @return bool
	 */
	public function is_wordpress_org_available() {
		$api = $this->get_org_plugin_api_info();

		return ! is_wp_error( $api ) && ! empty( $api->download_link );
	}

	/**
	 * Check if plugin is installed
	 */
	public function is_plugin_installed() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$all_plugins = get_plugins();
		return isset( $all_plugins[ self::PLUGIN_SLUG ] );
	}

	/**
	 * Check if plugin is activated
	 */
	public function is_plugin_activated() {
		// ThemeForest requirement: avoid is_plugin_active(); rely on plugin bootstrap instead.
		return class_exists( '\SaykoAI\Companion\Bootstrap' );
	}

	/**
	 * Check if notice should be shown
	 */
	public function should_show_notice() {
		// Don't show if plugin is already activated
		if ( $this->is_plugin_activated() ) {
			return false;
		}

		// Don't show if notice was dismissed
		if ( get_option( self::NOTICE_DISMISSED_OPTION, false ) ) {
			return false;
		}

		// Show if theme was activated (or always show if plugin is not activated)
		$theme_activated = get_option( self::THEME_ACTIVATED_OPTION, false );
		
		// Show notice if theme was activated or if we're in admin and plugin is not activated
		return $theme_activated || ( is_admin() && ! $this->is_plugin_activated() );
	}

	/**
	 * Show admin notice
	 */
	public function show_plugin_notice() {
		if ( ! $this->should_show_notice() ) {
			return;
		}

		$is_installed  = $this->is_plugin_installed();
		$org_available = $this->is_wordpress_org_available();
		$action_text   = $is_installed ? __( 'Activate SaykoAI Companion', 'saykoai-companion' ) : __( 'Install & Activate SaykoAI Companion', 'saykoai-companion' );
		$action_class  = $is_installed ? 'saykoai-activate-engine' : 'saykoai-install-engine';
		$logo_url = saykoai_companion_admin_url( 'images/saykologo.svg' );
		?>
		<div class="notice notice-info is-dismissible saykoai-companion-notice" id="saykoai-companion-notice">
			<div class="saykoai-notice-content">
				<div class="saykoai-notice-icon">
					<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php esc_attr_e( 'saykoai-companion', 'saykoai-companion' ); ?>" />
				</div>
				<div class="saykoai-notice-text">
					<h3 class="saykoai-notice-title"><?php esc_html_e( 'Thanks for installing SaykoAI, you rock!', 'saykoai-companion' ); ?></h3>
					<p class="saykoai-notice-description">
						<?php esc_html_e( 'We strongly recommend you to activate the SaykoAI Companion plugin.', 'saykoai-companion' ); ?><br>
						<?php esc_html_e( 'This way you will have access to custom extensions, demo templates and many other awesome features.', 'saykoai-companion' ); ?>
					</p>
					<div class="saykoai-notice-actions">
						<?php if ( $is_installed ) : ?>
							<button type="button" class="button button-primary saykoai-notice-button <?php echo esc_attr( $action_class ); ?>" data-action="activate">
								<span class="button-text"><?php echo esc_html( $action_text ); ?></span>
								<span class="button-spinner">
									<span class="spinner is-active saykoai-notice-spinner"></span>
								</span>
							</button>
						<?php elseif ( $org_available && current_user_can( 'install_plugins' ) ) : ?>
							<button type="button" class="button button-primary saykoai-notice-button <?php echo esc_attr( $action_class ); ?>" data-action="install">
								<span class="button-text"><?php echo esc_html( $action_text ); ?></span>
								<span class="button-spinner">
									<span class="spinner is-active saykoai-notice-spinner"></span>
								</span>
							</button>
						<?php else : ?>
							<p class="saykoai-notice-coming-soon"><?php echo esc_html( $this->get_org_unavailable_message() ); ?></p>
						<?php endif; ?>
						<a href="#" class="saykoai-notice-link"><?php esc_html_e( 'Why you need SaykoAI Companion?', 'saykoai-companion' ); ?></a>
					</div>
				</div>
			</div>
			<button type="button" class="notice-dismiss saykoai-dismiss-notice">
				<span class="screen-reader-text"><?php esc_html_e( 'Dismiss this notice.', 'saykoai-companion' ); ?></span>
			</button>
		</div>
		<?php
	}

	/**
	 * Enqueue admin scripts and styles
	 */
	public function enqueue_scripts( $hook ) {
		// Only load on admin pages
		if ( ! is_admin() ) {
			return;
		}

		// Enqueue notice styles from admin.css when notice is shown
		if ( $this->should_show_notice() ) {
			wp_enqueue_style(
				'saykoai-admin',
				saykoai_companion_admin_url( 'css/admin-min.css' ),
				array( 'common' ),
				SAYKOAI_COMPANION_VERSION
			);
		}

		// Enqueue scripts
		wp_enqueue_script(
			'saykoai-plugin-installer',
			saykoai_companion_admin_url( 'js/admin-plugin-installer.js' ),
			array( 'jquery', 'wp-i18n' ),
			SAYKOAI_COMPANION_VERSION,
			true
		);

		if ( class_exists( '\SaykoAI\Companion\Support\I18n' ) ) {
			\SaykoAI\Companion\Support\I18n::setScriptTranslations( 'saykoai-plugin-installer' );
		}

		wp_localize_script(
			'saykoai-plugin-installer',
			'saykoaiPluginInstaller',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'saykoai_plugin_installer' ),
				'i18n'     => array(
					'installing'   => __( 'Installing...', 'saykoai-companion' ),
					'activating'   => __( 'Activating...', 'saykoai-companion' ),
					'success'      => __( 'Plugin installed and activated successfully!', 'saykoai-companion' ),
					'error'        => __( 'An error occurred. Please try again.', 'saykoai-companion' ),
					'error_install' => __( 'Failed to install plugin. Please try again.', 'saykoai-companion' ),
					'error_activate' => __( 'Failed to activate plugin. Please try again.', 'saykoai-companion' ),
					'coming_soon'    => $this->get_org_unavailable_message(),
				),
			)
		);
	}

	/**
	 * AJAX handler to install plugin
	 */
	public function ajax_install_plugin() {
		// Check permissions
		if ( ! current_user_can( 'install_plugins' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to install plugins.', 'saykoai-companion' ) ), 403 );
		}

		// Verify nonce
		if ( ! check_ajax_referer( 'saykoai_plugin_installer', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'saykoai-companion' ) ), 403 );
		}

		// Check if plugin is already installed
		if ( $this->is_plugin_installed() ) {
			wp_send_json_success( array( 'message' => __( 'Plugin is already installed.', 'saykoai-companion' ), 'installed' => true ) );
		}

		// First, check if plugin already exists locally
		$plugin_path = WP_PLUGIN_DIR . '/saykoai-companion/saykoai-companion.php';
		
		if ( file_exists( $plugin_path ) ) {
			// Plugin already exists locally, just activate it
			wp_clean_plugins_cache();
			wp_send_json_success( array( 'message' => __( 'Plugin found locally.', 'saykoai-companion' ), 'installed' => true ) );
		}

		if ( ! function_exists( 'request_filesystem_credentials' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( ! class_exists( 'Plugin_Upgrader' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		}

		$api = $this->get_org_plugin_api_info();

		if ( is_wp_error( $api ) || empty( $api->download_link ) ) {
			wp_send_json_error(
				array(
					'message'     => $this->get_org_unavailable_message(),
					'coming_soon' => true,
				),
				404
			);
		}

		// Install plugin from WordPress.org
		$upgrader = new Plugin_Upgrader();
		$install_result = $upgrader->install( $api->download_link );

		if ( is_wp_error( $install_result ) ) {
			wp_send_json_error( array( 'message' => $install_result->get_error_message() ), 500 );
		}

		if ( ! $install_result ) {
			wp_send_json_error( array( 'message' => __( 'Installation failed.', 'saykoai-companion' ) ), 500 );
		}

		// Clear plugin cache
		wp_clean_plugins_cache();

		wp_send_json_success( array( 'message' => __( 'Plugin installed successfully.', 'saykoai-companion' ), 'installed' => true ) );
	}

	/**
	 * AJAX handler to activate plugin
	 */
	public function ajax_activate_plugin() {
		// Check permissions
		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to activate plugins.', 'saykoai-companion' ) ), 403 );
		}

		// Verify nonce
		if ( ! check_ajax_referer( 'saykoai_plugin_installer', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'saykoai-companion' ) ), 403 );
		}

		// Check if plugin is installed
		if ( ! $this->is_plugin_installed() ) {
			wp_send_json_error( array( 'message' => __( 'Plugin is not installed.', 'saykoai-companion' ) ), 404 );
		}

		// Check if already activated
		if ( $this->is_plugin_activated() ) {
			wp_send_json_success( array( 'message' => __( 'Plugin is already activated.', 'saykoai-companion' ), 'activated' => true ) );
		}

		// Include required files
		if ( ! function_exists( 'activate_plugin' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		// Clear plugin cache
		wp_clean_plugins_cache();

		// Activate plugin
		$result = activate_plugin( self::PLUGIN_SLUG );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 500 );
		}

		wp_send_json_success( array( 'message' => __( 'Plugin activated successfully.', 'saykoai-companion' ), 'activated' => true ) );
	}

	/**
	 * AJAX handler to dismiss notice
	 */
	public function ajax_dismiss_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'saykoai-companion' ) ), 403 );
		}

		if ( ! check_ajax_referer( 'saykoai_plugin_installer', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'saykoai-companion' ) ), 403 );
		}

		update_option( self::NOTICE_DISMISSED_OPTION, true );
		wp_send_json_success( array( 'message' => __( 'Notice dismissed.', 'saykoai-companion' ) ) );
	}
}

// Initialize the plugin installer
new SaykoAI_Plugin_Installer();