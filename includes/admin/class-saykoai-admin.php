<?php
/**
 * SaykoAI Admin Dashboard
 *
 * @package SaykoAI
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SaykoAI Admin class
 */
class SaykoAI_Admin {

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ), 1 );
		add_action( 'admin_head', array( $this, 'admin_menu_icon_styles' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_enqueue_scripts' ) );
		add_action( 'wp_ajax_saykoai_toggle_option', array( $this, 'ajax_toggle_option' ) );
	}

	/**
	 * Add admin menu
	 */
	public function add_admin_menu() {
		add_menu_page(
			__( 'SaykoAI Dashboard', 'saykoai-engine' ),
			__( 'SaykoAI', 'saykoai-engine' ),
			'manage_options',
			'saykoai-dashboard',
			array( $this, 'admin_page' ),
			saykoai_engine_admin_url( 'images/saykologo.svg' ),
			2
		);

		// Dashboard submenu
		add_submenu_page(
			'saykoai-dashboard',
			__( 'Dashboard', 'saykoai-engine' ),
			__( 'Dashboard', 'saykoai-engine' ),
			'manage_options',
			'saykoai-dashboard',
			array( $this, 'admin_page' )
		);
	}

	/**
	 * Output inline styles so the custom menu icon matches other admin icons (20px)
	 * Uses ::after to render the icon for consistent size inside and outside the dashboard panel.
	 */
	public function admin_menu_icon_styles() {
		$icon_url = esc_url( saykoai_engine_admin_url( 'images/saykologo.svg' ) );
		echo '<style type="text/css">
			#adminmenu li#toplevel_page_saykoai-dashboard .wp-menu-image {
				position: relative;
				background: none !important;
			}
			#adminmenu li#toplevel_page_saykoai-dashboard .wp-menu-image img {
				display: none !important;
			}
			#adminmenu li#toplevel_page_saykoai-dashboard .wp-menu-image::after {
				content: "" !important;
				display: block !important;
				position: absolute;
				left: 50%;
				top: 50%;
				transform: translate(-50%, -50%);
				width: 20px !important;
				height: 20px !important;
				background-image: url(' . wp_json_encode( $icon_url ) . ');
				background-size: 20px 20px !important;
				background-position: center;
				background-repeat: no-repeat;
			}
		</style>';
	}

	/**
	 * Enqueue admin scripts and styles
	 */
	public function admin_enqueue_scripts( $hook ) {
		// Only load styles and scripts on the SaykoAI dashboard page
		if ( 'toplevel_page_saykoai-dashboard' !== $hook && 'saykoai-dashboard_page_saykoai-dashboard' !== $hook ) {
			return;
		}

		wp_enqueue_style( 'common' );
		wp_enqueue_style( 'saykoai-admin', saykoai_engine_admin_url( 'css/admin-min.css' ), array( 'common' ), SAYKOAI_ENGINE_VERSION );

		// Enqueue admin dashboard script
		wp_enqueue_script(
			'saykoai-admin-dashboard',
			saykoai_engine_admin_url( 'js/admin-dashboard.js' ),
			array( 'jquery', 'wp-i18n' ),
			SAYKOAI_ENGINE_VERSION,
			true
		);

		if ( class_exists( '\SaykoAI\Engine\Support\I18n' ) ) {
			\SaykoAI\Engine\Support\I18n::setScriptTranslations( 'saykoai-admin-dashboard' );
		}

		// Enqueue jQuery (should already be loaded, but ensure it)
		wp_enqueue_script( 'jquery' );

		// Localize script for admin dashboard (custom fonts, changelog, etc.)
		$current_tab = $this->get_current_tab();

		if ( 'useful-plugins' === $current_tab ) {
			wp_enqueue_script(
				'saykoai-useful-plugins',
				saykoai_engine_admin_url( 'js/useful-plugins.js' ),
				array( 'jquery' ),
				SAYKOAI_ENGINE_VERSION,
				true
			);

			wp_localize_script(
				'saykoai-useful-plugins',
				'saykoaiUsefulPlugins',
				array(
					'ajax_url' => admin_url( 'admin-ajax.php' ),
					'nonce'    => wp_create_nonce( SaykoAI_Useful_Plugins::NONCE_ACTION ),
					'i18n'     => array(
						'installing'   => __( 'Installing…', 'saykoai-engine' ),
						'activating'   => __( 'Activating…', 'saykoai-engine' ),
						'deactivating' => __( 'Deactivating…', 'saykoai-engine' ),
						'generic_error' => __( 'Something went wrong. Please try again.', 'saykoai-engine' ),
					),
				)
			);
		}

		if ( 'starter-sites' === $current_tab ) {

			wp_enqueue_script(
				'saykoai-starter-sites',
				saykoai_engine_admin_url( 'js/starter-sites.js' ),
				array( 'jquery', 'wp-i18n' ),
				SAYKOAI_ENGINE_VERSION,
				true
			);

			if ( class_exists( '\SaykoAI\Engine\Support\I18n' ) ) {
				\SaykoAI\Engine\Support\I18n::setScriptTranslations( 'saykoai-starter-sites' );
			}

			wp_localize_script(
				'saykoai-starter-sites',
				'saykoaiStarterSites',
				array(
					'ajax_url'  => admin_url( 'admin-ajax.php' ),
					'nonce'     => wp_create_nonce( 'saykoai_starter_sites' ),
					'home_url'  => home_url( '/' ),
					'pluginMap'        => SaykoAI_Admin::get_starter_plugin_names(),
					'requiredPlugins'  => SaykoAI_Admin::get_starter_required_plugins(),
					'bundledPlugins'   => SaykoAI_Admin::get_starter_bundled_plugins(),
					'i18n'      => array(
						'import_content'       => __( 'Import Content', 'saykoai-engine' ),
						'import_content_desc'  => __( 'This will import posts, pages, comments, navigation menus, custom fields, terms and custom posts.', 'saykoai-engine' ),
						'import_settings'      => __( 'Import Settings', 'saykoai-engine' ),
						'import_settings_desc' => __( 'Import theme customizer settings and widgets.', 'saykoai-engine' ),
						'cleanup'              => __( 'Cleanup previous settings and content', 'saykoai-engine' ),
						'cleanup_desc'         => __( 'This option will remove the previous imported content and will perform a fresh and clean install.', 'saykoai-engine' ),
						'plugins_title'        => __( 'Install & Activate Plugins', 'saykoai-engine' ),
						'plugins_desc'         => __( 'The following plugins are required for this starter site in order to work properly.', 'saykoai-engine' ),
						'installing'           => __( 'Installing', 'saykoai-engine' ),
						'installing_desc'      => __( 'Please be patient and do not refresh this page. The import process may take a while depending on your server.', 'saykoai-engine' ),
						'back'                 => __( 'Back', 'saykoai-engine' ),
						'next'                 => __( 'Next', 'saykoai-engine' ),
						'install'              => __( 'Install', 'saykoai-engine' ),
						'preview'              => __( 'Preview', 'saykoai-engine' ),
						'import'               => __( 'Import', 'saykoai-engine' ),
						'modify'               => __( 'Modify', 'saykoai-engine' ),
						'close'                => __( 'Close', 'saykoai-engine' ),
						'view_site'            => __( 'View Site', 'saykoai-engine' ),
						'retry'                => __( 'Try Again', 'saykoai-engine' ),
						'complete'             => __( 'Import Complete!', 'saykoai-engine' ),
						'complete_desc'        => __( 'Your starter site has been imported successfully.', 'saykoai-engine' ),
						'error'                => __( 'Import Failed', 'saykoai-engine' ),
						'generic_error'        => __( 'Something went wrong during the import. Please try again.', 'saykoai-engine' ),
						'fetching'             => __( 'Fetching demo package…', 'saykoai-engine' ),
						'registering'          => __( 'Preparing demo…', 'saykoai-engine' ),
						'plugins_step'         => __( 'Installing plugins…', 'saykoai-engine' ),
						'erase_step'           => __( 'Cleaning previous content…', 'saykoai-engine' ),
						'options_step'         => __( 'Importing settings…', 'saykoai-engine' ),
						'widgets_step'         => __( 'Importing widgets…', 'saykoai-engine' ),
						'content_step'         => __( 'Importing content…', 'saykoai-engine' ),
						'fluentforms_step'     => __( 'Importing Fluent Forms…', 'saykoai-engine' ),
						'finish_step'          => __( 'Finishing import…', 'saykoai-engine' ),
					),
				)
			);
		}

		wp_localize_script( 'saykoai-admin-dashboard', 'saykoaiAdminDashboard', array(
			'ajax_url'     => admin_url( 'admin-ajax.php' ),
			'font_nonce'   => wp_create_nonce( 'saykoai_custom_fonts' ),
			'toggle_nonce' => wp_create_nonce( 'saykoai_admin_toggle' ),
			'i18n'         => array(
				'preload'          => __( 'Preload', 'saykoai-engine' ),
				'delete_font'      => __( 'Delete this font?', 'saykoai-engine' ),
				'no_fonts_yet'     => __( 'No custom fonts yet. Add one above.', 'saykoai-engine' ),
				'error_label'      => __( 'Error', 'saykoai-engine' ),
				'request_failed'   => __( 'Request failed.', 'saykoai-engine' ),
				'select_woff2'     => __( 'Please select a .woff2 font file.', 'saykoai-engine' ),
				'font_added'       => __( 'Font added successfully.', 'saykoai-engine' ),
				'upload_failed'    => __( 'Upload failed.', 'saykoai-engine' ),
				'uploading'        => __( 'Uploading...', 'saykoai-engine' ),
				'add_font'         => __( 'Add Font', 'saykoai-engine' ),
				'delete_btn'       => __( 'Delete', 'saykoai-engine' ),
			),
		) );
	}

	/**
	 * Plugins always shown in the starter sites import wizard.
	 *
	 * @return string[]
	 */
	public static function get_starter_required_plugins() {
		return apply_filters(
			'saykoai_starter_required_plugins',
			array(
				'saykoai-blocks',
				'saykoai-engine',
			)
		);
	}

	/**
	 * Bundled plugins not available on WordPress.org.
	 *
	 * @return string[]
	 */
	public static function get_starter_bundled_plugins() {
		return apply_filters(
			'saykoai_starter_bundled_plugins',
			array(
				'saykoai-blocks',
				'saykoai-engine',
				'paid-memberships-pro',
				'pmpro-update-manager',
			)
		);
	}

	/**
	 * Human-readable plugin names for starter sites wizard.
	 *
	 * @return array<string, string>
	 */
	public static function get_starter_plugin_names() {
		return array(
			'gutenberg'                                      => 'Gutenberg',
			'stackable-ultimate-gutenberg-blocks'            => 'Stackable - Gutenberg Blocks',
			'wpforms-lite'                                   => 'WPForms - Contact Form',
			'woocommerce'                                    => 'WooCommerce',
			'elementor'                                      => 'Elementor',
			'advanced-custom-fields'                         => 'Advanced Custom Fields (ACF)',
			'greenshift-animation-and-page-builder-blocks'   => 'Greenshift – Gutenberg Blocks',
			'greenshiftquery'                                => 'Greenshift Query',
			'saykoai-blocks'                                 => 'SaykoAI Blocks',
			'saykoai-engine'                                 => 'SaykoAI Engine',
			'paid-memberships-pro'                           => 'Paid Memberships Pro',
			'pmpro-update-manager'                           => 'PMPro Update Manager',
			'fluentform'                                     => 'Fluent Forms',
			'translatepress-multilingual'                    => 'TranslatePress',
		);
	}

	/**
	 * AJAX handler to toggle boolean options from admin toggles
	 */
	public function ajax_toggle_option() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'saykoai-engine' ) ), 403 );
		}
		check_ajax_referer( 'saykoai_admin_toggle', 'nonce' );
		$option = isset( $_POST['option'] ) ? sanitize_key( wp_unslash( $_POST['option'] ) ) : '';
		$value  = isset( $_POST['value'] ) ? absint( wp_unslash( $_POST['value'] ) ) : 0;
		// Whitelist options that can be toggled
		$allowed = array(
			'saykoai_enable_product_reviews',
		);
		if ( ! in_array( $option, $allowed, true ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid option', 'saykoai-engine' ) ), 400 );
		}
		update_option( $option, (bool) $value );
		wp_send_json_success( array( 'saved' => true ) );
	}

	/**
	 * Get available tabs
	 */
	private function get_tabs() {
		return array(
			'home'           => __( 'Home', 'saykoai-engine' ),
			'starter-sites'  => __( 'Starter Sites', 'saykoai-engine' ),
			'extensions'     => __( 'Extensions', 'saykoai-engine' ),
			'useful-plugins' => __( 'Useful Plugins', 'saykoai-engine' ),
			'changelog'      => __( 'Changelog', 'saykoai-engine' ),
		);
	}

	/**
	 * Build a nonce-protected URL for a dashboard tab.
	 *
	 * @param string $tab_key Tab slug.
	 * @return string
	 */
	private function get_tab_url( $tab_key ) {
		return wp_nonce_url(
			admin_url( 'admin.php?page=saykoai-dashboard&tab=' . rawurlencode( $tab_key ) ),
			'saykoai_admin_nonce'
		);
	}

	/**
	 * Get current tab from the request.
	 *
	 * @return string
	 */
	private function get_current_tab() {
		$tabs = $this->get_tabs();
		$tab  = 'home';

		if ( isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'saykoai_admin_nonce' ) ) {
			$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'home';
		} elseif ( current_user_can( 'manage_options' ) && isset( $_GET['tab'] ) ) {
			// Fallback for legacy/bookmarked tab URLs on this capability-protected screen.
			$tab = sanitize_key( wp_unslash( $_GET['tab'] ) );
		}

		return array_key_exists( $tab, $tabs ) ? $tab : 'home';
	}

	/**
	 * Render admin page
	 */
	public function admin_page() {
		$current_tab = $this->get_current_tab();
		$tabs = $this->get_tabs();
		?>
		<div class="wrap">
			<!-- Header Section with Logo and Description - Above all tabs -->
			<div class="bg-gray-100 -mx-5 -mt-2">
				<div class="max-w-6xl mx-auto px-6 border-x-[.5px] border-stone-300 pt-24 pb-10">
					<div class="text-center">
						<div class="flex items-center justify-center mb-6">
							<div class="flex items-center justify-center">
								<svg width="66" height="75" viewBox="0 0 66 75" fill="none" xmlns="http://www.w3.org/2000/svg" id="logo">
									<path opacity="0.2" d="M46.2 14.3H19.8C8.86476 14.3 0 23.1647 0 34.1V55C0 65.9352 8.86476 74.8 19.8 74.8H46.2C57.1352 74.8 66 65.9352 66 55V34.1C66 23.1647 57.1352 14.3 46.2 14.3Z" fill="#66C71C"/>
									<path d="M5.5 12.1C23.8333 0.366654 42.1667 0.366654 60.5 12.1" stroke="#66C71C" stroke-width="6.6" stroke-linecap="round"/>
									<g id="left-eye">
									<path d="M26.4 40.7C26.4 37.0549 23.4451 34.1 19.8 34.1C16.1549 34.1 13.2 37.0549 13.2 40.7V53.9C13.2 57.5451 16.1549 60.5 19.8 60.5C23.4451 60.5 26.4 57.5451 26.4 53.9V40.7Z" fill="#111111"/>
									</g>
									<g id="right-eye">
									<path d="M52.8 40.7C52.8 37.0549 49.8451 34.1 46.2 34.1C42.5549 34.1 39.6 37.0549 39.6 40.7V53.9C39.6 57.5451 42.5549 60.5 46.2 60.5C49.8451 60.5 52.8 57.5451 52.8 53.9V40.7Z" fill="#111111"/>
									</g>
								</svg>
							</div>
						</div>
						<p class="text-gray-600 text-lg max-w-2xl mx-auto leading-relaxed">
							<?php esc_html_e( 'The most innovative, intuitive and lightning fast WordPress theme. Build your next web project visually, in no time.', 'saykoai-engine' ); ?>
						</p>
					</div>
				</div>
			</div>

			<!-- Clean Blocksy-style Navigation -->
			<div class="bg-gray-100 border-y-[.5px] border-stone-300 -mx-5">
				<div class="max-w-6xl mx-auto px-6 border-x-[.5px] border-stone-300">
					<nav class="flex justify-center" aria-label="Tabs">
						<?php foreach ( $tabs as $tab_key => $tab_name ) : 
							$active_class = $current_tab === $tab_key ? 'border-blue-500 text-black' : 'text-gray-500 hover:text-gray-700 hover:border-gray-300';
						?>
							<a href="<?php echo esc_url( $this->get_tab_url( $tab_key ) ); ?>"
							   class="<?php echo esc_attr( $active_class ); ?> whitespace-nowrap py-4 px-10 border-l-[.5px] border-stone-300 font-medium text-sm transition-colors text-center">
								<?php echo esc_html( $tab_name ); ?>
							</a>
						<?php endforeach; ?>
						<span class="border-l-[.5px] border-stone-300"></span>
					</nav>
				</div>
			</div>

			<!-- Tab Content -->
			<div class="tab-content bg-gray-100 -mx-5 px-5 h-full">
				<?php $this->render_tab_content( $current_tab ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render tab content
	 */
	private function render_tab_content( $tab ) {
		$view_file = saykoai_engine_admin_path( 'views/tab-' . $tab . '.php' );
		
		if ( file_exists( $view_file ) ) {
			include $view_file;
		} else {
			echo '<div class="notice notice-error"><p>' . sprintf( 
				/* translators: %s: tab name */
				esc_html__( 'View file for "%s" tab not found.', 'saykoai-engine' ), 
				esc_html( $tab ) 
			) . '</p></div>';
		}
	}
}

// Initialize the admin class
new SaykoAI_Admin();