<?php
/**
 * SaykoAI Theme Installer
 *
 * Prompts admins to install the SaykoAI theme when it is missing.
 *
 * @package SaykoAI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles installation and activation of the SaykoAI theme.
 */
class SaykoAI_Theme_Installer {

	const NONCE_ACTION = 'saykoai_theme_installer';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_ajax_saykoai_install_theme', array( $this, 'ajax_install_theme' ) );
		add_action( 'wp_ajax_saykoai_activate_theme', array( $this, 'ajax_activate_theme' ) );
	}

	/**
	 * Whether companion admin features that depend on the theme should be shown.
	 *
	 * @return bool
	 */
	public static function should_show_companion_features() {
		return saykoai_companion_is_theme_ready();
	}

	/**
	 * Friendly message when the theme is not yet on WordPress.org.
	 *
	 * @return string
	 */
	public function get_org_unavailable_message() {
		return __( 'This feature will soon be available through the official WordPress.org repository.', 'saykoai-companion' );
	}

	/**
	 * Fetch theme metadata from the WordPress.org theme directory.
	 *
	 * @return object|WP_Error
	 */
	private function get_org_theme_api_info() {
		if ( ! function_exists( 'themes_api' ) ) {
			require_once ABSPATH . 'wp-admin/includes/theme-install.php';
		}

		return themes_api(
			'theme_information',
			array(
				'slug'   => saykoai_companion_theme_slug(),
				'fields' => array(
					'description'  => false,
					'sections'     => false,
					'rating'       => false,
					'ratings'      => false,
					'downloaded'   => false,
					'downloadlink' => true,
					'last_updated' => false,
					'tags'         => false,
					'homepage'     => false,
				),
			)
		);
	}

	/**
	 * Whether the SaykoAI theme is listed on WordPress.org with a download link.
	 *
	 * @return bool
	 */
	public function is_wordpress_org_available() {
		$api = $this->get_org_theme_api_info();

		return ! is_wp_error( $api ) && ! empty( $api->download_link );
	}

	/**
	 * Enqueue installer assets on the dashboard when the theme is missing.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function enqueue_scripts( $hook ) {
		if ( 'toplevel_page_saykoai-dashboard' !== $hook && 'saykoai-dashboard_page_saykoai-dashboard' !== $hook ) {
			return;
		}

		if ( self::should_show_companion_features() ) {
			return;
		}

		wp_enqueue_script(
			'saykoai-theme-installer',
			saykoai_companion_admin_url( 'js/admin-theme-installer.js' ),
			array( 'jquery', 'wp-i18n' ),
			SAYKOAI_COMPANION_VERSION,
			true
		);

		if ( class_exists( '\SaykoAI\Companion\Support\I18n' ) ) {
			\SaykoAI\Companion\Support\I18n::setScriptTranslations( 'saykoai-theme-installer' );
		}

		$installer = new self();

		wp_localize_script(
			'saykoai-theme-installer',
			'saykoaiThemeInstaller',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( self::NONCE_ACTION ),
				'i18n'     => array(
					'installing'     => __( 'Installing…', 'saykoai-companion' ),
					'activating'     => __( 'Activating…', 'saykoai-companion' ),
					'success'        => __( 'SaykoAI theme is ready!', 'saykoai-companion' ),
					'error'          => __( 'Something went wrong. Please try again.', 'saykoai-companion' ),
					'error_install'  => __( 'Failed to install the theme. Please try again.', 'saykoai-companion' ),
					'error_activate' => __( 'Failed to activate the theme. Please try again.', 'saykoai-companion' ),
					'coming_soon'    => $installer->get_org_unavailable_message(),
				),
				'redirect_url' => admin_url( 'admin.php?page=saykoai-dashboard' ),
			)
		);
	}

	/**
	 * Render the install prompt on the dashboard.
	 */
	public static function render_install_box() {
		$installer        = new self();
		$is_installed     = saykoai_companion_is_theme_installed();
		$needs_activation = $is_installed && ! saykoai_companion_is_theme_active();
		$org_available    = $installer->is_wordpress_org_available();
		$box_title        = $needs_activation
			? __( 'Action Required — Activate SaykoAI Theme', 'saykoai-companion' )
			: __( 'Action Required — Install SaykoAI Theme', 'saykoai-companion' );
		$action_text      = $needs_activation
			? __( 'Activate SaykoAI Theme', 'saykoai-companion' )
			: __( 'Install SaykoAI Theme', 'saykoai-companion' );
		$action_class     = $needs_activation ? 'saykoai-activate-theme' : 'saykoai-install-theme';
		$logo_url         = saykoai_companion_admin_url( 'images/saykologo.svg' );
		?>
		<div class="max-w-6xl mx-auto py-8 px-6 border-x-[.5px] border-stone-300">
			<div class="saykoai-companion-notice saykoai-companion-installer saykoai-admin-card" id="saykoai-theme-installer">
				<div class="saykoai-notice-content">
					<div class="saykoai-notice-icon">
						<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php esc_attr_e( 'SaykoAI', 'saykoai-companion' ); ?>" />
					</div>
					<div class="saykoai-notice-text">
						<h3 class="saykoai-notice-title"><?php echo esc_html( $box_title ); ?></h3>
						<p class="saykoai-notice-description">
							<?php esc_html_e( 'SaykoAI Companion is the companion plugin for the SaykoAI theme.', 'saykoai-companion' ); ?>
							<br>
							<?php esc_html_e( 'This plugin adds features such as demo import, a page builder system, and customization for all parts of the website to the theme.', 'saykoai-companion' ); ?>
						</p>
						<?php if ( $needs_activation ) : ?>
							<p class="saykoai-notice-description">
								<?php esc_html_e( 'The SaykoAI theme is installed but not active. Activate the SaykoAI theme to use the companion dashboard and template settings.', 'saykoai-companion' ); ?>
							</p>
						<?php endif; ?>
						<?php if ( current_user_can( 'install_themes' ) || current_user_can( 'switch_themes' ) ) : ?>
							<div class="saykoai-notice-actions">
								<?php if ( $needs_activation ) : ?>
									<button type="button" class="button button-primary saykoai-notice-button <?php echo esc_attr( $action_class ); ?>" data-action="activate">
										<span class="button-text"><?php echo esc_html( $action_text ); ?></span>
										<span class="button-spinner">
											<span class="spinner is-active saykoai-notice-spinner"></span>
										</span>
									</button>
								<?php elseif ( ! $is_installed && $org_available && current_user_can( 'install_themes' ) ) : ?>
									<button type="button" class="button button-primary saykoai-notice-button <?php echo esc_attr( $action_class ); ?>" data-action="install">
										<span class="button-text"><?php echo esc_html( $action_text ); ?></span>
										<span class="button-spinner">
											<span class="spinner is-active saykoai-notice-spinner"></span>
										</span>
									</button>
								<?php elseif ( ! $is_installed ) : ?>
									<p class="saykoai-notice-coming-soon"><?php echo esc_html( $installer->get_org_unavailable_message() ); ?></p>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<div class="mt-8 space-y-8 border border-stone-300 p-6 bg-gray-50 w-full">
				<div>
					<h3 class="text-lg font-semibold text-gray-900 mb-6"><?php esc_html_e( 'Need help or advice?', 'saykoai-companion' ); ?></h3>
					<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
						<div class="p-6">
							<div class="flex items-start">
								<svg xmlns="http://www.w3.org/2000/svg" height="48px" viewBox="0 -960 960 960" width="48px" fill="#e3e3e3" aria-hidden="true"><path d="M260-80q-24 0-42-18t-18-42v-680q0-24 18-42t42-18h274q12.29 0 23.42 4.43Q568.55-871.13 577-863l165 164q8 8 13 19.28 5 11.28 5 23.72v516q0 24-18 42t-42 18H260Zm190-740H260v680h440v-433H563q-47.08 0-80.04-32.96Q450-638.92 450-686v-134Zm60 0v134q0 22.53 15.24 37.76Q540.47-633 563-633h137v-23L534-820h-24ZM380-228q-12.75 0-21.37-8.68-8.63-8.67-8.63-21.5 0-12.82 8.63-21.32 8.62-8.5 21.37-8.5h117q12.75 0 21.38 8.68 8.62 8.67 8.62 21.5 0 12.82-8.62 21.32-8.63 8.5-21.38 8.5H380Zm0-140q-12.75 0-21.37-8.68-8.63-8.67-8.63-21.5 0-12.82 8.63-21.32 8.62-8.5 21.37-8.5h200q12.75 0 21.38 8.68 8.62 8.67 8.62 21.5 0 12.82-8.62 21.32-8.63 8.5-21.38 8.5H380Z"/></svg>
								<div class="flex-1">
									<h4 class="font-semibold text-gray-900 mb-2"><?php esc_html_e( 'Knowledge Base', 'saykoai-companion' ); ?></h4>
									<p class="text-gray-600 text-sm mb-4">
										<?php esc_html_e( 'Dive in deeper with our documentation and learn advanced tips and tricks about SaykoAI and its components.', 'saykoai-companion' ); ?>
									</p>
									<a href="<?php echo esc_url( apply_filters( 'saykoai_companion_docs_url', 'https://saykoai.site/document/' ) ); ?>" class="text-sm text-blue-600 hover:text-blue-700 font-medium" target="_blank" rel="noopener noreferrer">
										<?php esc_html_e( 'View Documentation', 'saykoai-companion' ); ?>
									</a>
								</div>
							</div>
						</div>

						<div class="p-6">
							<div class="flex items-start">
								<svg xmlns="http://www.w3.org/2000/svg" height="48px" viewBox="0 -960 960 960" width="48px" fill="#e3e3e3" aria-hidden="true"><path d="M324-111.5Q251-143 197-197t-85.5-127Q80-397 80-480t31.5-156Q143-709 197-763t127-85.5Q397-880 480-880t156 31.5Q709-817 763-763t85.5 127Q880-563 880-480t-31.5 156Q817-251 763-197t-127 85.5Q563-80 480-80t-156-31.5Zm35-48.5 63-150q-38-13-67.5-41.5T310-421l-150 60q31 71 82 123t117 78Zm-50-378q16-41 45-70t67-42l-60-150q-75 31-127 83.5T160-598l149 60Zm256 143q35-35 35-85t-35-85q-35-35-85-35t-85 35q-35 35-35 85t35 85q35 35 85 35t85-35Zm36 235q69-28 120-79.5T800-359l-150-62q-15 42-44.5 70.5T538-310l63 150Zm49-379 150-62q-28-68-79.5-119.5T601-800l-61 150q38 13 66 41.5t44 69.5Z"/></svg>
								<div class="flex-1">
									<h4 class="font-semibold text-gray-900 mb-2"><?php esc_html_e( 'Support', 'saykoai-companion' ); ?></h4>
									<p class="text-gray-600 text-sm mb-4">
										<?php esc_html_e( 'If your questions that have not been answered by our documentation or video tutorials, just drop us a line.', 'saykoai-companion' ); ?>
									</p>
									<a href="<?php echo esc_url( apply_filters( 'saykoai_companion_support_url', 'https://saykoai.site/contact/' ) ); ?>" class="text-sm text-blue-600 hover:text-blue-700 font-medium" target="_blank" rel="noopener noreferrer">
										<?php esc_html_e( 'Submit a Ticket', 'saykoai-companion' ); ?>
									</a>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * AJAX handler to install the SaykoAI theme.
	 */
	public function ajax_install_theme() {
		if ( ! current_user_can( 'install_themes' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to install themes.', 'saykoai-companion' ) ), 403 );
		}

		if ( ! check_ajax_referer( self::NONCE_ACTION, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'saykoai-companion' ) ), 403 );
		}

		if ( saykoai_companion_is_theme_installed() ) {
			wp_send_json_success(
				array(
					'message'   => __( 'Theme is already installed.', 'saykoai-companion' ),
					'installed' => true,
				)
			);
		}

		$result = $this->install_theme();

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 500 );
		}

		wp_clean_themes_cache();

		wp_send_json_success(
			array(
				'message'   => __( 'Theme installed successfully.', 'saykoai-companion' ),
				'installed' => true,
			)
		);
	}

	/**
	 * AJAX handler to activate the SaykoAI theme.
	 */
	public function ajax_activate_theme() {
		if ( ! current_user_can( 'switch_themes' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to activate themes.', 'saykoai-companion' ) ), 403 );
		}

		if ( ! check_ajax_referer( self::NONCE_ACTION, 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'saykoai-companion' ) ), 403 );
		}

		if ( ! saykoai_companion_is_theme_installed() ) {
			wp_send_json_error( array( 'message' => __( 'Theme is not installed.', 'saykoai-companion' ) ), 404 );
		}

		if ( saykoai_companion_is_theme_active() ) {
			wp_send_json_success(
				array(
					'message'   => __( 'Theme is already active.', 'saykoai-companion' ),
					'activated' => true,
				)
			);
		}

		switch_theme( saykoai_companion_theme_slug() );

		if ( ! saykoai_companion_is_theme_active() ) {
			wp_send_json_error( array( 'message' => __( 'Failed to activate the theme. Please try again.', 'saykoai-companion' ) ), 500 );
		}

		wp_send_json_success(
			array(
				'message'   => __( 'Theme activated successfully.', 'saykoai-companion' ),
				'activated' => true,
			)
		);
	}

	/**
	 * Install the SaykoAI theme from the WordPress.org directory.
	 *
	 * @return true|WP_Error
	 */
	private function install_theme() {
		if ( ! function_exists( 'request_filesystem_credentials' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		if ( ! class_exists( 'Theme_Upgrader' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		}

		$api = $this->get_org_theme_api_info();

		if ( is_wp_error( $api ) || empty( $api->download_link ) ) {
			return new WP_Error(
				'theme_org_unavailable',
				$this->get_org_unavailable_message()
			);
		}

		$skin     = new WP_Ajax_Upgrader_Skin();
		$upgrader = new Theme_Upgrader( $skin );
		$result   = $upgrader->install( $api->download_link );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( false === $result ) {
			$errors = $skin->get_errors();

			if ( is_wp_error( $errors ) && $errors->has_errors() ) {
				return $errors;
			}

			return new WP_Error(
				'theme_install_failed',
				__( 'Theme installation failed. Please try again later.', 'saykoai-companion' )
			);
		}

		return true;
	}
}

new SaykoAI_Theme_Installer();
