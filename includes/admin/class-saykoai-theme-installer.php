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
		return saykoai_companion_is_theme_installed();
	}

	/**
	 * Whether the SaykoAI theme is active.
	 *
	 * @return bool
	 */
	public function is_theme_active() {
		return saykoai_companion_theme_slug() === get_template();
	}

	/**
	 * Resolve a download URL for the SaykoAI theme package.
	 *
	 * @return string
	 */
	public function get_download_url() {
		$slug = saykoai_companion_theme_slug();
		$url  = '';

		if ( class_exists( 'SaykoAI_Starter_API' ) ) {
			$url = SaykoAI_Starter_API::get_rest_url( SaykoAI_Starter_API::get_api_url(), 'themes/' . $slug );
		} else {
			$url = 'https://saykoai.site/demo/wp-json/demo-transfer/v1/themes/' . $slug;
		}

		/**
		 * Filter the SaykoAI theme download URL.
		 *
		 * @param string $url  Resolved download URL.
		 * @param string $slug Theme stylesheet slug.
		 */
		return apply_filters( 'saykoai_theme_download_url', $url, $slug );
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

		wp_localize_script(
			'saykoai-theme-installer',
			'saykoaiThemeInstaller',
			array(
				'ajax_url' => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( self::NONCE_ACTION ),
				'i18n'     => array(
					'installing'      => __( 'Installing…', 'saykoai-companion' ),
					'activating'      => __( 'Activating…', 'saykoai-companion' ),
					'success'         => __( 'SaykoAI theme is ready!', 'saykoai-companion' ),
					'error'           => __( 'Something went wrong. Please try again.', 'saykoai-companion' ),
					'error_install'   => __( 'Failed to install the theme. Please try again.', 'saykoai-companion' ),
					'error_activate'  => __( 'Failed to activate the theme. Please try again.', 'saykoai-companion' ),
				),
				'redirect_url' => admin_url( 'admin.php?page=saykoai-dashboard' ),
			)
		);
	}

	/**
	 * Render the install prompt on the dashboard.
	 */
	public static function render_install_box() {
		$is_installed = saykoai_companion_is_theme_installed();
		$action_text  = $is_installed
			? __( 'Activate SaykoAI Theme', 'saykoai-companion' )
			: __( 'Install SaykoAI Theme', 'saykoai-companion' );
		$action_class = $is_installed ? 'saykoai-activate-theme' : 'saykoai-install-theme';
		$logo_url     = saykoai_companion_admin_url( 'images/saykologo.svg' );
		?>
		<div class="max-w-6xl mx-auto py-8 px-6 border-x-[.5px] border-stone-300">
			<div class="saykoai-companion-notice saykoai-companion-installer saykoai-admin-card" id="saykoai-theme-installer">
				<div class="saykoai-notice-content">
					<div class="saykoai-notice-icon">
						<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php esc_attr_e( 'SaykoAI', 'saykoai-companion' ); ?>" />
					</div>
					<div class="saykoai-notice-text">
						<h3 class="saykoai-notice-title"><?php esc_html_e( 'Action Required — Install SaykoAI Theme', 'saykoai-companion' ); ?></h3>
						<p class="saykoai-notice-description">
							<?php esc_html_e( 'SaykoAI Companion is the companion plugin for the SaykoAI theme.', 'saykoai-companion' ); ?>
							<br>
							<?php esc_html_e( 'This plugin adds features such as demo import, a page builder system, and customization for all parts of the website to the theme.', 'saykoai-companion' ); ?>
						</p>
						<?php if ( current_user_can( 'install_themes' ) || current_user_can( 'switch_themes' ) ) : ?>
							<div class="saykoai-notice-actions">
								<button type="button" class="button button-primary saykoai-notice-button <?php echo esc_attr( $action_class ); ?>" data-action="<?php echo esc_attr( $is_installed ? 'activate' : 'install' ); ?>">
									<span class="button-text"><?php echo esc_html( $action_text ); ?></span>
									<span class="button-spinner">
										<span class="spinner is-active saykoai-notice-spinner"></span>
									</span>
								</button>
							</div>
						<?php endif; ?>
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

		if ( $this->is_theme_active() ) {
			wp_send_json_success(
				array(
					'message'  => __( 'Theme is already active.', 'saykoai-companion' ),
					'activated' => true,
				)
			);
		}

		switch_theme( saykoai_companion_theme_slug() );

		if ( ! $this->is_theme_active() ) {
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
	 * Install the SaykoAI theme from the hosted package.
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

		$download_url = $this->get_download_url();

		if ( ! $download_url ) {
			return new WP_Error(
				'theme_download_unavailable',
				__( 'The SaykoAI theme download is not available. Please upload the theme manually from Appearance → Themes.', 'saykoai-companion' )
			);
		}

		$skin     = new WP_Ajax_Upgrader_Skin();
		$upgrader = new Theme_Upgrader( $skin );
		$result   = $upgrader->install( $download_url );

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
				__( 'Theme installation failed. Please upload the theme manually from Appearance → Themes.', 'saykoai-companion' )
			);
		}

		return true;
	}
}

new SaykoAI_Theme_Installer();
